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
        $row = static fn (string $k, string $v): string => '<tr><th scope="row">' . Text::e($k) . '</th><td>' . $v . '</td></tr>';
        $rows = $row(LicenseCardTexts::ART, Text::e($d['art']))
            . $row(LicenseCardTexts::PACKAGE, Text::e($d['package']))
            . $row(LicenseCardTexts::STATUS, '<span class="mgd-ui-pill' . self::tone($d['tone']) . '">' . Text::e($d['status']) . '</span>')
            . $row(LicenseCardTexts::UNTIL, Text::e($d['until']))
            . $row(LicenseCardTexts::DOMAIN, Text::e($d['domain']))
            . $row(LicenseCardTexts::LAST_CHECK, Text::e($d['checked']));
        $copy = $d['hasToken'] ? '<p class="mgd-fk__btns"><button type="button" class="' . Text::e($btnClass) . '" data-mgd-fk-prokey>' . Text::e(LicenseCardTexts::KEY_COPY) . '</button>'
            . '<span class="mgd-fk__msg" role="status" aria-live="polite" data-mgd-fk-msg></span></p>' : '';

        return '<table class="mgd-ui-table mgd-fk__table"><tbody>' . $rows . '</tbody></table>' . $copy;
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
