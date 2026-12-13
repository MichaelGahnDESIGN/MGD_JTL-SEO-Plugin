<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\Install\{InstallClient, Settings, Store};
use Plugin\MGD_SEOoverride_Plugin\Kit\Account\{Account, AccountTexts};
use Plugin\MGD_SEOoverride_Plugin\Kit\Catalog\{MediaCache, Recommendations};
use Plugin\MGD_SEOoverride_Plugin\Kit\License\LicenseCardTexts;
use Plugin\MGD_SEOoverride_Plugin\Kit\License\{FreeLicense, FreeLicenseTexts, FreeLicenseView, LicenseClient};
use Plugin\MGD_SEOoverride_Plugin\Kit\Support\Text;
use Plugin\MGD_SEOoverride_Plugin\Kit\Ui\Look;
use Plugin\MGD_SEOoverride_Plugin\Kit\Ui\PageFrame;

// Tab "Übersicht": Info, Updates (vorhandene UpdatesPage), Weitere Plugins, Installation melden, Lizenz nur wenn an
// CSS lokal aus assets/kit-jtl.css, hell wie das JTL-Backend
final class Dashboard
{
    public const CSS = __DIR__ . '/assets/kit-jtl.css';
    public const FAIL = 'Das hat nicht geklappt. Bitte lade die Seite neu und versuche es noch einmal.';
    public const CLASSES = 'mgd-kit-jtl';
    public const INTRO = 'Updates, Konto und Einstellungen. Version %s';
    public const CHECK_NOW = 'Jetzt prüfen';

    /**
     * @param \Closure(string,array):array{html:string,deliver:?string}|null $updates UpdatesPage::handle()
     */
    public function __construct(
        private readonly string $pluginName,
        private readonly string $version,
        private readonly string $product,
        private readonly Guard $guard,
        private readonly ?\Closure $updates = null,
        private readonly ?NoticeReader $notice = null,
        private readonly ?Recommendations $recommendations = null,
        private readonly ?LicenseClient $license = null,
        private readonly ?InstallClient $install = null,
        private readonly ?MediaCache $media = null,
        // Farbwähler: gemeinsame Datei für Meine Farben, '' = kein Farbwähler
        private readonly string $colorFile = '',
        // Konto verbinden (Kit 1.20), null = keine Karte
        private readonly ?Account $account = null,
        // Free-Lizenz (Kit 1.22): Zustand vom Install-Client + Domain, ohne Store keine Zeile
        private readonly ?Store $installStore = null,
        private readonly string $domain = '',
        // eigener Reiter "Lizenzen" im Plugin (Theme)
        private readonly bool $ownPro = false,
    ) {
    }

    // Feld für "Schlüssel anzeigen/kopieren" (POST per fetch), Wert: free:<produkt> oder pro
    public const KEY_FIELD = 'mgd_kit_key';

    public const ACCOUNT_FIELD = 'mgd_kit_account';
    // nach erfolgreichem Verbinden: Link mit Einmal-Code, nur in dieser Antwort
    private string $accountUrl = '';

    /**
     * @param array<string,mixed> $post
     * @return array{html:string,deliver:?string} deliver = geprüfte ZIP zum Ausliefern (kommt von UpdatesPage)
     */
    public function handle(string $method, array $post, string $today): array
    {
        if (!$this->guard->canManage()) {
            return ['html' => '<p class="alert alert-danger">Dafür fehlt die Berechtigung.</p>', 'deliver' => null];
        }
        // Schlüssel auf ausdrückliche Anfrage (Anzeigen/Kopieren), Antwort nur mit gültigem CSRF-Token
        if (isset($post[self::KEY_FIELD])) {
            return ['html' => $this->keyReply($method, $post), 'deliver' => null];
        }
        // Farbwähler speichert per fetch, Antwort ist egal
        if ($this->colorFile !== '' && ColorPicker::handle($method, $post, $this->guard, $this->colorFile)) {
            return ['html' => '', 'deliver' => null];
        }
        $msg = $this->installAction($method, $post) ?? $this->accountAction($method, $post) ?? $this->licenseAction($method, $post) ?? '';
        $upd = $this->updatesHtml($method, $post);
        if ($upd['deliver'] !== null) {
            return ['html' => '', 'deliver' => $upd['deliver']];
        }
        $html = $this->html($today, $upd['html'], $msg);
        // ping erst NACH der Update-Prüfung: die meldet schon (setzt last_ping) > sonst 2 Anfragen (Befund Codex-Review Suche)
        $this->ping();

        return ['html' => $html, 'deliver' => null];
    }

