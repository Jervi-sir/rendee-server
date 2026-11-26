<?php

namespace App\Http\Controllers\V2\Commons;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppVersionController extends Controller
{
    private const MESSAGES = [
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

    /**
     * GET /api/v2/app/version-check
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform' => ['nullable', 'string', 'in:android,ios'],
            'version' => ['nullable', 'string', 'max:50'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $platform = strtolower((string) ($validated['platform'] ?? 'android'));
        $clientVersion = (string) ($validated['version'] ?? '1.0.0');

        $platformConfig = config("mobile.{$platform}", []);
        $minVersion = (string) ($platformConfig['min_version'] ?? '1.0.0');
        $latestVersion = (string) ($platformConfig['latest_version'] ?? '1.0.0');
        $storeUrl = (string) ($platformConfig['store_url'] ?? '');

        $isForceUpdate = version_compare($clientVersion, $minVersion, '<');
        $isOptionalUpdate = ! $isForceUpdate && version_compare($clientVersion, $latestVersion, '<');

        $title = null;
        $message = null;
        $buttonText = null;

        if ($isForceUpdate) {
            $title = $this->resolveMessage('force_title', $lang);
            $message = $this->resolveMessage('force_message', $lang);
            $buttonText = $this->resolveMessage('button_text', $lang);
        } elseif ($isOptionalUpdate) {
            $title = $this->resolveMessage('optional_title', $lang);
            $message = $this->resolveMessage('optional_message', $lang);
            $buttonText = $this->resolveMessage('button_text', $lang);
        }

        return response()->json([
            'success' => true,
            'update_required' => $isForceUpdate || $isOptionalUpdate,
            'force_update' => $isForceUpdate,
            'current_version' => $clientVersion,
            'min_version' => $minVersion,
            'latest_version' => $latestVersion,
            'title' => $title,
            'message' => $message,
            'button_text' => $buttonText,
            'store_url' => $storeUrl,
        ]);
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    private function resolveMessage(string $key, string $lang): string
    {
        if ($lang === 'ar') {
            $configured = config("mobile.messages.{$key}");
            if (is_string($configured) && $configured !== '') {
                return $configured;
            }
        }

        return self::MESSAGES[$key][$lang] ?? self::MESSAGES[$key]['ar'];
    }
}
