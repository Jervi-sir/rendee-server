<?php

namespace App\Http\Controllers\V2\Partner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    /**
     * GET /api/v2/partner/calendar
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
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'status_code' => ['nullable', 'string', Rule::in(BookingStatus::values())],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $startDate = $validated['start_date'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = $validated['end_date'] ?? Carbon::now()->endOfMonth()->format('Y-m-d');

        $query = Booking::with(['partnerService'])
            ->where('partner_id', $partner->id)
            ->whereBetween('booking_date', [$startDate, $endDate]);

        if (! empty($validated['status_code'])) {
            $query->where('status_code', $validated['status_code']);
        }

        $bookings = $query->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        $events = $bookings->map(fn(Booking $booking) => [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'date' => $booking->booking_date?->format('Y-m-d'),
            'time' => $booking->booking_time ? substr($booking->booking_time, 0, 5) : null,
            'status_code' => $booking->status_code?->value,
            'status_label' => $booking->status_code?->label($lang),
            'patient_id' => $booking->patient_id,
            'patient_name' => $booking->patient_name,
            'patient_phone' => $booking->patient_phone,
            'service_name' => $booking->partnerService?->name,
            'duration_minutes' => $booking->partnerService?->duration_minutes,
            'has_pending_proposal' => (bool) $booking->has_pending_proposal,
            'is_locked' => true,
        ])->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'count' => $events->ount(),
            'events' => $events,
        ]);
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