    public function html(string $today, string $updatesHtml = '', string $message = ''): string
    {
        if (!$this->guard->canManage()) {
            return '';
        }
        // gemeinsamer Seitenrahmen (Kit 1.22): Logo-Kachel, Titel, Satz, Umschalter, Jetzt prüfen. Konto-Karte ganz oben
        $out = self::style() . PageFrame::open(self::CLASSES, $this->pluginName, sprintf(self::INTRO, $this->version), $this->checkButton());
        if ($message !== '') {
            $out .= '<div class="alert alert-info mgd-kit-message" role="status"><p>' . Text::e($message) . '</p></div>';
        }
        if ($this->account !== null) {
            $out .= $this->accountHtml();
        }
        // Free-Lizenz direkt nach Konto wie bei WP, nicht unterm langen Katalog
        $out .= $this->licenseHtml();
        $out .= self::section('info', 'Info', '<p>Plugin: ' . Text::e($this->pluginName) . '</p><p>Version: ' . Text::e($this->version) . '</p>');
        $notice = $this->notice !== null ? NoticeView::render($this->notice, $this->guard, $this->version, $today, $this->pluginName) : '';
        $out .= self::section('updates', 'Updates', $notice . ($updatesHtml !== '' ? $updatesHtml : '<p>Die Update-Prüfung ist für dieses Plugin nicht eingerichtet.</p>'));
        $rec = RecommendationsView::render($this->recommendations, $this->guard, $this->media);
        if ($rec !== '') {
            $out .= self::section('plugins', 'Weitere Plugins', $rec);
        }
        if ($this->install !== null) {
            $out .= self::section('install', 'Installation melden', Settings::render($this->install, $this->guard->tokenInput()));
        }
        // Farbwähler gilt für die ganze Plugin-Seite (auch Tab Einstellungen)
        $color = $this->colorFile !== '' ? ColorPicker::html($this->colorFile) : '';

        return $out . PageFrame::close() . $color;
    }

    // Kit-Seite im JTL-Rahmen (Weitere Plugins, Fehler), gleicher Kopf wie die Übersicht
    public static function frame(string $title, string $intro, string $body, string $actions = ''): string
    {
        return self::style() . PageFrame::render(self::CLASSES, $title, $intro, $body, $actions);
    }

    // Jetzt prüfen = Update-Prüfung vom Update-Bereich (check_now), nur wenn der da ist
    private function checkButton(): string
    {
        if ($this->updates === null) {
            return '';
        }

        return '<form method="post" class="mgd-kit-inline">' . $this->guard->tokenInput() . '<input type="hidden" name="mgd_update_action" value="check_now">'
            . '<button type="submit" class="btn mgd-ui-btn mgd-ui-btn--light">' . Text::e(self::CHECK_NOW) . '</button></form>';
    }

    // Lizenzkarte immer (Kit 1.22): Free-Lizenz, darunter Pro (Status + Schlüsselfeld) oder ein Satz
    private function licenseHtml(): string
    {
        $btn = 'btn mgd-ui-btn';
        $pro = $this->license !== null && $this->license->enabled();
        $req = ['url' => '', 'fields' => [], 'param' => self::KEY_FIELD, 'reply' => 'html', 'btn' => $btn, 'tokenName' => Guard::TOKEN_FIELD];
        $satz = $this->ownPro ? sprintf(FreeLicenseTexts::OWN_PRO, $this->pluginName) : FreeLicenseTexts::NO_PRO;
        // Reihenfolge Kit 1.24: Dein Stand + Schlüsselfeld zuerst, Free-Lizenz eingeklappt danach
        $out = '';
        if ($pro) {
            $out .= self::section('license', LicenseCardTexts::CARD, LicenseStatusView::forClient($this->license, $btn) . LicenseView::html($this->license, $this->product, $this->guard));
        }
        $out .= FreeLicenseView::html($this->freeRows(), $this->domain, $req, $pro ? '' : $satz);

        return $out . FreeLicenseView::script($req);
    }

