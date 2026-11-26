<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicesController extends Controller
{
    /**
     * GET /api/v2/partner/services
     */
    public function index(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $lang = $this->resolveLang($request);
        $services = $partner->services()
            ->with('partnerServiceCategory')
            ->orderBy('id')
            ->get()
            ->map(fn (PartnerService $service) => $this->formatService($service, $lang))
            ->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'count' => $services->count(),
            'services' => $services,
        ]);
    }

    /**
     * GET /api/v2/partner/services/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $service = $partner->services()
            ->with('partnerServiceCategory')
            ->find($id);

        if (! $service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found.',
            ], 404);
        }

        $lang = $this->resolveLang($request);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'service' => $this->formatService($service, $lang),
        ]);
    }

    /**
     * POST /api/v2/partner/services
     */
    public function store(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'partner_service_category_code' => ['nullable', 'string', Rule::exists('partner_service_categories', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $service = $partner->services()->create([
            'partner_service_category_code' => $validated['partner_service_category_code'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $lang = $this->resolveLang($request);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => 'Service created successfully.',
            'service' => $this->formatService($service->load('partnerServiceCategory'), $lang),
        ], 201);
    }

    /**
     * PUT/PATCH /api/v2/partner/services/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $service = $partner->services()->find($id);
        if (! $service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found.',
            ], 404);
        }

        $validated = $request->validate([
            'partner_service_category_code' => ['nullable', 'string', Rule::exists('partner_service_categories', 'code')],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $service->update($validated);
        $lang = $this->resolveLang($request);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => 'Service updated successfully.',
            'service' => $this->formatService($service->load('partnerServiceCategory'), $lang),
        ]);
    }

    /**
     * DELETE /api/v2/partner/services/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $service = $partner->services()->find($id);
        if (! $service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found.',
            ], 404);
        }

        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Service deleted successfully.',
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
    private function formatService(PartnerService $service, string $lang): array
    {
        $cat = $service->partnerServiceCategory;

        return [
            'id' => $service->id,
            'partner_service_category_code' => $service->partner_service_category_code,
            'category' => $cat ? [
                'code' => $cat->code,
                'label' => match ($lang) {
                    'fr' => $cat->fr ?? $cat->en ?? $cat->ar,
                    'en' => $cat->en ?? $cat->fr ?? $cat->ar,
                    default => $cat->ar ?? $cat->fr ?? $cat->en,
                },
            ] : null,
            'name' => $service->name,
            'description' => $service->description,
            'price' => $service->price !== null ? (float) $service->price : null,
            'duration_minutes' => $service->duration_minutes,
            'is_active' => (bool) $service->is_active,
        ];
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
