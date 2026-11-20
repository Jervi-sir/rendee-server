<?php

namespace App\Http\Controllers\V1\Api\Common;

use App\Http\Controllers\Controller;
use App\Models\Commune;
use App\Models\ContactPlatform;
use App\Models\Partner;
use App\Models\PartnerService;
use App\Models\Profession;
use App\Models\ServiceCatalog;
use App\Models\Speciality;
use App\Models\Status;
use App\Models\UserRole;
use App\Models\Wilaya;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * Allowed catalog includes mapped to their model class.
     *
     * @var array<string, class-string<Model>|null>
     */
    private const CATALOG_MAP = [
        'specialities' => Speciality::class,
        'professional_specialities' => Speciality::class, // Backwards-compatible alias
        'professions' => Profession::class,
        'partner_types' => Profession::class,             // Backwards-compatible alias to professions
        'service_catalogs' => ServiceCatalog::class,
        'wilayas' => Wilaya::class,
        'communes' => Commune::class,
        'contact_platforms' => ContactPlatform::class,
        'statuses' => Status::class,
        'user_roles' => UserRole::class,
        'partner_services' => PartnerService::class,
        'professional_services' => PartnerService::class, // Backwards-compatible alias
        'registery_types' => null,                         // Virtual merged resource
    ];

    /**
     * Get reference catalog data with dynamic includes and filters.
     *
     * Usage examples:
     * - GET /catalogs?includes=specialities,wilayas&profession=doctor
     * - GET /catalogs?includes=service_catalogs&source=doctor
     * - GET /catalogs?includes=all
     */
    public function index(Request $request): JsonResponse
    {
        $rawIncludes = $request->query('includes');

        if ($rawIncludes === null || trim($rawIncludes) === '') {
            return response()->json([
                'message' => 'The includes query parameter is required. Example: ?includes=specialities,wilayas',
            ], 422);
        }

        $rawIncludes = trim($rawIncludes);
        if ($rawIncludes === 'all') {
            $includes = array_keys(self::CATALOG_MAP);
        } else {
            $includes = $this->parseIncludes($rawIncludes);
        }

        $lang = $this->resolveLang($request);
        $data = [];

        foreach ($includes as $include) {
            // 1. Handle Virtual registery_types (Patient user role + Professions)
            if ($include === 'registery_types') {
                $userRoles = UserRole::where('code', UserRole::PATIENT)
                    ->get()
                    ->map(function (UserRole $role) use ($lang) {
                        $arr = $this->formatCatalogItem($role->toArray(), $lang);
                        $arr['source'] = 'user_role';

                        return $arr;
                    });

                $professions = Profession::all()
                    ->map(function (Profession $prof) use ($lang) {
                        $arr = $this->formatCatalogItem($prof->toArray(), $lang);
                        $arr['source'] = 'profession';

                        return $arr;
                    });

                $data['registery_types'] = $userRoles->merge($professions)->values();

                continue;
            }

            if (! isset(self::CATALOG_MAP[$include]) || self::CATALOG_MAP[$include] === null) {
                continue;
            }

            $modelClass = self::CATALOG_MAP[$include];
            /** @var Builder $query */
            $query = $modelClass::query();

            // 2. Apply Domain Filters
            switch ($include) {
                case 'specialities':
                case 'professional_specialities':
                    if ($request->filled('profession') || $request->filled('profession_code')) {
                        $profession = $request->query('profession') ?? $request->query('profession_code');
                        $query->where('profession_code', $profession);
                    }
                    $query->orderBy('code', 'asc');
                    break;

                case 'professions':
                case 'partner_types':
                    if ($request->boolean('with_specialities')) {
                        $query->with('specialities');
                    }
                    $query->orderBy('code', 'asc');
                    break;

                case 'service_catalogs':
                    if ($request->filled('source')) {
                        $query->where('source', $request->query('source'));
                    }
                    $query->orderBy('code', 'asc');
                    break;

                case 'wilayas':
                    if ($request->boolean('has_partners') || $request->boolean('with_partners') || $request->boolean('has_partner')) {
                        $query->whereIn('code', Partner::query()
                            ->where('is_active', true)
                            ->whereNotNull('wilaya_code')
                            ->select('wilaya_code')
                        );
                    }
                    $query->orderBy('code', 'asc');
                    break;

                case 'communes':
                    if ($request->filled('wilaya_code') || $request->filled('wilaya')) {
                        $wilaya = $request->query('wilaya_code') ?? $request->query('wilaya');
                        $query->where('wilaya_code', $wilaya);
                    }
                    $query->orderBy('code', 'asc');
                    break;

                case 'user_roles':
                    // Do not expose admin role publicly
                    $query->where('code', '!=', UserRole::ADMIN)->orderBy('code', 'asc');
                    break;

                case 'partner_services':
                case 'professional_services':
                    $query->where('is_active', true);
                    if ($request->filled('partner_id')) {
                        $query->where('partner_id', $request->query('partner_id'));
                    }
                    break;

                default:
                    $query->orderBy('code', 'asc');
                    break;
            }

            $data[$include] = $query->get()
                ->map(fn ($item) => $this->formatCatalogItem($item->toArray(), $lang))
                ->values();
        }

        return response()->json($data);
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    /**
     * Format a catalog item by replacing en/fr/ar with a single `label`
     * and stripping timestamps.
     *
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
            $item['specialities'] = array_map(
                fn (array $spec) => $this->formatCatalogItem($spec, $lang),
                $item['specialities']
            );
        }

        return $item;
    }

    /**
     * Parse the comma-separated includes string into an array.
     *
     * @return string[]
     */
    private function parseIncludes(string $raw): array
    {
        if ($raw === '' || $raw === '0') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            fn (string $value): bool => $value !== '' && array_key_exists($value, self::CATALOG_MAP),
        ));
    }
}
