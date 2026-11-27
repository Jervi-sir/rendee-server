<?php

namespace App\Http\Controllers\V2\Partner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\LikedPartner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * GET /api/v2/partner/dashboard
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $partner = $user->partner;
        if (! $partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner profile not found.',
            ], 403);
        }

        $validated = $request->validate([
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $today = now()->format('Y-m-d');

        $baseBookings = Booking::where('partner_id', $partner->id);

        $stats = [
            'total_bookings' => (clone $baseBookings)->count(),
            'today_bookings' => (clone $baseBookings)->whereDate('booking_date', $today)->count(),
            'pending_bookings' => (clone $baseBookings)->where('status_code', BookingStatus::PENDING->value)->count(),
            'confirmed_bookings' => (clone $baseBookings)->where('status_code', BookingStatus::CONFIRMED->value)->count(),
            'completed_bookings' => (clone $baseBookings)->where('status_code', BookingStatus::COMPLETED->value)->count(),
            'cancelled_bookings' => (clone $baseBookings)->where('status_code', BookingStatus::CANCELLED->value)->count(),
            'total_patients' => (clone $baseBookings)->whereNotNull('patient_id')->distinct('patient_id')->count('patient_id'),
            'total_services' => $partner->services()->where('is_active', true)->count(),
            'likes_count' => LikedPartner::where('partner_id', $partner->id)->count(),
        ];

        $upcomingBookings = Booking::with(['partnerService'])
            ->where('partner_id', $partner->id)
            ->whereDate('booking_date', '>=', $today)
            ->whereIn('status_code', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->limit(5)
            ->get()
            ->map(fn(Booking $booking) => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'patient_name' => $booking->patient_name,
                'patient_phone' => $booking->patient_phone,
                'booking_date' => $booking->booking_date?->format('Y-m-d'),
                'booking_time' => $booking->booking_time ? substr($booking->booking_time, 0, 5) : null,
                'status_code' => $booking->status_code?->value,
                'status_label' => $booking->status_code?->label($lang),
                'service_name' => $booking->partnerService?->name,
                'is_locked' => true,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'stats' => $stats,
            'upcoming_bookings' => $upcomingBookings,
        ]);
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
