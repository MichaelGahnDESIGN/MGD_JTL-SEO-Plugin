<?php declare(strict_types=1);

use JTL\Plugin\PluginInterface;
use Plugin\MGD_SEOoverride_Plugin\Kit\Ui\Look;

if (!defined('PFAD_ROOT') || !isset($oPlugin) || !$oPlugin instanceof PluginInterface) {
    http_response_code(403);
    echo 'Dieser Bereich ist nur innerhalb der JTL-Shop-Administration verfügbar.';
    return;
}

if (!function_exists('mgdSeoEsc')) {
    function mgdSeoEsc(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
    function mgdSeoYes(mixed $value): bool { return (string)$value === 'Y'; }
    function mgdSeoCard(string $title, string $body, string $tone = ''): string {
        return '<section class="mgd-ui-card mgd-card ' . mgdSeoEsc($tone) . '"><h3>' . mgdSeoEsc($title) . '</h3><div>' . $body . '</div></section>';
    }
    function mgdSeoHeader(string $title, string $lead = ''): void {
        // Farben nur ueber MGD Tokens > hell/dunkel kommt aus dem Kit
        $css = '.mgd-seo{max-width:1180px;padding:16px;overflow-wrap:anywhere}.mgd-seo .mgd-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:16px;margin:18px 0}'
            . '.mgd-seo .mgd-card.ok{border-left:5px solid var(--mgd-ui-success)}.mgd-seo .mgd-card.warn{border-left:5px solid var(--mgd-ui-warning)}.mgd-seo .mgd-card.info{border-left:5px solid var(--mgd-ui-info)}'
            . '.mgd-seo .mgd-scroll{overflow-x:auto}.mgd-seo .mgd-note{padding:14px 16px;border:1px solid var(--mgd-ui-info-border);border-radius:var(--mgd-ui-radius-md);background:var(--mgd-ui-info-bg);margin:14px 0}.mgd-seo .mgd-small{font-size:12px;color:var(--mgd-ui-text-muted)}';
        echo Look::inline() . '<style data-mgd-own>' . $css . '</style><div class="mgd-ui mgd-seo"><header class="mgd-ui-head"><div class="mgd-ui-head__text"><h1>' . mgdSeoEsc($title) . '</h1><p>' . mgdSeoEsc($lead) . '</p></div><div class="mgd-ui-head__actions">' . Look::modeSwitch() . '</div></header>';
    }
    function mgdSeoFooter(): void { echo '<p class="mgd-small">MGD JTL SEO &amp; PageSpeed · Michael Gahn DESIGN · GPL-3.0-or-later</p></div>'; }
}
