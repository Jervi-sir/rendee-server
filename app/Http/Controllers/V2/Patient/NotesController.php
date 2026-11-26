<?php

namespace App\Http\Controllers\V2\Patient;

use App\Http\Controllers\Controller;
use App\Models\PartnerPatientNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotesController extends Controller
{
    /**
     * GET /api/v2/patient/notes
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'partner_id' => ['nullable', 'integer'],
            'booking_id' => ['nullable', 'integer'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $patientId = $user->patient?->id;
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 15);

        if (! $patientId) {
            return response()->json([
                'success' => true,
                'lang' => $lang,
                'notes' => [],
                'current_page' => 1,
                'per_page' => $perPage,
                'next_page' => null,
                'total' => 0,
            ]);
        }

        $query = PartnerPatientNote::with([
            'partner.user',
            'partner.partnerType',
            'partner.partnerSpeciality',
            'booking',
        ])
            ->where('patient_id', $patientId)
            ->where('is_private', false);

        if (! empty($validated['partner_id'])) {
            $query->where('partner_id', (int) $validated['partner_id']);
        }

        if (! empty($validated['booking_id'])) {
            $query->where('booking_id', (int) $validated['booking_id']);
        }

        $paginator = $query->latest()->paginate($perPage, ['*'], 'page', $page);

        $notes = collect($paginator->items())
            ->map(fn (PartnerPatientNote $note) => $this->formatNote($note, $lang))
            ->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'notes' => $notes,
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            'total' => $paginator->total(),
        ]);
    }

    /**
     * GET /api/v2/patient/notes/{id}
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
        $patientId = $user->patient?->id;

        $note = $patientId
            ? PartnerPatientNote::with([
                'partner.user',
                'partner.partnerType',
                'partner.partnerSpeciality',
                'booking',
            ])
                ->where('patient_id', $patientId)
                ->where('is_private', false)
                ->find($id)
            : null;

        if (! $note) {
            return response()->json([
                'success' => false,
                'message' => 'Note not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'note' => $this->formatNote($note, $lang),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatNote(PartnerPatientNote $note, string $lang): array
    {
        $partner = $note->partner;
        $booking = $note->booking;

        return [
            'id' => $note->id,
            'partner_id' => $note->partner_id,
            'patient_id' => $note->patient_id,
            'booking_id' => $note->booking_id,
            'title' => $note->title,
            'content' => $note->content,
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
            'partner' => $partner ? [
                'id' => $partner->id,
                'name' => $partner->name ?? $partner->user?->full_name ?? $partner->user?->name,
                'image_url' => $partner->user?->full_image_url,
                'partner_type' => $partner->partnerType ? [
                    'code' => $partner->partnerType->code,
                    'label' => $this->pickLang($partner->partnerType, $lang),
                    'hex' => $partner->partnerType->hex,
                ] : null,
                'speciality_label' => $this->pickLang($partner->partnerSpeciality, $lang) ?? $partner->custom_speciality,
            ] : null,
            'booking' => $booking ? [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'booking_date' => $booking->booking_date?->format('Y-m-d'),
                'booking_time' => $booking->booking_time ? substr($booking->booking_time, 0, 5) : null,
            ] : null,
        ];
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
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
}
