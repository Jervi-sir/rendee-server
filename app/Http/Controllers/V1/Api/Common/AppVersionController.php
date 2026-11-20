<?php

namespace App\Http\Controllers\V1\Api\Common;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppVersionController extends Controller
{
    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    private function msg(string $key, string $lang): string
    {
        $messages = [
            'force_title' => [
                'ar' => 'تحديث إجباري متوفر',
                'fr' => 'Mise à jour obligatoire disponible',
                'en' => 'Mandatory Update Available',
            ],
            'force_message' => [
                'ar' => 'يرجى التحديث إلى أحدث إصدار للمتابعة.',
                'fr' => 'Veuillez mettre à jour vers la dernière version pour continuer.',
                'en' => 'Please update to the latest version to continue.',
            ],
            'optional_title' => [
                'ar' => 'تحديث جديد متوفر',
                'fr' => 'Nouvelle mise à jour disponible',
                'en' => 'New Update Available',
            ],
            'optional_message' => [
                'ar' => 'يتوفر إصدار أحدث من التطبيق.',
                'fr' => 'Une version plus récente de l’application est disponible.',
                'en' => 'A newer version of the app is available.',
            ],
            'button_text' => [
                'ar' => 'تحديث الآن',
                'fr' => 'Mettre à jour',
                'en' => 'Update Now',
            ],
        ];

        return $messages[$key][$lang] ?? $messages[$key]['ar'];
    }

    /**
     * Check if the client application requires or recommends an update.
     */
    public function check(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $platform = strtolower((string) $request->query('platform', 'android'));
        if (! in_array($platform, ['android', 'ios'], true)) {
            $platform = 'android';
        }

        $clientVersion = (string) $request->query('version', '1.0.0');
        $platformConfig = config("mobile.{$platform}", []);

        $minVersion = (string) ($platformConfig['min_version'] ?? '1.0.0');
        $latestVersion = (string) ($platformConfig['latest_version'] ?? '1.0.0');
        $storeUrl = (string) ($platformConfig['store_url'] ?? '');

        $messages = config('mobile.messages', []);

        $isForceUpdate = version_compare($clientVersion, $minVersion, '<');
        $isOptionalUpdate = ! $isForceUpdate && version_compare($clientVersion, $latestVersion, '<');

        if ($isForceUpdate) {
            return response()->json([
                'update_required' => true,
                'force_update' => true,
                'current_version' => $clientVersion,
                'min_version' => $minVersion,
                'latest_version' => $latestVersion,
                'title' => $messages['force_title'] ?? $this->msg('force_title', $lang),
                'message' => $messages['force_message'] ?? $this->msg('force_message', $lang),
                'button_text' => $messages['button_text'] ?? $this->msg('button_text', $lang),
                'store_url' => $storeUrl,
            ]);
        }

        if ($isOptionalUpdate) {
            return response()->json([
                'update_required' => true,
                'force_update' => false,
                'current_version' => $clientVersion,
                'min_version' => $minVersion,
                'latest_version' => $latestVersion,
                'title' => $messages['optional_title'] ?? $this->msg('optional_title', $lang),
                'message' => $messages['optional_message'] ?? $this->msg('optional_message', $lang),
                'button_text' => $messages['button_text'] ?? $this->msg('button_text', $lang),
                'store_url' => $storeUrl,
            ]);
        }

        return response()->json([
            'update_required' => false,
            'force_update' => false,
            'current_version' => $clientVersion,
            'min_version' => $minVersion,
            'latest_version' => $latestVersion,
            'title' => null,
            'message' => null,
            'button_text' => null,
            'store_url' => $storeUrl,
        ]);
    }
}
