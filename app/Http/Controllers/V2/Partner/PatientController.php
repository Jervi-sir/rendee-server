<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\PartnerPatientNote;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /**
     * GET /api/v2/partner/patients
     */
    public function index(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $patientIds = Booking::where('partner_id', $partner->id)
            ->whereNotNull('patient_id')
            ->distinct()
            ->pluck('patient_id');

        $query = Patient::with(['user'])
            ->whereIn('id', $patientIds);

        if (! empty($validated['query'])) {
            $search = trim($validated['query']);
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        $patients = collect($paginator->items())->map(function (Patient $patient) use ($partner) {
            $bookingsCount = Booking::where('partner_id', $partner->id)
                ->where('patient_id', $patient->id)
                ->count();

            $lastVisit = Booking::where('partner_id', $partner->id)
                ->where('patient_id', $patient->id)
                ->orderByDesc('booking_date')
                ->value('booking_date');

            return [
                'id' => $patient->id,
                'name' => $patient->user?->full_name ?? $patient->user?->name,
                'phone_number' => $patient->user?->phone_number,
                'image_url' => $patient->user?->full_image_url,
                'gender' => $patient->gender,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'blood_type' => $patient->blood_type,
                'bookings_count' => $bookingsCount,
                'last_booking_date' => $lastVisit,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'patients' => $patients,
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            'total' => $paginator->total(),
        ]);
    }

    /**
     * GET /api/v2/partner/patients/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $hasBooking = Booking::where('partner_id', $partner->id)
            ->where('patient_id', $id)
            ->exists();

        if (! $hasBooking) {
            return response()->json([
                'success' => false,
                'message' => 'Patient not found.',
            ], 404);
        }

        $patient = Patient::with(['user', 'wilaya', 'commune'])->find($id);
        if (! $patient) {
            return response()->json([
                'success' => false,
                'message' => 'Patient not found.',
            ], 404);
        }

        $lang = $this->resolveLang($request);

        $bookings = Booking::with('partnerService')
            ->where('partner_id', $partner->id)
            ->where('patient_id', $patient->id)
            ->orderByDesc('booking_date')
            ->orderByDesc('booking_time')
            ->get()
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'reference' => $b->reference,
                'booking_date' => $b->booking_date?->format('Y-m-d'),
                'booking_time' => $b->booking_time ? substr($b->booking_time, 0, 5) : null,
                'status_code' => $b->status_code?->value,
                'status_label' => $b->status_code?->label($lang),
                'service_name' => $b->partnerService?->name,
                'notes' => $b->notes,
            ])
            ->values();

        $notes = PartnerPatientNote::where('partner_id', $partner->id)
            ->where('patient_id', $patient->id)
            ->latest()
            ->get()
            ->map(fn (PartnerPatientNote $note) => $this->formatNote($note))
            ->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->user?->full_name ?? $patient->user?->name,
                'phone_number' => $patient->user?->phone_number,
                'email' => $patient->user?->email,
                'image_url' => $patient->user?->full_image_url,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'gender' => $patient->gender,
                'blood_type' => $patient->blood_type,
                'allergies' => $patient->allergies,
                'chronic_diseases' => $patient->chronic_diseases,
                'medications' => $patient->medications,
                'medical_notes' => $patient->medical_notes,
            ],
            'bookings' => $bookings,
            'notes' => $notes,
        ]);
    }

    /**
     * POST /api/v2/partner/patients/{id}/notes
     */
    public function storeNote(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $patient = Patient::find($id);
        if (! $patient) {
            return response()->json([
                'success' => false,
                'message' => 'Patient not found.',
            ], 404);
        }

        $validated = $request->validate([
            'booking_id' => ['nullable', 'integer', Rule::exists('bookings', 'id')],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $note = PartnerPatientNote::create([
            'partner_id' => $partner->id,
            'patient_id' => $patient->id,
            'booking_id' => $validated['booking_id'] ?? null,
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'is_private' => $validated['is_private'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Note created successfully.',
            'note' => $this->formatNote($note),
        ], 201);
    }

    /**
     * PUT/PATCH /api/v2/partner/patients/notes/{noteId}
     */
    public function updateNote(Request $request, int $noteId): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $note = PartnerPatientNote::where('partner_id', $partner->id)->find($noteId);
        if (! $note) {
            return response()->json([
                'success' => false,
                'message' => 'Note not found.',
            ], 404);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $note->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Note updated successfully.',
            'note' => $this->formatNote($note),
        ]);
    }

    /**
     * DELETE /api/v2/partner/patients/notes/{noteId}
     */
    public function destroyNote(Request $request, int $noteId): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $note = PartnerPatientNote::where('partner_id', $partner->id)->find($noteId);
        if (! $note) {
            return response()->json([
                'success' => false,
                'message' => 'Note not found.',
            ], 404);
        }

        $note->delete();

        return response()->json([
            'success' => true,
            'message' => 'Note deleted successfully.',
        ]);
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
    private function formatNote(PartnerPatientNote $note): array
    {
        return [
            'id' => $note->id,
            'partner_id' => $note->partner_id,
            'patient_id' => $note->patient_id,
            'booking_id' => $note->booking_id,
            'title' => $note->title,
            'content' => $note->content,
            'is_private' => (bool) $note->is_private,
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