    /** @return list<array{product:string,name:string,domain:string,installId:string,lastPing:int,state:string,mask:string}> */
    private function freeRows(): array
    {
        if ($this->installStore === null) {
            return [];
        }
        try {
            return [FreeLicense::describe($this->installStore->load(), $this->product, $this->pluginName, $this->domain)];
        } catch (\Throwable) {
            return [];
        }
    }

    // Antwort auf POST mgd_kit_key: nur das versteckte Feld mit dem Schlüssel (JS liest es), sonst nix. Nie loggen
    private function keyReply(string $method, array $post): string
    {
        $ref = $post[self::KEY_FIELD] ?? null;
        if (!is_string($ref) || !$this->guard->postValid($method, $post)) {
            return '';
        }
        $key = '';
        if ($ref === FreeLicenseView::REF_PRO && $this->license !== null) {
            $key = $this->license->tokenForCopy();
        } elseif ($ref === 'free:' . $this->product && $this->installStore !== null) {
            $key = FreeLicense::key($this->installStore->load());
        }
        // nur gültige Zeichen raus (steht in einem Attribut)
        if (preg_match('/^[A-Za-z0-9_.-]{20,5000}$/D', $key) !== 1) {
            return '';
        }

        return '<span hidden data-mgd-fk-reply="' . $key . '"></span>';
    }

    // Schalter "Installation melden", CSRF + Recht vorher (Settings::handle prüft das nicht selbst)
    private function installAction(string $method, array $post): ?string
    {
        if ($this->install === null || ($post[Settings::actionName($this->install)] ?? '') !== '1') {
            return null;
        }
        if (!$this->guard->postValid($method, $post)) {
            return self::FAIL;
        }

        return Settings::handle($this->install, $post) ? 'Einstellung gespeichert.' : null;
    }

    // Konto: verbinden / trennen, CSRF + Recht
    private function accountAction(string $method, array $post): ?string
    {
        $do = $post[self::ACCOUNT_FIELD] ?? null;
        if ($this->account === null || !in_array($do, ['connect', 'disconnect'], true)) {
            return null;
        }
        if (!$this->guard->postValid($method, $post)) {
            return self::FAIL;
        }
        if ($do === 'disconnect') {
            return $this->account->disconnect() ? AccountTexts::DISCONNECTED : AccountTexts::FAIL;
        }
        $r = $this->account->connect();
        if (!isset($r['url'])) {
            return (string) $r['error'];
        }
        $this->accountUrl = $r['url'];

        return AccountTexts::STEP2;
    }

    private function accountHtml(): string
    {
        $st = $this->account?->status() ?? ['state' => 'none', 'name' => null];
        $state = in_array($st['state'], ['connected', 'open', 'off', 'wait'], true) ? $st['state'] : 'none';
        $form = fn (string $do, string $label, bool $primary): string => '<form method="post" class="mgd-kit-inline">' . $this->guard->tokenInput()
            . '<input type="hidden" name="' . self::ACCOUNT_FIELD . '" value="' . $do . '"><button type="submit" class="btn mgd-ui-btn' . ($primary ? ' mgd-ui-btn--primary' : '') . '">' . Text::e($label) . '</button></form>';
        $link = static fn (string $url, string $label, bool $primary): string => '<a class="btn mgd-ui-btn' . ($primary ? ' mgd-ui-btn--primary' : '') . '" href="' . Text::e($url) . '" target="_blank" rel="noopener noreferrer">' . Text::e($label) . '</a>';
        [$pill, $tone, $body] = match ($state) {
            'connected' => [AccountTexts::PILL_CONNECTED, 'ok', '<p class="mgd-ui-acc__lead">' . Text::e(AccountTexts::CONNECTED) . ' <strong>' . Text::e((string) ($st['name'] ?? '')) . '</strong></p>'
                . '<p class="mgd-ui-acc__sub">' . Text::e(AccountTexts::LEAD_CONNECTED) . '</p>'
                . '<div class="mgd-ui-actions">' . $link(Account::BASE . '/app/updates', AccountTexts::OPEN, true) . $form('disconnect', AccountTexts::DISCONNECT, false) . '</div>'],
            'open' => [AccountTexts::PILL_OPEN, 'accent', $this->accountUrl !== ''
                // Schritt 2: Hinweis oben, großer Knopf
                ? '<div class="mgd-ui-step" role="status"><p class="mgd-ui-step__title">' . Text::e(AccountTexts::STEP2) . '</p><p class="mgd-ui-step__hint">' . Text::e(AccountTexts::STEP2_HINT) . '</p>'
                    . '<div class="mgd-ui-actions">' . $link($this->accountUrl, AccountTexts::CONFIRM, true) . '</div></div>'
                : '<p class="mgd-ui-acc__lead">' . Text::e(AccountTexts::OPEN_TEXT) . '</p><div class="mgd-ui-actions">'
                    . $form('connect', AccountTexts::CONNECT, true) . $link(Account::BASE . '/registrieren', AccountTexts::REGISTER, false) . '</div>'
                    . '<p class="mgd-ui-hint">' . Text::e(AccountTexts::HINT) . '</p>'],
            'off' => [AccountTexts::PILL_OFF, 'warn', '<p class="mgd-ui-acc__lead">' . Text::e(AccountTexts::OFFLINE) . '</p>'],
            'wait' => [AccountTexts::PILL_WAIT, '', '<p class="mgd-ui-acc__lead">' . Text::e(AccountTexts::NEED_KEY) . '</p>'],
            default => [AccountTexts::PILL_NONE, '', '<p class="mgd-ui-acc__lead">' . Text::e(AccountTexts::NEED_REPORT) . '</p>'],
        };

        return '<section class="mgd-kit-section mgd-ui-card mgd-ui-acc mgd-ui-acc--' . $state . '" aria-labelledby="mgd-kit-h-account">'
            . '<div class="mgd-ui-acc__icon" aria-hidden="true">' . Look::linkIcon() . '</div><div class="mgd-ui-acc__body"><div class="mgd-ui-acc__top">'
            . '<h2 id="mgd-kit-h-account">' . Text::e(AccountTexts::TITLE) . '</h2><span class="mgd-ui-pill' . ($tone !== '' ? ' mgd-ui-pill--' . $tone : '') . '">' . Text::e($pill) . '</span></div>'
            . $body . '</div></section>';
    }

