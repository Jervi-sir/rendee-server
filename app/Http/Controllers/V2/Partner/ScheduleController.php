<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    private const DAYS = [
        0 => ['ar' => 'الأحد', 'fr' => 'Dimanche', 'en' => 'Sunday'],
        1 => ['ar' => 'الاثنين', 'fr' => 'Lundi', 'en' => 'Monday'],
        2 => ['ar' => 'الثلاثاء', 'fr' => 'Mardi', 'en' => 'Tuesday'],
        3 => ['ar' => 'الأربعاء', 'fr' => 'Mercredi', 'en' => 'Wednesday'],
        4 => ['ar' => 'الخميس', 'fr' => 'Jeudi', 'en' => 'Thursday'],
        5 => ['ar' => 'الجمعة', 'fr' => 'Vendredi', 'en' => 'Friday'],
        6 => ['ar' => 'السبت', 'fr' => 'Samedi', 'en' => 'Saturday'],
    ];

    /**
     * GET /api/v2/partner/schedule
     */
    public function show(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $lang = $this->resolveLang($request);
        $schedules = $partner->schedules()
            ->orderBy('day_of_week')
            ->get()
            ->map(fn (PartnerSchedule $schedule) => $this->formatSchedule($schedule, $lang))
            ->values();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'schedules' => $schedules,
        ]);
    }

    /**
     * POST /api/v2/partner/schedule/upsert
     */
    public function upsert(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedules.*.start_time' => ['nullable', 'string'],
            'schedules.*.end_time' => ['nullable', 'string'],
            'schedules.*.is_active' => ['nullable', 'boolean'],
        ]);

        $lang = $this->resolveLang($request);

        $saved = DB::transaction(function () use ($partner, $validated, $lang): array {
            $results = [];

            foreach ($validated['schedules'] as $item) {
                $schedule = PartnerSchedule::updateOrCreate(
                    [
                        'partner_id' => $partner->id,
                        'day_of_week' => $item['day_of_week'],
                    ],
                    [
                        'start_time' => $item['start_time'] ?? null,
                        'end_time' => $item['end_time'] ?? null,
                        'is_active' => $item['is_active'] ?? true,
                    ]
                );

                $results[] = $this->formatSchedule($schedule, $lang);
            }

            return $results;
        });

        return response()->json([
            'success' => true,
            'message' => 'Schedule saved successfully.',
            'lang' => $lang,
            'schedules' => $saved,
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
    private function formatSchedule(PartnerSchedule $schedule, string $lang): array
    {
        return [
            'id' => $schedule->id,
            'day_of_week' => $schedule->day_of_week,
            'day_label' => self::DAYS[$schedule->day_of_week][$lang] ?? self::DAYS[$schedule->day_of_week]['ar'] ?? null,
            'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
            'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
            'is_active' => (bool) $schedule->is_active,
        ];
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
