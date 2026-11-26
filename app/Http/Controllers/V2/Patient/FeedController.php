<?php

namespace App\Http\Controllers\V2\Patient;

use App\Http\Controllers\Controller;
use App\Models\LikedPartner;
use App\Models\Partner;
use App\Models\PartnerSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    /**
     * GET /api/v2/patient/feed
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
            'wilaya_code' => ['nullable', 'string', 'max:10'],
            'partner_type_code' => ['nullable', 'string', 'max:50'],
            'partner_speciality_code' => ['nullable', 'string', 'max:50'],
            'on_duty' => ['nullable', 'boolean'],
            'emergency_24_7' => ['nullable', 'boolean'],
            'near_me' => ['nullable', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $user = $request->user();

        $userLat = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $userLng = isset($validated['lng']) ? (float) $validated['lng'] : null;
        $nearMe = $request->boolean('near_me');
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 10);

        $likedPartnerIds = $user
            ? LikedPartner::where('user_id', $user->id)->pluck('partner_id')->all()
            : [];

        $todayDayOfWeek = now()->dayOfWeek;

        $partnerQuery = Partner::with([
            'user',
            'partnerType',
            'partnerSpeciality',
            'wilaya',
            'commune',
            'schedules' => fn ($q) => $q->where('day_of_week', $todayDayOfWeek)->where('is_active', true),
        ])
            ->withCount('likes')
            ->where('is_active', true)
            ->where('is_available', true);

        if (! empty($validated['query'])) {
            $search = trim($validated['query']);
            $partnerQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%")
                    ->orWhere('custom_speciality', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('partnerSpeciality', function ($sq) use ($search) {
                        $sq->where('ar', 'like', "%{$search}%")
                            ->orWhere('en', 'like', "%{$search}%")
                            ->orWhere('fr', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('partnerType', function ($pq) use ($search) {
                        $pq->where('ar', 'like', "%{$search}%")
                            ->orWhere('en', 'like', "%{$search}%")
                            ->orWhere('fr', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($validated['wilaya_code'])) {
            $partnerQuery->where('wilaya_code', $validated['wilaya_code']);
        }

        if (! empty($validated['partner_type_code'])) {
            $partnerQuery->where('partner_type_code', $validated['partner_type_code']);
        }

        if (! empty($validated['partner_speciality_code'])) {
            $specCode = $validated['partner_speciality_code'];
            $partnerQuery->where(function ($q) use ($specCode) {
                $q->where('partner_speciality_code', $specCode)
                    ->orWhere('custom_speciality', 'like', "%{$specCode}%");
            });
        }

        if ($request->boolean('on_duty')) {
            $partnerQuery->where('is_on_duty', true);
        }

        if ($request->boolean('emergency_24_7')) {
            $partnerQuery->where('emergency_24_7', true);
        }

        if ($nearMe && $userLat !== null && $userLng !== null) {
            $partnerQuery->whereNotNull('lat')->whereNotNull('lng');
        }

        $partners = $partnerQuery->get();
        $results = [];

        foreach ($partners as $partner) {
            $lat = $partner->lat !== null ? (float) $partner->lat : ($partner->commune?->latitude ?? $partner->wilaya?->lat);
            $lng = $partner->lng !== null ? (float) $partner->lng : ($partner->commune?->longitude ?? $partner->wilaya?->lng);

            $distance = $this->calculateDistance($userLat, $userLng, $lat, $lng);

            if ($nearMe && $userLat !== null && $userLng !== null && ($distance === null || $distance > 50)) {
                continue;
            }

            $results[] = $this->formatPartnerFeedItem($partner, $lang, $likedPartnerIds, $distance, $lat, $lng);
        }

        if ($userLat !== null && $userLng !== null) {
            usort($results, fn (array $a, array $b) => ($a['distance'] ?? INF) <=> ($b['distance'] ?? INF));
        }

        $total = count($results);
        $offset = ($page - 1) * $perPage;
        $pagedResults = array_slice($results, $offset, $perPage);
        $nextPage = ($offset + $perPage < $total) ? $page + 1 : null;

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'results' => array_values($pagedResults),
            'current_page' => $page,
            'per_page' => $perPage,
            'next_page' => $nextPage,
            'total' => $total,
        ]);
    }

    /**
     * @param  int[]  $likedPartnerIds
     * @return array<string, mixed>
     */
    private function formatPartnerFeedItem(
        Partner $partner,
        string $lang,
        array $likedPartnerIds,
        ?float $distance,
        ?float $lat,
        ?float $lng,
    ): array {
        $partnerTypeLabel = $this->pickLang($partner->partnerType, $lang);
        $specialityLabel = $this->pickLang($partner->partnerSpeciality, $lang)
            ?? $partner->custom_speciality
            ?? $partnerTypeLabel;

        /** @var PartnerSchedule|null $todaySchedule */
        $todaySchedule = $partner->schedules->first();

        return [
            'id' => (int) $partner->id,
            'name' => $partner->name ?? $partner->user?->full_name ?? $partner->user?->name,
            'image_url' => $partner->user?->full_image_url,
            'phone_public' => $partner->phone_public ?? $partner->user?->phone_number,
            'bio' => $partner->bio,
            'years_experience' => $partner->years_experience,
            'partner_type' => $partner->partnerType ? [
                'code' => $partner->partnerType->code,
                'label' => $partnerTypeLabel,
                'hex' => $partner->partnerType->hex,
                'icon_svg_dark_url' => $partner->partnerType->icon_svg_dark_url,
                'icon_svg_light_url' => $partner->partnerType->icon_svg_light_url,
            ] : null,
            'partner_speciality' => $partner->partnerSpeciality ? [
                'code' => $partner->partnerSpeciality->code,
                'label' => $this->pickLang($partner->partnerSpeciality, $lang),
            ] : null,
            'speciality_label' => $specialityLabel,
            'location' => [
                'wilaya_code' => $partner->wilaya_code,
                'wilaya_name' => $this->pickLang($partner->wilaya, $lang),
                'commune_id' => $partner->commune_id,
                'commune_name' => $this->pickLang($partner->commune, $lang),
                'city' => $partner->city,
                'address' => $partner->address,
                'lat' => $lat,
                'lng' => $lng,
            ],
            'distance' => $distance,
            'is_liked' => in_array($partner->id, $likedPartnerIds, true),
            'likes_count' => (int) ($partner->likes_count ?? 0),
            'is_available' => (bool) $partner->is_available,
            'is_on_duty' => (bool) $partner->is_on_duty,
            'emergency_24_7' => (bool) $partner->emergency_24_7,
            'today_schedule' => $todaySchedule ? [
                'day_of_week' => $todaySchedule->day_of_week,
                'start_time' => $todaySchedule->start_time,
                'end_time' => $todaySchedule->end_time,
                'is_active' => (bool) $todaySchedule->is_active,
            ] : null,
        ];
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

    private function calculateDistance(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 1);
    }
}
