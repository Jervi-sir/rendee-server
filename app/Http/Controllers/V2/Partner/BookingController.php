<?php

namespace App\Http\Controllers\V2\Partner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\Partner;
use App\Services\Notification\BookingNotificationService;
use App\Support\TimeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(
        protected BookingNotificationService $bookingNotificationService
    ) {}

    /**
     * GET /api/v2/partner/bookings
     */
    public function index(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'status_code' => ['nullable', 'string', Rule::in(BookingStatus::values())],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 15);

        $query = Booking::with([
            'patient.user',
            'partnerService.partnerServiceCategory',
        ])->where('partner_id', $partner->id);

        if (! empty($validated['status_code'])) {
            $query->where('status_code', $validated['status_code']);
        }

        if (! empty($validated['date'])) {
            $query->whereDate('booking_date', $validated['date']);
        }

        if (! empty($validated['search'])) {
            $term = '%'.trim($validated['search']).'%';
            $query->where(function ($q) use ($term) {
                $q->where('patient_name', 'like', $term)
                    ->orWhere('patient_phone', 'like', $term)
                    ->orWhere('reference', 'like', $term)
                    ->orWhereHas('partnerService', fn ($sq) => $sq->where('name', 'like', $term));
            });
        }

        $paginator = $query->orderByDesc('booking_date')
            ->orderByDesc('booking_time')
            ->paginate($perPage, ['*'], 'page', $page);

        $bookings = collect($paginator->items())
            ->map(fn(Booking $booking) => $this->formatBooking($booking, $lang, false))
            ->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'bookings' => $bookings,
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            'total' => $paginator->total(),
        ]);
    }

    /**
     * GET /api/v2/partner/bookings/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);

        $booking = Booking::with([
            'patient.user',
            'partnerService.partnerServiceCategory',
            'partnerSchedule',
            'bookingHistories.changedBy',
        ])
            ->where('partner_id', $partner->id)
            ->find($id);

        if (! $booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'booking' => $this->formatBooking($booking, $lang, true),
        ]);
    }

    /**
     * PUT/PATCH /api/v2/partner/bookings/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $booking = Booking::where('partner_id', $partner->id)->find($id);

        if (! $booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        $validated = $request->validate([
            'status_code' => ['nullable', 'string', Rule::in(BookingStatus::values())],
            'proposed_date' => ['nullable', 'date_format:Y-m-d'],
            'proposed_time' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $previousStatus = $booking->status_code;
        $hasProposal = ! empty($validated['proposed_date']) || ! empty($validated['proposed_time']);

        DB::transaction(function () use ($request, $booking, $validated, $previousStatus, $hasProposal): void {
            if (isset($validated['status_code'])) {
                $booking->status_code = BookingStatus::from($validated['status_code']);
            }

            if ($hasProposal) {
                $booking->proposed_date = $validated['proposed_date'] ?? $booking->booking_date?->format('Y-m-d');
                $booking->proposed_time = ! empty($validated['proposed_time'])
                    ? (TimeHelper::normalize($validated['proposed_time']) ?? $validated['proposed_time'])
                    : $booking->booking_time;
                $booking->has_pending_proposal = true;
                $booking->status_code ??= BookingStatus::RESCHEDULED;
            }

            if (array_key_exists('notes', $validated)) {
                $booking->notes = $validated['notes'];
            }

            $booking->save();

            if ($booking->status_code !== $previousStatus || $hasProposal) {
                $booking->bookingHistories()->create([
                    'status_code' => $booking->status_code,
                    'notes' => $validated['notes'] ?? ($hasProposal ? 'Partner proposed a new time.' : 'Booking updated by partner.'),
                    'changed_by' => $request->user()->id,
                ]);
            }
        });

        $booking->load([
            'patient.user',
            'partnerService.partnerServiceCategory',
            'partnerSchedule',
            'bookingHistories.changedBy',
        ]);

        $this->dispatchNotification($booking, $previousStatus, $hasProposal);

        return response()->json([
            'success' => true,
            'message' => 'Booking updated successfully.',
            'lang' => $lang,
            'booking' => $this->formatBooking($booking, $lang, true),
        ]);
    }

    private function dispatchNotification(Booking $booking, ?BookingStatus $previousStatus, bool $hasProposal): void
    {
        try {
            if ($hasProposal) {
                $this->bookingNotificationService->notifyProposalSent($booking);

                return;
            }

            if ($booking->status_code === $previousStatus) {
                return;
            }

            match ($booking->status_code) {
                BookingStatus::CONFIRMED => $this->bookingNotificationService->notifyBookingConfirmed($booking),
                BookingStatus::CANCELLED => $this->bookingNotificationService->notifyBookingCancelled($booking, 'partner'),
                BookingStatus::COMPLETED => $this->bookingNotificationService->notifyBookingCompleted($booking),
                default => null,
            };
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch partner booking notification', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function resolvePartner(Request $request): Partner|JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner profile not found.',
            ], 403);
        }

        return $user->partner;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBooking(Booking $booking, string $lang, bool $detailed): array
    {
        $service = $booking->partnerService;

        $data = [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'patient_id' => $booking->patient_id,
            'patient_name' => $booking->patient_name,
            'patient_phone' => $booking->patient_phone,
            'patient_image_url' => $booking->patient?->user?->full_image_url,
            'booking_date' => $booking->booking_date?->format('Y-m-d'),
            'booking_time' => $booking->booking_time ? substr($booking->booking_time, 0, 5) : null,
            'status_code' => $booking->status_code?->value,
            'status_label' => $booking->status_code?->label($lang),
            'proposed_date' => $booking->proposed_date?->format('Y-m-d'),
            'proposed_time' => $booking->proposed_time ? substr($booking->proposed_time, 0, 5) : null,
            'has_pending_proposal' => (bool) $booking->has_pending_proposal,
            'is_locked' => true,
            'notes' => $booking->notes,
            'created_at' => $booking->created_at?->toIso8601String(),
            'service' => $service ? [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price !== null ? (float) $service->price : null,
                'duration_minutes' => $service->duration_minutes,
            ] : null,
        ];

        if ($detailed) {
            $data['histories'] = $booking->bookingHistories->map(fn(BookingHistory $history) => [
                'id' => $history->id,
                'status_code' => $history->status_code?->value,
                'status_label' => $history->status_code?->label($lang),
                'notes' => $history->notes,
                'changed_by' => $history->changedBy?->name,
                'created_at' => $history->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
