<?php

namespace App\Http\Controllers\V1\Api\Partner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\PartnerPatientNote;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientNotesController extends Controller
{
    /**
     * Resolve authenticated partner helper.
     */
    protected function resolvePartner(Request $request): ?Partner
    {
        $user = $request->user();
        if ($user) {
            $partner = Partner::where('user_id', $user->id)->first();
            if ($partner) {
                return $partner;
            }
        }

        return Partner::first();
    }

    /**
     * Get notes for an appointment or patient.
     * Query params:
     * - booking_id: filter by specific booking
     * - patient_id: filter by specific patient
     */
    public function index(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);

        if (! $partner) {
            return response()->json(['notes' => []]);
        }

        $query = PartnerPatientNote::with(['booking', 'patient.user'])
            ->where('partner_id', $partner->id);

        if ($request->filled('booking_id')) {
            $query->where('booking_id', $request->query('booking_id'));
        }

        if ($request->filled('patient_id')) {
            $query->where('patient_id', $request->query('patient_id'));
        }

        $notes = $query->orderBy('created_at', 'desc')->get()->map(function ($note) {
            return [
                'id' => $note->id,
                'partner_id' => $note->partner_id,
                'patient_id' => $note->patient_id,
                'booking_id' => $note->booking_id,
                'title' => $note->title,
                'content' => $note->content,
                'is_private' => (bool) $note->is_private,
                'booking_reference' => $note->booking?->reference,
                'created_at' => $note->created_at?->format('Y-m-d H:i'),
                'updated_at' => $note->updated_at?->format('Y-m-d H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'notes' => $notes,
        ]);
    }

    /**
     * Store a new note.
     */
    public function store(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);

        if (! $partner) {
            return response()->json(['error' => 'Partner profile not found'], 404);
        }

        $validated = $request->validate([
            'patient_id' => ['nullable', 'exists:patients,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $patientId = $validated['patient_id'] ?? null;
        $bookingId = $validated['booking_id'] ?? null;

        if (! $patientId && $bookingId) {
            $booking = Booking::find($bookingId);
            $patientId = $booking?->patient_id;
        }

        if (! $patientId) {
            return response()->json(['error' => 'Patient ID is required or must be determinable from the booking'], 422);
        }

        $note = PartnerPatientNote::create([
            'partner_id' => $partner->id,
            'patient_id' => $patientId,
            'booking_id' => $bookingId,
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'is_private' => $validated['is_private'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Note saved successfully',
            'note' => [
                'id' => $note->id,
                'partner_id' => $note->partner_id,
                'patient_id' => $note->patient_id,
                'booking_id' => $note->booking_id,
                'title' => $note->title,
                'content' => $note->content,
                'is_private' => (bool) $note->is_private,
                'created_at' => $note->created_at?->format('Y-m-d H:i'),
                'updated_at' => $note->updated_at?->format('Y-m-d H:i'),
            ],
        ], 201);
    }

    /**
     * Show a single note.
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);

        $note = PartnerPatientNote::with(['booking', 'patient.user'])
            ->where('id', $id);

        if ($partner) {
            $note->where('partner_id', $partner->id);
        }

        $note = $note->first();

        if (! $note) {
            return response()->json(['error' => 'Note not found'], 404);
        }

        return response()->json([
            'success' => true,
            'note' => [
                'id' => $note->id,
                'partner_id' => $note->partner_id,
                'patient_id' => $note->patient_id,
                'booking_id' => $note->booking_id,
                'title' => $note->title,
                'content' => $note->content,
                'is_private' => (bool) $note->is_private,
                'created_at' => $note->created_at?->format('Y-m-d H:i'),
                'updated_at' => $note->updated_at?->format('Y-m-d H:i'),
            ],
        ]);
    }

    /**
     * Update an existing note.
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);

        $note = PartnerPatientNote::where('id', $id);
        if ($partner) {
            $note->where('partner_id', $partner->id);
        }
        $note = $note->first();

        if (! $note) {
            return response()->json(['error' => 'Note not found'], 404);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        if (array_key_exists('title', $validated)) {
            $note->title = $validated['title'];
        }
        if (array_key_exists('content', $validated)) {
            $note->content = $validated['content'];
        }
        if (array_key_exists('is_private', $validated)) {
            $note->is_private = (bool) $validated['is_private'];
        }

        $note->save();

        return response()->json([
            'success' => true,
            'message' => 'Note updated successfully',
            'note' => [
                'id' => $note->id,
                'partner_id' => $note->partner_id,
                'patient_id' => $note->patient_id,
                'booking_id' => $note->booking_id,
                'title' => $note->title,
                'content' => $note->content,
                'is_private' => (bool) $note->is_private,
                'created_at' => $note->created_at?->format('Y-m-d H:i'),
                'updated_at' => $note->updated_at?->format('Y-m-d H:i'),
            ],
        ]);
    }

    /**
     * Delete a note.
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);

        $note = PartnerPatientNote::where('id', $id);
        if ($partner) {
            $note->where('partner_id', $partner->id);
        }
        $note = $note->first();

        if (! $note) {
            return response()->json(['error' => 'Note not found'], 404);
        }

        $note->delete();

        return response()->json([
            'success' => true,
            'message' => 'Note deleted successfully',
        ]);
    }
}
