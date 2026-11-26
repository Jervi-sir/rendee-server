<?php

namespace App\Http\Controllers\V2\Commons;

use App\Enums\BookingStatus;
use App\Enums\UserRole as UserRoleEnum;
use App\Http\Controllers\Controller;
use App\Models\Commune;
use App\Models\ContactPlatform;
use App\Models\Partner;
use App\Models\PartnerServiceCategory;
use App\Models\PartnerSpeciality;
use App\Models\PartnerType;
use App\Models\UserRole;
use App\Models\Wilaya;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const ALLOWED_INCLUDES = [
        'wilayas',
        'communes',
        'user_roles',
        'booking_statuses',
        'contact_platforms',
        'partner_types',
        'partner_specialities',
        'partner_service_categories',
    ];

    /**
     * GET /api/v2/catalogs
     *
     * Query params:
     * - includes: comma-separated catalog keys or "all" (required)
     * - lang: ar | fr | en (optional, falls back to Accept-Language, then ar)
     * - communes_wilaya_code: filter communes
     * - wilaya_has_partners: boolean, filter wilayas with active partners
     * - partner_type_code: filter partner_specialities & partner_service_categories
     * - partner_with_specialities: boolean, eager-load specialities on partner_types
     */
    public function index(Request $request): JsonResponse
    {
        foreach (['wilaya_has_partners', 'partner_with_specialities'] as $boolKey) {
            if ($request->has($boolKey)) {
                $parsed = filter_var($request->input($boolKey), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsed !== null) {
                    $request->merge([$boolKey => $parsed]);
                }
            }
        }

        $validated = $request->validate([
            'includes' => ['required', 'string'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
            'communes_wilaya_code' => ['nullable', 'string', 'max:10'],
            'wilaya_has_partners' => ['nullable', 'boolean'],
            'partner_type_code' => ['nullable', 'string', 'max:50'],
            'partner_with_specialities' => ['nullable', 'boolean'],
        ]);

        $rawIncludes = trim($validated['includes']);
        $includes = $rawIncludes === 'all'
            ? self::ALLOWED_INCLUDES
            : $this->parseIncludes($rawIncludes);

        if ($includes === []) {
            return response()->json([
                'message' => 'No valid catalog keys provided in includes.',
                'allowed_includes' => self::ALLOWED_INCLUDES,
            ], 422);
        }

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $data = [];

        foreach ($includes as $include) {
            $data[$include] = $this->resolveCatalog($include, $request, $lang);
        }

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'data' => $data,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveCatalog(string $include, Request $request, string $lang): array
    {
        return match ($include) {
            'wilayas' => $this->getWilayas($request, $lang),
            'communes' => $this->getCommunes($request, $lang),
            'user_roles' => $this->getUserRoles($lang),
            'booking_statuses' => $this->getBookingStatuses($lang),
            'contact_platforms' => $this->formatCollection(
                ContactPlatform::query()->orderBy('code')->get()->toArray(),
                $lang
            ),
            'partner_types' => $this->getPartnerTypes($request, $lang),
            'partner_specialities' => $this->getPartnerTypeScoped(
                PartnerSpeciality::class,
                $request,
                $lang
            ),
            'partner_service_categories' => $this->getPartnerTypeScoped(
                PartnerServiceCategory::class,
                $request,
                $lang
            ),
            default => [],
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getWilayas(Request $request, string $lang): array
    {
        $query = Wilaya::query();

        if ($request->boolean('wilaya_has_partners')) {
            $query->whereIn(
                'code',
                Partner::query()
                    ->where('is_active', true)
                    ->whereNotNull('wilaya_code')
                    ->select('wilaya_code')
            );
        }

        return $this->formatCollection(
            $query->orderBy('code')->get()->toArray(),
            $lang
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getCommunes(Request $request, string $lang): array
    {
        $query = Commune::query();

        if ($request->filled('communes_wilaya_code')) {
            $query->where('wilaya_code', $request->query('communes_wilaya_code'));
        }

        return $this->formatCollection(
            $query->orderBy('code')->get()->toArray(),
            $lang
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getUserRoles(string $lang): array
    {
        $roles = UserRole::query()
            ->where('code', '!=', UserRoleEnum::ADMIN->value)
            ->orderBy('code')
            ->get()
            ->toArray();

        if ($roles === []) {
            $roles = array_map(
                fn (UserRoleEnum $role) => $role->toArray(),
                array_filter(
                    UserRoleEnum::cases(),
                    fn (UserRoleEnum $role) => $role !== UserRoleEnum::ADMIN
                )
            );
        }

        return $this->formatCollection($roles, $lang);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getBookingStatuses(string $lang): array
    {
        $items = array_map(
            fn (BookingStatus $status) => $status->toArray(),
            BookingStatus::cases()
        );

        return $this->formatCollection($items, $lang);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getPartnerTypes(Request $request, string $lang): array
    {
        $query = PartnerType::query()->orderBy('code');

        if ($request->boolean('partner_with_specialities')) {
            $query->with('specialities');
        }

        $items = $query->get()->map(function (PartnerType $type) {
            $arr = $type->toArray();
            $arr['icon_svg_dark_url'] = $type->icon_svg_dark_url;
            $arr['icon_svg_light_url'] = $type->icon_svg_light_url;

            return $arr;
        })->all();

        return $this->formatCollection($items, $lang);
    }

    /**
     * @param  class-string<PartnerSpeciality|PartnerServiceCategory>  $modelClass
     * @return array<int, array<string, mixed>>
     */
    private function getPartnerTypeScoped(string $modelClass, Request $request, string $lang): array
    {
        $query = $modelClass::query();

        if ($request->filled('partner_type_code')) {
            $query->where('partner_type_code', $request->query('partner_type_code'));
        }

        return $this->formatCollection(
            $query->orderBy('code')->get()->toArray(),
            $lang
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function formatCollection(array $items, string $lang): array
    {
        return array_values(array_map(
            fn (array $item) => $this->formatCatalogItem($item, $lang),
            $items
        ));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function formatCatalogItem(array $item, string $lang): array
    {
        if (array_key_exists('ar', $item) || array_key_exists('fr', $item) || array_key_exists('en', $item)) {
            $item['label'] = match ($lang) {
                'fr' => $item['fr'] ?? $item['en'] ?? $item['ar'] ?? null,
                'en' => $item['en'] ?? $item['fr'] ?? $item['ar'] ?? null,
                default => $item['ar'] ?? $item['fr'] ?? $item['en'] ?? null,
            };
        }

        unset($item['en'], $item['fr'], $item['ar'], $item['created_at'], $item['updated_at']);

        if (isset($item['specialities']) && is_array($item['specialities'])) {
            $item['specialities'] = $this->formatCollection($item['specialities'], $lang);
        }

        return $item;
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    /**
     * @return string[]
     */
    private function parseIncludes(string $raw): array
    {
        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $raw)),
            fn (string $value): bool => in_array($value, self::ALLOWED_INCLUDES, true)
        )));
    }
}
