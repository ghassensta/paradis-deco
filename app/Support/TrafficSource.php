<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Origine des visiteurs : capturée à l'arrivée sur le site (session), puis
 * enregistrée sur la commande. Règle « dernier contact marketing » :
 * une nouvelle arrivée avec UTM / identifiant de clic remplace la source,
 * une simple navigation interne ou un retour direct ne l'efface pas.
 */
final class TrafficSource
{
    public const SESSION_KEY = 'traffic_source';

    /** Canaux affichés dans l'administration (clé => libellé, couleur). */
    public const CHANNELS = [
        'facebook' => ['Facebook', '#1877F2'],
        'instagram' => ['Instagram', '#E1306C'],
        'tiktok' => ['TikTok', '#111111'],
        'google_ads' => ['Google Ads', '#FBBC05'],
        'google' => ['Google (recherche)', '#34A853'],
        'whatsapp' => ['WhatsApp', '#25D366'],
        'email' => ['E-mail', '#6366F1'],
        'other_search' => ['Autres moteurs', '#0EA5E9'],
        'referral' => ['Autres sites', '#A8842F'],
        'direct' => ['Direct', '#9CA3AF'],
    ];

    public static function label(?string $channel): string
    {
        return self::CHANNELS[$channel][0] ?? 'Inconnue';
    }

    public static function color(?string $channel): string
    {
        return self::CHANNELS[$channel][1] ?? '#D1D5DB';
    }

    /** Appelé à chaque page vue (GET) du site public. */
    public static function capture(Request $request): void
    {
        $session = $request->session();
        $utm = array_filter([
            'utm_source' => self::clean($request->query('utm_source'), 100),
            'utm_medium' => self::clean($request->query('utm_medium'), 100),
            'utm_campaign' => self::clean($request->query('utm_campaign'), 150),
        ]);
        $clickId = collect(['fbclid', 'gclid', 'gbraid', 'wbraid', 'ttclid', 'msclkid'])
            ->first(fn ($key) => $request->query->has($key));

        $referrer = (string) $request->headers->get('referer', '');
        $refHost = strtolower((string) parse_url($referrer, PHP_URL_HOST));
        $isInternal = $refHost !== '' && self::sameSite($refHost, $request->getHost());
        $externalReferrer = $refHost !== '' && ! $isInternal;

        // Rien de nouveau : navigation interne, ou retour direct alors qu'une
        // source est déjà connue.
        $hasCampaign = $utm !== [] || $clickId !== null;
        if (! $hasCampaign && ! $externalReferrer && $session->has(self::SESSION_KEY)) {
            return;
        }
        if (! $hasCampaign && $isInternal) {
            return;
        }

        $session->put(self::SESSION_KEY, [
            'source' => self::classify($utm['utm_source'] ?? null, $utm['utm_medium'] ?? null, $clickId, $refHost),
            'utm_source' => $utm['utm_source'] ?? null,
            'utm_medium' => $utm['utm_medium'] ?? null,
            'utm_campaign' => $utm['utm_campaign'] ?? null,
            'referrer' => $externalReferrer ? self::clean($referrer, 255) : null,
            'landing_page' => self::clean('/' . ltrim($request->path(), '/'), 255),
        ]);
    }

    /** Attributs à enregistrer sur la commande. */
    public static function forOrder(Request $request): array
    {
        $data = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return is_array($data) ? $data : ['source' => 'direct'];
    }

    public static function classify(?string $utmSource, ?string $utmMedium, ?string $clickId, string $refHost): string
    {
        $src = strtolower((string) $utmSource);
        $medium = strtolower((string) $utmMedium);

        if ($clickId === 'ttclid' || str_contains($src, 'tiktok')) return 'tiktok';
        if (in_array($clickId, ['gclid', 'gbraid', 'wbraid'], true)) return 'google_ads';
        if (preg_match('/\b(ig|instagram)\b/', $src)) return 'instagram';
        if (preg_match('/\b(fb|facebook|meta)\b/', $src)) return 'facebook';
        if (str_contains($src, 'google')) return in_array($medium, ['cpc', 'ppc', 'paid', 'ads'], true) ? 'google_ads' : 'google';
        if (str_contains($src, 'whatsapp') || $src === 'wa') return 'whatsapp';
        if ($medium === 'email' || str_contains($src, 'mail') || str_contains($src, 'newsletter')) return 'email';

        if ($refHost !== '') {
            if (str_contains($refHost, 'instagram')) return 'instagram';
            if (str_contains($refHost, 'facebook') || $refHost === 'fb.me' || str_ends_with($refHost, '.fb.com')) return 'facebook';
            if (str_contains($refHost, 'tiktok')) return 'tiktok';
            if (str_contains($refHost, 'whatsapp') || $refHost === 'wa.me') return 'whatsapp';
            if (preg_match('/(^|\.)google\./', $refHost)) return 'google';
            if (preg_match('/(bing|yahoo|duckduckgo|qwant|ecosia|yandex)\./', $refHost)) return 'other_search';
            if (preg_match('/(mail\.|outlook|gmail)/', $refHost)) return 'email';
        }

        // fbclid sans référent exploitable : lien Facebook/Instagram.
        if ($clickId === 'fbclid') return 'facebook';
        if ($src !== '') return 'referral';

        return $refHost !== '' ? 'referral' : 'direct';
    }

    private static function sameSite(string $refHost, string $host): bool
    {
        $strip = fn ($h) => preg_replace('/^www\./', '', strtolower($h));

        return $strip($refHost) === $strip($host);
    }

    private static function clean($value, int $max): ?string
    {
        if (! is_string($value)) return null;
        $value = trim(strip_tags($value));

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
