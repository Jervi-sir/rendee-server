<?php

namespace App\Http\Controllers\V1\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\V1\Api\Concerns\ResolvesLocale;
use App\Models\Booking;
use App\Models\Partner;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ResolvesLocale;
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $partner = null;

        if ($user) {
            $partner = Partner::with(['user', 'specialty', 'profession'])->where('user_id', $user->id)->first();
        }

        if (! $partner) {
            $partner = Partner::with(['user', 'specialty', 'profession'])->first();
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));
        $statusFilter = $request->query('status');

        if (! $partner) {
            return response()->json([
                'header' => [
                    'partner_name' => 'شريك تجريبي',
                    'professional_name' => 'شريك تجريبي',
                    'speciality' => 'عام',
                    'date_label' => Carbon::now()->translatedFormat('l، d F Y'),
                ],
                'stats' => [
                    'pending' => 0,
                    'in_progress' => 0,
                    'confirmed' => 0,
                    'completed' => 0,
                    'cancelled' => 0,
                    'today_appointments' => 0,
                    'completed_today' => 0,
                    'total_completed' => 0,
                    'pending_requests' => 0,
                ],
                'stats_list' => $this->formatStatsList([
                    'pending' => 0,
                    'in_progress' => 0,
                    'confirmed' => 0,
                    'completed' => 0,
                    'cancelled' => 0,
                    'today_appointments' => 0,
                    'completed_today' => 0,
                    'total_completed' => 0,
                    'pending_requests' => 0,
                ], $this->resolveLang()),
                'appointments' => [],
                'current_page' => 1,
                'next_page' => null,
                'total' => 0,
                'agenda' => [],
            ]);
        }

        // Header details
        $prefix = $partner->profession_code === 'doctor' ? '' : '';
        $partnerName = $prefix . ($partner->name ?? $partner->user?->full_name ?? $partner->user?->name ?? 'شريك');
        $speciality = $partner->display_speciality ?? $partner->specialty?->ar ?? $partner->specialty?->en ?? 'عام';
        $dateLabel = Carbon::now()->translatedFormat('l، d F Y');

        // Today's Stats
        $today = Carbon::today()->format('Y-m-d');

        $todayBookingsCount = Booking::where('partner_id', $partner->id)
            ->where('booking_date', $today)
            ->count();

        $completedTodayCount = Booking::where('partner_id', $partner->id)
            ->where('booking_date', $today)
            ->where('status_code', Booking::STATUS_COMPLETED)
            ->count();

        $pendingBookingsCount = Booking::where('partner_id', $partner->id)
            ->where('status_code', Booking::STATUS_PENDING)
            ->count();

        $inProgressBookingsCount = Booking::where('partner_id', $partner->id)
            ->where('status_code', Booking::STATUS_IN_PROGRESS)
            ->count();

        $confirmedBookingsCount = Booking::where('partner_id', $partner->id)
            ->where('status_code', Booking::STATUS_CONFIRMED)
            ->count();

        $completedBookingsCount = Booking::where('partner_id', $partner->id)
            ->where('status_code', Booking::STATUS_COMPLETED)
            ->count();

        $cancelledBookingsCount = Booking::where('partner_id', $partner->id)
            ->where('status_code', Booking::STATUS_CANCELLED)
            ->count();

        // Paginated Appointments with optional status filter
        $appointmentsQuery = Booking::with(['service.catalog', 'patient.user', 'status'])
            ->where('partner_id', $partner->id);

        if ($statusFilter && $statusFilter !== 'all') {
            $appointmentsQuery->where('status_code', $statusFilter);
        }

        $paginator = $appointmentsQuery
            ->orderBy('booking_date', 'desc')
            ->orderBy('booking_time', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $appointments = collect($paginator->items())->map(function ($booking) {
            $statusLabel = 'مؤكد';
            if ($booking->status_code === 'pending') {
                $statusLabel = 'قيد الانتظار';
            } elseif ($booking->status_code === 'cancelled') {
                $statusLabel = 'ملغي';
            } elseif ($booking->status_code === 'completed') {
                $statusLabel = 'مكتمل';
            }

            $lang = $this->resolveLang();
            $serviceName = $this->pickLang($booking->service?->catalog, $lang)
                ?? $booking->service?->name
                ?? $this->tr(['ar' => 'استشارة', 'fr' => 'Consultation', 'en' => 'Consultation'], $lang);

            return [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'patient_name' => $booking->patient_name ?? $booking->patient?->user?->full_name ?? $booking->patient?->user?->name ?? 'مريض',
                'patient_phone' => $booking->patient_phone ?? $booking->patient?->user?->phone_number ?? '',
                'visit_type' => $serviceName,
                'service_name' => $serviceName,
                'date' => $booking->booking_date ? (is_string($booking->booking_date) ? $booking->booking_date : $booking->booking_date->format('Y-m-d')) : '',
                'time' => $booking->booking_time ? Carbon::parse($booking->booking_time)->format('H:i') : '',
                'status_code' => $booking->status_code,
                'status' => $statusLabel,
                'notes' => $booking->notes,
                'created_at' => $booking->created_at?->toIso8601String(),
                'active' => in_array($booking->status_code, ['confirmed', 'pending']),
            ];
        });

        return response()->json([
            'header' => [
                'partner_name' => $partnerName,
                'professional_name' => $partnerName,
                'speciality' => $speciality,
                'date_label' => $dateLabel,
            ],
            'stats' => [
                'pending' => $pendingBookingsCount,
                'in_progress' => $inProgressBookingsCount,
                'confirmed' => $confirmedBookingsCount,
                'completed' => $completedBookingsCount,
                'cancelled' => $cancelledBookingsCount,
                'today_appointments' => $todayBookingsCount,
                'completed_today' => $completedTodayCount,
                'total_completed' => $completedBookingsCount,
                'pending_requests' => $pendingBookingsCount,
            ],
            'stats_list' => $this->formatStatsList([
                'pending' => $pendingBookingsCount,
                'in_progress' => $inProgressBookingsCount,
                'confirmed' => $confirmedBookingsCount,
                'completed' => $completedBookingsCount,
                'cancelled' => $cancelledBookingsCount,
                'today_appointments' => $todayBookingsCount,
                'completed_today' => $completedTodayCount,
                'total_completed' => $completedBookingsCount,
                'pending_requests' => $pendingBookingsCount,
            ], $this->resolveLang()),
            'appointments' => $appointments,
            'current_page' => $paginator->currentPage(),
            'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            'total' => $paginator->total(),
            'agenda' => $appointments,
        ]);
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, array{key: string, label: string, value: string}>
     */
    private function formatStatsList(array $counts, string $lang): array
    {
        $labels = [
            'pending' => ['ar' => 'قيد الانتظار', 'fr' => 'En attente', 'en' => 'Pending'],
            'in_progress' => ['ar' => 'جاري الموعد', 'fr' => 'En cours', 'en' => 'In Progress'],
            'confirmed' => ['ar' => 'مؤكدة', 'fr' => 'Confirmés', 'en' => 'Confirmed'],
            'completed' => ['ar' => 'المكتملة', 'fr' => 'Terminés', 'en' => 'Completed'],
            'cancelled' => ['ar' => 'الملغاة', 'fr' => 'Annulés', 'en' => 'Cancelled'],
            'today_appointments' => ['ar' => 'حجوزات اليوم', 'fr' => 'Rendez-vous du jour', 'en' => "Today's Appointments"],
            'completed_today' => ['ar' => 'المكتملة اليوم', 'fr' => "Terminés aujourd'hui", 'en' => 'Completed Today'],
            'total_completed' => ['ar' => 'إجمالي المكتملة', 'fr' => 'Total terminés', 'en' => 'Total Completed'],
            'pending_requests' => ['ar' => 'قيد الانتظار', 'fr' => 'En attente', 'en' => 'Pending Requests'],
        ];

        $list = [];
        foreach ($counts as $key => $value) {
            $list[] = [
                'key' => $key,
                'label' => $this->tr($labels[$key], $lang),
                'value' => (string) $value,
            ];
        }

        return $list;
    }
}
