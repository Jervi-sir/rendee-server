<?php

namespace App\Http\Controllers\V2\Patient;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\Partner;
use App\Models\PartnerSchedule;
use App\Models\Patient;
use App\Services\Notification\BookingNotificationService;
use App\Support\TimeHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(
        protected BookingNotificationService $bookingNotificationService
    ) {}

    /**
     * GET /api/v2/patient/bookings
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'status_code' => ['nullable', 'string', Rule::in(BookingStatus::values())],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $patientId = $user->patient?->id;

        if (! $patientId) {
            return response()->json([
                'success' => true,
                'lang' => $lang,
                'bookings' => [],
                'current_page' => 1,
                'per_page' => (int) ($validated['per_page'] ?? 10),
                'next_page' => null,
                'total' => 0,
            ]);
        }

        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 10);

        $query = Booking::with([
            'partner.user',
            'partner.partnerType',
            'partner.partnerSpeciality',
            'partner.wilaya',
            'partner.commune',
            'partnerService.partnerServiceCategory',
        ])->where('patient_id', $patientId);

        if (! empty($validated['status_code'])) {
            $query->where('status_code', $validated['status_code']);
        }

        $paginator = $query->orderByDesc('updated_at')
            ->paginate($perPage, ['*'], 'page', $page);

        $bookings = collect($paginator->items())
            ->map(fn (Booking $booking) => $this->formatBooking($booking, $lang, false))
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
     * GET /api/v2/patient/bookings/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $booking = $this->findPatientBooking($user->patient?->id, $id, true);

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
     * POST /api/v2/patient/bookings
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'partner_id' => ['required', 'integer', Rule::exists('partners', 'id')],
            'partner_service_id' => ['nullable', 'integer', Rule::exists('partner_services', 'id')],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'booking_time' => ['required', 'string'],
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_phone' => ['required', 'string', 'max:30'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'notes' => ['nullable', 'string'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);

        $booking = DB::transaction(function () use ($user, $validated): Booking {
            $patient = $user->patient ?? Patient::create(['user_id' => $user->id]);

            if ($patient->approximate_age === null && isset($validated['patient_age'])) {
                $patient->update(['approximate_age' => $validated['patient_age']]);
            }

            $carbonDate = Carbon::parse($validated['booking_date']);
            $schedule = PartnerSchedule::where('partner_id', $validated['partner_id'])
                ->where('day_of_week', $carbonDate->dayOfWeek)
                ->first();

            $booking = Booking::create([
                'reference' => 'BK-'.strtoupper(Str::random(8)),
                'patient_id' => $patient->id,
                'partner_id' => $validated['partner_id'],
                'partner_service_id' => $validated['partner_service_id'] ?? null,
                'partner_schedule_id' => $schedule?->id,
                'status_code' => BookingStatus::PENDING,
                'patient_name' => $validated['patient_name'],
                'patient_phone' => $validated['patient_phone'],
                'patient_age' => $validated['patient_age'] ?? null,
                'booking_date' => $validated['booking_date'],
                'booking_time' => TimeHelper::normalize($validated['booking_time']) ?? $validated['booking_time'],
                'has_pending_proposal' => false,
                'notes' => $validated['notes'] ?? null,
            ]);

            $booking->bookingHistories()->create([
                'status_code' => BookingStatus::PENDING,
                'notes' => 'Booking created.',
                'changed_by' => $user->id,
            ]);

            return $booking;
        });

        $booking->load([
            'partner.user',
            'partner.partnerType',
            'partner.partnerSpeciality',
            'partner.wilaya',
            'partner.commune',
            'partnerService.partnerServiceCategory',
            'partnerSchedule',
            'bookingHistories.changedBy',
        ]);

        try {
            $this->bookingNotificationService->notifyNewBookingCreated($booking);
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch new booking notification', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Appointment booked successfully.',
            'lang' => $lang,
            'booking' => $this->formatBooking($booking, $lang, true),
        ], 201);
    }

    /**
     * PUT/PATCH /api/v2/patient/bookings/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $booking = $this->findPatientBooking($user->patient?->id, $id, false);

        if (! $booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.',
            ], 404);
        }

        if (in_array($booking->status_code, [
            BookingStatus::COMPLETED,
            BookingStatus::CANCELLED,
            BookingStatus::NO_SHOW,
        ], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot modify a completed, cancelled, or no-show appointment.',
            ], 422);
        }

        $validated = $request->validate([
            'status_code' => ['nullable', 'string', Rule::in([
                BookingStatus::CANCELLED->value,
                BookingStatus::CONFIRMED->value,
                BookingStatus::RESCHEDULED->value,
            ])],
            'booking_date' => ['nullable', 'date_format:Y-m-d'],
            'booking_time' => ['nullable', 'string'],
            'partner_service_id' => ['nullable', 'integer', Rule::exists('partner_services', 'id')],
            'notes' => ['nullable', 'string'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $isChangingSchedule = ! empty($validated['booking_date']) || ! empty($validated['booking_time']);

        if (
            $isChangingSchedule
            && $booking->status_code === BookingStatus::CONFIRMED
            && ($validated['status_code'] ?? null) !== BookingStatus::CANCELLED->value
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot reschedule an already confirmed appointment.',
            ], 422);
        }

        $previousStatus = $booking->status_code;
        $acceptedProposal = false;

        DB::transaction(function () use ($user, $booking, $validated, $isChangingSchedule, $previousStatus, &$acceptedProposal): void {
            $newStatus = isset($validated['status_code'])
                ? BookingStatus::from($validated['status_code'])
                : null;

            if ($newStatus === BookingStatus::CONFIRMED && $booking->has_pending_proposal) {
                if ($booking->proposed_date) {
                    $booking->booking_date = $booking->proposed_date;
                }
                if ($booking->proposed_time) {
                    $booking->booking_time = $booking->proposed_time;
                }
                $booking->proposed_date = null;
                $booking->proposed_time = null;
                $booking->has_pending_proposal = false;
                $acceptedProposal = true;
            }

            if (! empty($validated['booking_date'])) {
                $booking->booking_date = $validated['booking_date'];
                $carbonDate = Carbon::parse($validated['booking_date']);
                $schedule = PartnerSchedule::where('partner_id', $booking->partner_id)
                    ->where('day_of_week', $carbonDate->dayOfWeek)
                    ->first();
                $booking->partner_schedule_id = $schedule?->id;
            }

            if (! empty($validated['booking_time'])) {
                $booking->booking_time = TimeHelper::normalize($validated['booking_time']) ?? $validated['booking_time'];
            }

            if (array_key_exists('partner_service_id', $validated)) {
                $booking->partner_service_id = $validated['partner_service_id'];
            }

            if (array_key_exists('notes', $validated)) {
                $booking->notes = $validated['notes'];
            }

            if ($isChangingSchedule) {
                $booking->proposed_date = null;
                $booking->proposed_time = null;
                $booking->has_pending_proposal = false;
            }

            if ($newStatus !== null) {
                $booking->status_code = $newStatus;
            }

            $booking->save();

            if ($booking->status_code !== $previousStatus || $isChangingSchedule) {
                $booking->bookingHistories()->create([
                    'status_code' => $booking->status_code,
                    'notes' => $validated['notes'] ?? ($isChangingSchedule ? 'Appointment rescheduled.' : 'Booking updated.'),
                    'changed_by' => $user->id,
                ]);
            }
        });

        $booking->load([
            'partner.user',
            'partner.partnerType',
            'partner.partnerSpeciality',
            'partner.wilaya',
            'partner.commune',
            'partnerService.partnerServiceCategory',
            'partnerSchedule',
            'bookingHistories.changedBy',
        ]);

        if ($acceptedProposal) {
            try {
                $this->bookingNotificationService->notifyProposalConfirmed($booking);
            } catch (\Throwable $e) {
                Log::warning('Failed to dispatch proposal confirmed notification', [
                    'booking_id' => $booking->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking updated successfully.',
            'lang' => $lang,
            'booking' => $this->formatBooking($booking, $lang, true),
        ]);
    }

    /**
     * GET /api/v2/patient/bookings/attempt?partner_id=4
     */
    public function attemptBooking(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'partner_id' => ['required', 'integer', Rule::exists('partners', 'id')],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);

        $partner = Partner::with([
            'user',
            'partnerType',
            'partnerSpeciality',
            'wilaya',
            'commune',
            'services' => fn ($q) => $q->where('is_active', true)->with('partnerServiceCategory'),
            'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week'),
        ])->find($validated['partner_id']);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'patient_info' => [
                'name' => $user->name,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'approximate_age' => $user->patient?->approximate_age,
            ],
            'partner' => [
                'id' => (int) $partner->id,
                'name' => $partner->name ?? $partner->user?->full_name ?? $partner->user?->name,
                'image_url' => $partner->user?->full_image_url,
                'partner_type' => $partner->partnerType ? [
                    'code' => $partner->partnerType->code,
                    'label' => $this->pickLang($partner->partnerType, $lang),
                    'hex' => $partner->partnerType->hex,
                ] : null,
                'speciality_label' => $this->pickLang($partner->partnerSpeciality, $lang) ?? $partner->custom_speciality,
                'wilaya_name' => $this->pickLang($partner->wilaya, $lang),
                'commune_name' => $this->pickLang($partner->commune, $lang),
                'address' => $partner->address,
            ],
            'services' => $partner->services->map(fn ($service) => [
                'id' => $service->id,
                'name' => $service->name,
                'description' => $service->description,
                'price' => $service->price !== null ? (float) $service->price : null,
                'duration_minutes' => $service->duration_minutes,
                'category' => $service->partnerServiceCategory ? [
                    'code' => $service->partnerServiceCategory->code,
                    'label' => $this->pickLang($service->partnerServiceCategory, $lang),
                ] : null,
            ])->values(),
            'schedules' => $partner->schedules->map(fn ($schedule) => [
                'id' => $schedule->id,
                'day_of_week' => $schedule->day_of_week,
                'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
                'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
            ])->values(),
        ]);
    }

    private function findPatientBooking(?int $patientId, int $id, bool $detailed): ?Booking
    {
        if (! $patientId) {
            return null;
        }

        $relations = [
            'partner.user',
            'partner.partnerType',
            'partner.partnerSpeciality',
            'partner.wilaya',
            'partner.commune',
            'partnerService.partnerServiceCategory',
        ];

        if ($detailed) {
            $relations[] = 'partnerSchedule';
            $relations[] = 'bookingHistories.changedBy';
        }

        return Booking::with($relations)
            ->where('patient_id', $patientId)
            ->find($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBooking(Booking $booking, string $lang, bool $detailed): array
    {
        $partner = $booking->partner;
        $service = $booking->partnerService;

        $data = [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'patient_id' => $booking->patient_id,
            'partner_id' => $booking->partner_id,
            'patient_name' => $booking->patient_name,
            'patient_phone' => $booking->patient_phone,
            'patient_age' => $booking->patient_age,
            'booking_date' => $booking->booking_date?->format('Y-m-d'),
            'booking_time' => $booking->booking_time ? substr($booking->booking_time, 0, 5) : null,
            'status_code' => $booking->status_code?->value,
            'status_label' => $booking->status_code?->label($lang),
            'proposed_date' => $booking->proposed_date?->format('Y-m-d'),
            'proposed_time' => $booking->proposed_time ? substr($booking->proposed_time, 0, 5) : null,
            'has_pending_proposal' => (bool) $booking->has_pending_proposal,
            'notes' => $booking->notes,
            'created_at' => $booking->created_at?->toIso8601String(),
            'partner' => $partner ? [
                'id' => $partner->id,
                'name' => $partner->name ?? $partner->user?->full_name ?? $partner->user?->name,
                'image_url' => $partner->user?->full_image_url,
                'phone_public' => $partner->phone_public ?? $partner->user?->phone_number,
                'partner_type' => $partner->partnerType ? [
                    'code' => $partner->partnerType->code,
                    'label' => $this->pickLang($partner->partnerType, $lang),
                    'hex' => $partner->partnerType->hex,
                ] : null,
                'speciality_label' => $this->pickLang($partner->partnerSpeciality, $lang) ?? $partner->custom_speciality,
                'wilaya_name' => $this->pickLang($partner->wilaya, $lang),
                'commune_name' => $this->pickLang($partner->commune, $lang),
                'address' => $partner->address,
            ] : null,
            'service' => $service ? [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price !== null ? (float) $service->price : null,
                'duration_minutes' => $service->duration_minutes,
                'category' => $service->partnerServiceCategory ? [
                    'code' => $service->partnerServiceCategory->code,
                    'label' => $this->pickLang($service->partnerServiceCategory, $lang),
                ] : null,
            ] : null,
        ];

        if ($detailed) {
            $data['schedule'] = $booking->partnerSchedule ? [
                'id' => $booking->partnerSchedule->id,
                'day_of_week' => $booking->partnerSchedule->day_of_week,
                'start_time' => $booking->partnerSchedule->start_time ? substr($booking->partnerSchedule->start_time, 0, 5) : null,
                'end_time' => $booking->partnerSchedule->end_time ? substr($booking->partnerSchedule->end_time, 0, 5) : null,
            ] : null;

            $data['histories'] = $booking->bookingHistories->map(fn (BookingHistory $history) => [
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

    private function pickLang(?object $model, string $lang): ?string
    {
        if (! $model) {
            return null;
        }

        return match ($lang) {
            'fr' => $model->fr ?? $model->en ?? $model->ar ?? null,
            'en' => $model->en ?? $model->fr ?? $model->ar ?? null,
            default => $model->ar ?? $model->fr ?? $model->en ?? null,
        };
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