    private function licenseAction(string $method, array $post): ?string
    {
        return $this->license !== null ? LicenseView::handle($this->license, $this->product, $method, $post, $this->guard) : null;
    }

    // Aktiv-Meldung max 1x am Tag, macht der Install-Client slebst
    private function ping(): void
    {
        try {
            $this->install?->ping();
        } catch (\Throwable) {
        }
    }

    /** @return array{html:string,deliver:?string} */
    private function updatesHtml(string $method, array $post): array
    {
        if ($this->updates === null) {
            return ['html' => '', 'deliver' => null];
        }
        try {
            $r = ($this->updates)($method, $post);

            return ['html' => (string) ($r['html'] ?? ''), 'deliver' => is_string($r['deliver'] ?? null) ? $r['deliver'] : null];
        } catch (\Throwable) {
            // keine Details nach aussen
            return ['html' => '<p class="alert alert-danger">Der Update-Bereich hat einen Fehler gemeldet. Der Shop läuft normal weiter.</p>', 'deliver' => null];
        }
    }

    private static function section(string $id, string $title, string $body): string
    {
        $hid = 'mgd-kit-h-' . $id;

        return '<section class="mgd-kit-section" aria-labelledby="' . $hid . '"><h2 id="' . $hid . '">' . Text::e($title) . '</h2>' . $body . '</section>';
    }

    // nur JTL-Anpassungen (Bootstrap-Knöpfe im Backend), Rest aus den MGD-Tokens
    private const JTL_CSS = '.mgd-kit-jtl.mgd-ui{padding:var(--mgd-ui-space-4)}.mgd-ui .mgd-kit-section:has(.mgd-kit-catalog){background:transparent!important;border:0!important;box-shadow:none!important;padding-left:0;padding-right:0}.mgd-ui .mgd-kit-section{background:var(--mgd-ui-bg);border-color:var(--mgd-ui-border);color:var(--mgd-ui-text)}'
        . '.mgd-ui .btn.mgd-ui-btn{line-height:1.2}.mgd-ui .mgd-ui-head h1{border:0}';

    public static function style(): string
    {
        $css = is_file(self::CSS) ? (string) file_get_contents(self::CSS) : '';

        // altes Kit-CSS zuerst, dann MGD-Tokens + Bausteine + Umschalter (Reihenfolge entscheidet), kein </style> durchlassen
        return ($css === '' ? '' : '<style>' . str_replace('</', '', $css) . '</style>') . Look::inline(self::JTL_CSS);
    }
}
