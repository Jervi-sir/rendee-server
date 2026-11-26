<?php

namespace App\Http\Controllers\V2\Commons;

use App\Http\Controllers\Controller;
use App\Services\TermsConditions\Actions\ActionTermsService;
use App\Services\TermsConditions\Partner\PartnerTermsService;
use App\Services\TermsConditions\Patient\PatientTermsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TermsController extends Controller
{
    public function __construct(
        protected PatientTermsService $patientTermsService,
        protected PartnerTermsService $partnerTermsService,
        protected ActionTermsService $actionTermsService
    ) {}

    /**
     * GET /api/v2/terms
     */
    public function index(Request $request): JsonResponse
    {
        $locale = $this->resolveLang($request);
        $audience = strtolower(trim((string) $request->query('audience', $request->query('type', 'all'))));
        $withActions = $request->boolean('with_actions', true);

        return match ($audience) {
            'patient' => response()->json($this->patientTermsService->get($locale, $withActions)),
            'partner' => response()->json($this->partnerTermsService->get($locale, $withActions)),
            'actions' => response()->json($this->actionTermsService->get($locale, $request->query('target'))),
            default => response()->json([
                'success' => true,
                'lang' => $locale,
                'locale' => $locale,
                'available_locales' => $this->patientTermsService->getSupportedLocales(),
                'patient' => $this->patientTermsService->get($locale, $withActions),
                'partner' => $this->partnerTermsService->get($locale, $withActions),
            ]),
        };
    }

    /**
     * GET /api/v2/terms/patient
     */
    public function patient(Request $request): JsonResponse
    {
        $locale = $this->resolveLang($request);
        $withActions = $request->boolean('with_actions', true);

        return response()->json($this->patientTermsService->get($locale, $withActions));
    }

    /**
     * GET /api/v2/terms/partner
     */
    public function partner(Request $request): JsonResponse
    {
        $locale = $this->resolveLang($request);
        $withActions = $request->boolean('with_actions', true);

        return response()->json($this->partnerTermsService->get($locale, $withActions));
    }

    /**
     * GET /api/v2/terms/actions
     */
    public function actions(Request $request): JsonResponse
    {
        $locale = $this->resolveLang($request);
        $target = $request->query('target');

        return response()->json($this->actionTermsService->get($locale, $target));
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) (
            $request->query('lang')
            ?? $request->query('locale')
            ?? $request->query('language')
            ?? $request->header('X-Locale')
            ?? $request->header('Accept-Language', 'ar')
        ), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
