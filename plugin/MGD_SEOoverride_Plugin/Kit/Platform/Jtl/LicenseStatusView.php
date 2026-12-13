<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\License\{LicenseCardTexts, LicenseStatus};
use Plugin\MGD_SEOoverride_Plugin\Kit\Support\Text;

// Status-Karte (Art, Paket, Status, gültig bis, Domain, letzte Prüfung) wie in WordPress. Schlüssel nie im HTML
// Kopieren-Knopf holt den Pro-Schlüssel per POST (Skript von FreeLicenseView)
final class LicenseStatusView
{
    /** @param array{art:string,package:string,status:string,tone:string,until:string,domain:string,checked:string,hasToken:bool} $d aus LicenseStatus::of */
    public static function html(array $d, string $btnClass): string
    {
        $f = static fn (string $k, string $v): string => '<div><dt>' . Text::e($k) . '</dt><dd>' . $v . '</dd></div>';
        // wie WordPress: grosse Kacheln Status, Paket, Gültig bis, Domain, klein Art + Zuletzt geprüft
        $rows = '<dl class="mgd-ui-facts">' . $f(LicenseCardTexts::STATUS, '<span class="mgd-ui-pill' . self::tone($d['tone']) . '">' . Text::e($d['status']) . '</span>')
            . $f(LicenseCardTexts::PACKAGE, Text::e($d['package'])) . $f(LicenseCardTexts::UNTIL, Text::e($d['until'])) . $f(LicenseCardTexts::DOMAIN, Text::e($d['domain'])) . '</dl>'
            . '<dl class="mgd-ui-facts mgd-ui-facts--small">' . $f(LicenseCardTexts::ART, Text::e($d['art'])) . $f(LicenseCardTexts::LAST_CHECK, Text::e($d['checked'])) . '</dl>';
        $next = ($d['next'] ?? '') !== '' ? '<p class="mgd-fk__next"><strong>' . Text::e(LicenseCardTexts::NEXT) . ':</strong> ' . Text::e($d['next']) . '</p>' : '';
        $copy = $d['hasToken'] ? '<p class="mgd-fk__btns"><button type="button" class="' . Text::e($btnClass) . '" data-mgd-fk-prokey>' . Text::e(LicenseCardTexts::KEY_COPY) . '</button>'
            . '<span class="mgd-fk__msg" role="status" aria-live="polite" data-mgd-fk-msg></span></p>' : '';

        $note = ($d['packageNote'] ?? '') !== '' ? '<p class="mgd-fk__next">' . Text::e($d['packageNote']) . '</p>' : '';

        return $rows . $next . $note . $copy;
    }

    public static function forClient(\Plugin\MGD_SEOoverride_Plugin\Kit\License\LicenseClient $l, string $btnClass): string
    {
        return self::html(LicenseStatus::of($l), $btnClass);
    }

    // Farbe vom Schild (Tokens aus mgd-ui.css)
    private static function tone(string $t): string
    {
        return match ($t) {
            'green' => ' mgd-ui-pill--ok',
            'orange' => ' mgd-ui-pill--warn',
            'red' => ' mgd-ui-pill--danger',
            default => '',
        };
    }
}
