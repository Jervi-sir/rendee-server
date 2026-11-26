<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\PartnerPatientNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotesController extends Controller
{
    /**
     * GET /api/v2/partner/notes
     */
    public function index(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'booking_id' => ['nullable', 'integer'],
            'patient_id' => ['nullable', 'integer'],
        ]);

        $query = PartnerPatientNote::with('booking')
            ->where('partner_id', $partner->id);

        if (! empty($validated['booking_id'])) {
            $query->where('booking_id', (int) $validated['booking_id']);
        }

        if (! empty($validated['patient_id'])) {
            $query->where('patient_id', (int) $validated['patient_id']);
        }

        $notes = $query->orderByDesc('created_at')
            ->get()
            ->map(fn (PartnerPatientNote $note) => $this->formatNote($note))
            ->values();

        return response()->json([
            'success' => true,
            'count' => $notes->count(),
            'notes' => $notes,
        ]);
    }

    /**
     * POST /api/v2/partner/notes
     */
    public function store(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'patient_id' => ['nullable', 'integer', Rule::exists('patients', 'id')],
            'booking_id' => ['nullable', 'integer', Rule::exists('bookings', 'id')],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $patientId = $validated['patient_id'] ?? null;
        $bookingId = $validated['booking_id'] ?? null;

        if (! $patientId && $bookingId) {
            $booking = Booking::where('partner_id', $partner->id)->find($bookingId);
            $patientId = $booking?->patient_id;
        }

        if (! $patientId) {
            return response()->json([
                'success' => false,
                'message' => 'Patient ID is required or must be determinable from the booking.',
            ], 422);
        }

        $note = PartnerPatientNote::create([
            'partner_id' => $partner->id,
            'patient_id' => (int) $patientId,
            'booking_id' => $bookingId ? (int) $bookingId : null,
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'is_private' => $validated['is_private'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Note saved successfully.',
            'note' => $this->formatNote($note->load('booking')),
        ], 201);
    }

    /**
     * PUT/PATCH /api/v2/partner/notes/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $note = PartnerPatientNote::where('partner_id', $partner->id)->find($id);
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
            'note' => $this->formatNote($note->load('booking')),
        ]);
    }

    /**
     * DELETE /api/v2/partner/notes/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $note = PartnerPatientNote::where('partner_id', $partner->id)->find($id);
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
            'booking_reference' => $note->booking?->reference,
            'title' => $note->title,
            'content' => $note->content,
            'is_private' => (bool) $note->is_private,
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }
}
