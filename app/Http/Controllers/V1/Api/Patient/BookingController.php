<?php

namespace App\Http\Controllers\V1\Api\Patient;

use App\Http\Controllers\Controller;
use App\Http\Controllers\V1\Api\Concerns\ResolvesLocale;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\PartnerSchedule;
use App\Models\Patient;
use App\Models\User;
use App\Services\Notification\BookingNotificationService;
use App\Support\TimeHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    use ResolvesLocale;
    public function __construct(
        protected BookingNotificationService $bookingNotificationService
    ) {}
    /**
     * GET /api/v1/patient/bookings
     *
     * Response JSON:
     * {
     *   "bookings": [
     *     {
     *       "id": 1,
     *       "reference": "BK-A1B2C3D4",
     *       "patient_id": 2,
     *       "partner_id": 4,
     *       "patient_name": "Ahmed Benali",
     *       "patient_phone": "0551111111",
     *       "booking_date": "2026-08-25",
     *       "booking_time": "10:30:00",
     *       "status_code": "confirmed",
     *       "is_center": false,
     *       "proposed_date": null,
     *       "proposed_time": null,
     *       "has_pending_proposal": false,
     *       "notes": "Consultation générale",
     *       "created_at": "2026-08-18T00:30:00.000000Z",
     *       "provider": {
     *         "id": 4,
     *         "name": "Dr. Karim Amrani"
     *       },
     *       "service": {
     *         "id": 1,
     *         "name": "Consultation Générale",
     *         "price": 2000,
     *         "duration_minutes": 30
     *       }
     *     }
     *   ],
     *   "current_page": 1,
     *   "next_page": null,
     *   "total": 1
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $patientId = $user && $user->patient ? $user->patient->id : null;

        if (! $patientId) {
            $firstPatient = Patient::first();
            $patientId = $firstPatient ? $firstPatient->id : null;
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));

        $query = Booking::with([
            'partner' => ['user', 'speciality', 'profession', 'wilaya', 'commune'],
            'service.serviceCatalog',
            'status',
        ])
            ->where('patient_id', $patientId);

        if ($request->has('status_code')) {
            $query->where('status_code', $request->query('status_code'));
        }

        $paginator = $query->orderBy('updated_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $bookings = collect($paginator->items())->map(fn ($b) => $b->formatForPatient(false));

        return response()->json([
            'bookings' => $bookings,
            'current_page' => $paginator->currentPage(),
            'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            'total' => $paginator->total(),
        ]);
    }

    /**
     * GET /api/v1/patient/bookings/{id}
     *
     * Response JSON:
     * {
     *   "booking": {
     *     "id": 1,
     *     "reference": "BK-A1B2C3D4",
     *     "patient_id": 2,
     *     "partner_id": 4,
     *     "patient_name": "Ahmed Benali",
     *     "patient_phone": "0551111111",
     *     "booking_date": "2026-08-25",
     *     "booking_time": "10:30:00",
     *     "status_code": "confirmed",
     *     "is_center": false,
     *     "proposed_date": null,
     *     "proposed_time": null,
     *     "has_pending_proposal": false,
     *     "notes": "Consultation générale",
     *     "created_at": "2026-08-18T00:30:00.000000Z",
     *     "provider": {
     *       "id": 4,
     *       "name": "Dr. Karim Amrani"
     *     },
     *     "service": {
     *       "id": 1,
     *       "name": "Consultation Générale",
     *       "price": 2000,
     *       "duration_minutes": 30
     *     },
     *     "status": {
     *       "code": "confirmed",
     *       "en": "Confirmed",
     *       "ar": "مؤكد",
     *       "fr": "Confirmé"
     *     },
     *     "schedule": {
     *       "id": 1,
     *       "day_of_week": 0,
     *       "start_time": "08:30:00",
     *       "end_time": "17:00:00"
     *     },
     *     "histories": [
     *       {
     *         "id": 1,
     *         "status_code": "pending",
     *         "notes": "Rendez-vous créé.",
     *         "created_at": "2026-08-18T00:30:00.000000Z"
     *       }
     *     ]
     *   }
     * }
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $patientId = $user && $user->patient ? $user->patient->id : null;

        $booking = Booking::with([
            'partner' => ['user', 'speciality', 'profession', 'wilaya', 'commune'],
            'service.serviceCatalog',
            'schedule',
            'status',
            'bookingHistories.changedBy',
        ])->find($id);

        if (! $booking || ($patientId && $booking->patient_id !== $patientId)) {
            return response()->json([
                'message' => 'Booking not found.',
            ], 404);
        }

        return response()->json([
            'booking' => $booking->formatForPatient(true),
        ]);
    }

    /**
     * POST /api/v1/patient/bookings
     *
     * Request JSON:
     * {
     *   "partner_id": 4,
     *   "date": "2026-08-25",
     *   "time": "10:30:00",
     *   "service_id": 1,
     *   "patient_name": "Ahmed Benali",
     *   "patient_phone": "0551111111",
     *   "notes": "Consultation de suivi"
     * }
     *
     * Response JSON:
     * {
     *   "success": true,
     *   "message": "Appointment booked successfully.",
     *   "booking": { ... }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'partner_id' => ['nullable', 'integer'],
            'bookable_id' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'string'],
            'service_id' => ['nullable', 'integer'],
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
        ]);

        $partnerId = $validated['partner_id'] ?? $validated['bookable_id'] ?? null;

        if (! $partnerId) {
            return response()->json([
                'message' => 'The partner_id field is required.',
            ], 422);
        }

        $serviceId = $validated['service_id'] ?? null;
        $date = $validated['date'];

        $user = $request->user();
        $patientId = null;
        if ($user && $user->user_role_code === 'patient') {
            $patient = $user->patient;
            if (! $patient) {
                $patient = Patient::create(['user_id' => $user->id]);
            }
            $patientId = $patient->id;
        } else {
            $firstPatient = Patient::first();
            if ($firstPatient) {
                $patientId = $firstPatient->id;
            }
        }

        $partner = Partner::find($partnerId);

        $reference = 'BK-'.strtoupper(Str::random(8));

        $bookingData = [
            'reference' => $reference,
            'patient_id' => $patientId,
            'partner_id' => $partnerId,
            'booking_date' => $date,
            'booking_time' => TimeHelper::normalize($validated['time']) ?? $validated['time'],
            'patient_name' => $validated['patient_name'],
            'patient_phone' => $validated['patient_phone'],
            'status_code' => 'pending',
            'is_center' => $partner ? ($partner->partner_type_code === 'center') : false,
            'has_pending_proposal' => false,
            'notes' => $validated['notes'] ?? null,
        ];

        if ($serviceId) {
            $bookingData['partner_service_id'] = $serviceId;
        }

        $carbonDate = Carbon::parse($date);
        $schedule = PartnerSchedule::where('partner_id', $partnerId)
            ->where('day_of_week', $carbonDate->dayOfWeek)
            ->first();

        if ($schedule) {
            $bookingData['partner_schedule_id'] = $schedule->id;
        }

        $booking = Booking::create($bookingData);

        $booking->bookingHistories()->create([
            'status_code' => 'pending',
            'notes' => 'Rendez-vous créé.',
            'changed_by' => $user?->id,
        ]);

        $booking->load([
            'partner' => ['user', 'speciality', 'profession', 'wilaya', 'commune'],
            'service.serviceCatalog',
            'status',
        ]);

        try {
            $this->bookingNotificationService->notifyNewBookingCreated($booking);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to dispatch new booking notification', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Appointment booked successfully.',
            'booking' => $booking->formatForPatient(true),
        ], 201);
    }

    /**
     * GET /api/v1/patient/bookings/attempt?partner_id=4
     *
     * Response JSON:
     * {
     *   "success": true,
     *   "patient_info": {
     *     "full_name": "Ahmed Benali",
     *     "first_name": "Ahmed",
     *     "last_name": "Benali",
     *     "email": "patient@rendee.dz",
     *     "phone": "0551111111",
     *     "phone_number": "0551111111"
     *   },
     *   "bookable": {
     *     "id": 4,
     *     "name": "Dr. Karim Amrani",
     *     "partner_type": "doctor",
     *     "is_center": false
     *   },
     *   "services": [ ... ],
     *   "schedules": [ ... ]
     * }
     */
    public function attemptBooking(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            $user = User::first();
        }

        $partnerId = $request->query('partner_id') ?? $request->query('bookable_id');
        $partner = null;

        if ($partnerId) {
            $partner = Partner::with(['user', 'profession', 'speciality', 'wilaya', 'commune', 'services', 'schedules'])->find($partnerId);
        }

        if (! $partner) {
            $partner = Partner::with(['user', 'profession', 'speciality', 'wilaya', 'commune', 'services', 'schedules'])->first();
        }

        // Prefilled patient data from logged in user
        $patientInfo = [
            'full_name' => $user?->full_name ?? $user?->name ?? '',
            'first_name' => $user?->full_name ? Str::before($user->full_name, ' ') : ($user?->name ?? ''),
            'last_name' => $user?->full_name ? Str::after($user->full_name, ' ') : '',
            'email' => $user?->email ?? '',
            'phone' => $user?->phone_number ?? '',
            'phone_number' => $user?->phone_number ?? '',
        ];

        // Partner details & services
        $services = [];
        if ($partner && $partner->services) {
            $services = $partner->services->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'price' => $s->price,
                'duration_minutes' => $s->duration_minutes,
                'description' => $s->description,
                'is_active' => $s->is_active,
            ])->toArray();
        }

        // Partner Schedules
        $daysOfWeek = [
            0 => ['en' => 'Sunday', 'ar' => 'الأحد', 'fr' => 'Dimanche'],
            1 => ['en' => 'Monday', 'ar' => 'الاثنين', 'fr' => 'Lundi'],
            2 => ['en' => 'Tuesday', 'ar' => 'الثلاثاء', 'fr' => 'Mardi'],
            3 => ['en' => 'Wednesday', 'ar' => 'الأربعاء', 'fr' => 'Mercredi'],
            4 => ['en' => 'Thursday', 'ar' => 'الخميس', 'fr' => 'Jeudi'],
            5 => ['en' => 'Friday', 'ar' => 'الجمعة', 'fr' => 'Vendredi'],
            6 => ['en' => 'Saturday', 'ar' => 'السبت', 'fr' => 'Samedi'],
        ];

        $schedules = [];
        if ($partner && $partner->schedules) {
            $schedules = $partner->schedules->map(function ($sch) use ($daysOfWeek) {
                $dayMeta = $daysOfWeek[$sch->day_of_week] ?? ['en' => 'Day '.$sch->day_of_week, 'ar' => 'اليوم '.$sch->day_of_week, 'fr' => 'Jour '.$sch->day_of_week];

                return [
                    'id' => $sch->id,
                    'day_of_week' => $sch->day_of_week,
                    'day_name' => $dayMeta['ar'],
                    'day_name_ar' => $dayMeta['ar'],
                    'day_name_fr' => $dayMeta['fr'],
                    'day_name_en' => $dayMeta['en'],
                    'start_time' => $sch->start_time,
                    'end_time' => $sch->end_time,
                    'slot_duration_minutes' => 30,
                    'is_active' => $sch->is_active,
                    'morning_is_active' => $sch->morning_is_active,
                    'morning_start_time' => $sch->morning_start_time,
                    'morning_end_time' => $sch->morning_end_time,
                    'evening_is_active' => $sch->evening_is_active,
                    'evening_start_time' => $sch->evening_start_time,
                    'evening_end_time' => $sch->evening_end_time,
                ];
            })->toArray();
        }

        $specialtyLabel = $partner?->display_speciality ?? $partner?->specialty?->ar ?? $partner?->specialty?->en ?? $partner?->custom_speciality;
        $professionLabel = $partner?->profession?->ar ?? $partner?->profession?->en ?? ($partner?->profession_code === 'center' ? 'مركز طبي' : 'طبيب');
        $imageUrl = $partner?->user?->image_url ? (str_starts_with($partner->user->image_url, 'http') ? $partner->user->image_url : url($partner->user->image_url)) : null;

        $communeLabel = $partner?->commune?->ar ?? $partner?->commune?->fr ?? $partner?->commune?->en ?? $partner?->city;
        $wilayaName = $partner?->wilaya?->ar ?? $partner?->wilaya?->fr ?? $partner?->wilaya?->en ?? null;
        $locationLabel = implode(', ', array_filter([$partner?->address, $communeLabel, $wilayaName])) ?: ($partner?->location ?? 'الجزائر');
        $lat = $partner?->lat !== null ? (float) $partner->lat : ($partner?->wilaya?->lat ? (float) $partner->wilaya->lat : null);
        $lng = $partner?->lng !== null ? (float) $partner->lng : ($partner?->wilaya?->lng ? (float) $partner->wilaya->lng : null);

        $bookable = [
            'id' => $partner?->id ?? 1,
            'name' => $partner?->name ?? $partner?->user?->full_name ?? 'العيادة الطبية',
            'partner_type' => $partner?->profession_code ?? 'doctor',
            'is_center' => $partner ? ($partner->profession_code === 'center') : false,
            'title' => $professionLabel,
            'profession' => $professionLabel,
            'profession_code' => $partner?->profession_code,
            'specialty' => $specialtyLabel,
            'speciality' => $specialtyLabel,
            'speciality_code' => $partner?->speciality_code,
            'custom_speciality' => $partner?->custom_speciality,
            'address' => $partner?->address,
            'city' => $partner?->city ?? $communeLabel,
            'commune_id' => $partner?->commune_id,
            'commune_code' => $partner?->commune?->code,
            'commune' => $communeLabel,
            'wilaya_code' => $partner?->wilaya_code,
            'wilaya' => $wilayaName,
            'wilaya_name' => $wilayaName,
            'location' => $locationLabel,
            'lat' => $lat,
            'lng' => $lng,
            'image_url' => $imageUrl,
            'avatar' => $imageUrl,
            'profile_pic' => $imageUrl,
        ];

        return response()->json([
            'success' => true,
            'patient_info' => $patientInfo,
            'bookable' => $bookable,
            'services' => $services,
            'schedules' => $schedules,
        ]);
    }

    /**
     * POST /api/v1/patient/bookings/{id}/confirm-proposal
     *
     * Response JSON:
     * {
     *   "success": true,
     *   "message": "Proposal confirmed successfully.",
     *   "booking": { ... }
     * }
     */
    public function confirmProposal(Request $request, int $id): JsonResponse
    {
        $booking = Booking::find($id);

        if (! $booking) {
            return response()->json(['message' => 'Booking not found.'], 404);
        }

        if ($booking->proposed_date) {
            $booking->booking_date = $booking->proposed_date;
        }

        if ($booking->proposed_time) {
            $booking->booking_time = $booking->proposed_time;
        }

        $booking->status_code = 'confirmed';
        $booking->has_pending_proposal = false;
        $booking->proposed_date = null;
        $booking->proposed_time = null;
        $booking->save();

        $booking->load(['partner.user', 'service', 'status']);

        try {
            $this->bookingNotificationService->notifyProposalConfirmed($booking);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to dispatch proposal confirmed notification', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Proposal confirmed successfully.',
            'booking' => $booking->formatForPatient(true),
        ]);
    }

    /**
     * PUT/PATCH /api/v1/patient/bookings/{id}
     *
     * Edit booking date/time if not confirmed yet.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $patientId = $user && $user->patient ? $user->patient->id : null;

        $booking = Booking::with([
            'partner' => ['user', 'speciality', 'profession', 'wilaya', 'commune'],
            'service.serviceCatalog',
            'status',
        ])->find($id);

        if (! $booking || ($patientId && $booking->patient_id !== $patientId)) {
            return response()->json(['message' => 'Booking not found.'], 404);
        }

        if ($booking->status_code === 'confirmed') {
            return response()->json([
                'message' => $this->tr([
                'ar' => 'لا يمكن تعديل موعد تم تأكيده بالفعل، يرجى التواصل مع العيادة.',
                'fr' => 'Impossible de modifier un rendez-vous déjà confirmé, veuillez contacter la clinique.',
                'en' => 'Cannot modify an already confirmed appointment, please contact the clinic.',
            ], $this->resolveLang()),
            ], 422);
        }

        if (in_array($booking->status_code, ['completed', 'cancelled', 'no_show'])) {
            return response()->json([
                'message' => $this->tr([
                'ar' => 'لا يمكن تعديل موعد منتهي أو ملغى.',
                'fr' => 'Impossible de modifier un rendez-vous terminé ou annulé.',
                'en' => 'Cannot modify a completed or cancelled appointment.',
            ], $this->resolveLang()),
            ], 422);
        }

        $validated = $request->validate([
            'booking_date' => ['nullable', 'date_format:Y-m-d'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'booking_time' => ['nullable', 'string'],
            'time' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $newDate = $validated['booking_date'] ?? $validated['date'] ?? null;
        $newTime = $validated['booking_time'] ?? $validated['time'] ?? null;

        if ($newDate) {
            $booking->booking_date = $newDate;
            $carbonDate = Carbon::parse($newDate);
            $schedule = PartnerSchedule::where('partner_id', $booking->partner_id)
                ->where('day_of_week', $carbonDate->dayOfWeek)
                ->first();
            if ($schedule) {
                $booking->partner_schedule_id = $schedule->id;
            }
        }

        if ($newTime) {
            $booking->booking_time = TimeHelper::normalize($newTime) ?? $newTime;
        }

        if (array_key_exists('notes', $validated)) {
            $booking->notes = $validated['notes'];
        }

        // If patient picked a new time, reset previous proposals
        $booking->proposed_date = null;
        $booking->proposed_time = null;
        $booking->has_pending_proposal = false;

        $booking->save();

        $booking->load([
            'partner' => ['user', 'speciality', 'profession', 'wilaya', 'commune'],
            'service.serviceCatalog',
            'status',
            'schedule',
            'bookingHistories.changedBy',
        ]);

        return response()->json([
            'success' => true,
            'message' => $this->tr([
                'ar' => 'تم تعديل وقت الموعد بنجاح.',
                'fr' => 'Horaire du rendez-vous modifié avec succès.',
                'en' => 'Appointment time updated successfully.',
            ], $this->resolveLang()),
            'booking' => $booking->formatForPatient(true),
        ]);
    }
}
