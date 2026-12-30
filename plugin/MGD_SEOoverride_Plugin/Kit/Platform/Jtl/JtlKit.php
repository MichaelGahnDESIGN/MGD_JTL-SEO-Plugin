<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\Install\{CurlTransport, Factory, InstallClient, JsonFileStore, Transport};
use Plugin\MGD_SEOoverride_Plugin\Kit\Account\{Account, AccountFiles};
use Plugin\MGD_SEOoverride_Plugin\Kit\Catalog\{MediaCache, Recommendations};
use Plugin\MGD_SEOoverride_Plugin\Kit\License\{BundledLicense, CurlPost, HttpPost, LegalFeed, LicenseClient};
use Plugin\MGD_SEOoverride_Plugin\Kit\Config\{ConfigService, ConfigTexts};

// Alle Kit-Teile für ein JTL-Plugin an einer Stelle. Baut Setup::forShop(), Tests bauen direkt
// Zustand im Datenordner (templates_c/<plugin>_update): install.json, state.json (Update-Client), kit-*.json
final class JtlKit
{
    public const TAB_DASHBOARD = 'Übersicht';
    public const TAB_PLUGINS = 'Weitere Plugins';
    public const TAB_CONFIG = 'Konfiguration';
    // Kopfsatz Tab Weitere Plugins (Kit 1.22), Freigabe offen
    public const PLUGINS_INTRO = 'Entdecke weitere Plugins von Michael Gahn DESIGN für deinen Shop.';
    public const PRODUCT_RE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
    public const VERSION_RE = '/^[0-9]{1,5}\.[0-9]{1,5}\.[0-9]{1,5}$/D';

    private ?InstallClient $install = null;
    private bool $installBuilt = false;
    // Tagescheck (Kit 1.25.0), nur wenn das Plugin ihn einschaltet
    private string $integritySku = '';
    /** @var array<string,string> */
    private array $integrityKeys = [];
    private string $integrityDir = '';
    // Themes + Gratis-Plugins (Kit 1.32): Plugin-Ordner + templates/, Warnweg austauschbar (Tests)
    private string $freeDir = '';
    private string $templatesDir = '';
    private ?\Closure $warn = null;

    /**
     * @param \Closure(Guard,string,array):array{html:string,deliver:?string}|null $updates baut + ruft UpdatesPage::handle()
     * @param list<array<string,mixed>> $fallback mitgelieferte Liste "Weitere Plugins"
     */
    public function __construct(
        public readonly string $product,
        public readonly string $pluginName,
        public readonly string $version,
        private readonly string $dataDir,
        private readonly Guard $guard,
        private readonly string $domain,
        private readonly string $catalogSlug = '',
        private readonly string $repo = '',
        private readonly array $fallback = [],
        private readonly bool $licenseEnabled = false,
        private readonly ?\Closure $updates = null,
        private readonly ?Transport $http = null,
        private readonly ?HttpPost $post = null,
        private readonly ?MediaCache $media = null,
        // Prüfwort Konto verbinden, '' = Datenordner (Tests)
        private readonly string $verifyDir = '',
        // Pro läuft über eigenen Reiter "Lizenzen" (Theme)
        private readonly bool $ownPro = false,
        // wie oft das Plugin in tplugin steht (2 = Update läuft), null = nicht prüfen (Tests)
        private readonly ?\Closure $pluginRows = null,
    ) {
        if (preg_match(self::PRODUCT_RE, $product) !== 1 || preg_match(self::VERSION_RE, $version) !== 1 || !is_dir($dataDir)) {
            throw new \InvalidArgumentException('Produkt, Version oder Datenordner ungültig.');
        }
    }

    public function guard(): Guard
    {
        return $this->guard;
    }

    /** null = Angaben ungültig, dann eben keine Meldung */
    public function installClient(): ?InstallClient
    {
        if (!$this->installBuilt) {
            $this->installBuilt = true;
            try {
                $store = new JsonFileStore($this->file('install.json'));
                // Befund der Datei-Prüfung bleibt im Shop: verändert = keine automatischen Updates
                \Plugin\MGD_SEOoverride_Plugin\Kit\Install\LocalCheck::provide($this->product, fn (string $v): ?array => \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck::reportAll(
                    array_map(fn (string $n): JsonFileStore => new JsonFileStore($this->file($n)), ['kit-integrity.json', 'kit-integrity-1.json', 'kit-integrity-2.json']), $v, time()),
                    fn (string $v): bool => \Plugin\MGD_SEOoverride_Plugin\Kit\License\CustomPackage::held($this->integrityDir !== '' ? $this->integrityDir : $this->freeDir, $this->integritySku !== '' ? $this->integritySku : $this->product, $v, $this->integrityKeys !== [] ? $this->integrityKeys : null));
                // gleiche Datei wie Install\Platform\Jtl::client, Transport nur für Tests austauschbar
                $this->install = $this->http !== null
                    ? new InstallClient($this->http, $store, $this->product, 'jtl5', $this->version, $this->domain)
                    : Factory::create($store, $this->product, 'jtl5', $this->version, $this->domain);
            } catch (\Throwable) {
                $this->install = null;
            }
        }

        return $this->install;
    }

    /**
     * Prüfsummen + Tagescheck einschalten. JTL hat keinen Cron > läuft im Backend beim Ping, höchstens 1x am Tag
     * @param array<string,string> $keys kid => öffentlicher Schlüssel base64, fest im Plugin
     */
    public function setIntegrity(string $sku, array $keys, string $pluginDir): void
    {
        if (preg_match(\Plugin\MGD_SEOoverride_Plugin\Kit\License\ChecksumList::SKU_RE, $sku) === 1) {
            $this->integritySku = $sku;
            $this->integrityKeys = $keys;
            $this->integrityDir = $pluginDir;
        }
    }

    /**
     * Pro-Add-ons (eigenes Plugin) fragen das freie Plugin über diese Brücke: $GLOBALS['mgd_kit_gate'][<PluginID>](<Berechtigung>): bool
     * Namensräume sind je Plugin umgeschrieben, deshalb eine neutrale Funktion statt Klasse
     */
    public function publishGate(string $pluginId): void
    {
        if (!$this->licenseEnabled || preg_match('/^[A-Za-z0-9_]{3,60}$/D', $pluginId) !== 1) {
            return;
        }
        $GLOBALS['mgd_kit_gate'][$pluginId] = fn (string $entitlement): bool => $this->license()->allows($entitlement);
    }

    // Konfiguration sichern: baut den Service erst wenn gebraucht, JTL zeichnet alle Reiter in einem Aufruf > 1x merken
    private ?\Closure $configFactory = null;
    private int $configPluginId = 0;
    /** @var array<string,?ConfigPage> je Produkt, pro Request */
    private static array $configPages = [];

    /** @param \Closure():?ConfigService $factory */
    public function setConfig(\Closure $factory, int $pluginDbId): void
    {
        $this->configFactory = $factory;
        $this->configPluginId = $pluginDbId;
    }

    /** null = Plugin hat keine Konfig-Sicherung. Ein abgeschicktes Formular wird dabei genau 1x abgearbeitet */
    public function config(): ?ConfigPage
    {
        if (!array_key_exists($this->product, self::$configPages)) {
            $page = null;
            try {
                $svc = $this->configFactory !== null ? ($this->configFactory)() : null;
                if ($svc instanceof ConfigService) {
                    $page = new ConfigPage($svc, $this->guard, $this->version, saved: static fn () => self::flushCache());
                    $page->handle((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'), $_POST, $_FILES);
                }
            } catch (\Throwable) {
                $page = null;
            }
            self::$configPages[$this->product] = $page;
        }

        return self::$configPages[$this->product];
    }

    /** Tab "Konfiguration" */
    public function configPage(int $menuId = 0): string
    {
        try {
            $page = $this->config();
            $body = $page !== null ? $page->render($this->pluginName, $this->configPluginId, $menuId) : '<p>' . ConfigTexts::NONE . '</p>';

            return Dashboard::frame(self::TAB_CONFIG, ConfigTexts::INTRO, $body);
        } catch (\Throwable) {
            return Dashboard::frame(self::TAB_CONFIG, '', '<p>Die Seite konnte gerade nicht geladen werden.</p>');
        }
    }

    // Tests
    public static function forgetConfig(): void
    {
        self::$configPages = [];
    }

    private static function flushCache(): void
    {
        if (class_exists('\JTL\Shop') && defined('CACHING_GROUP_PLUGIN') && defined('CACHING_GROUP_TEMPLATE')) {
            \JTL\Shop::Container()->getCache()->flushTags([constant('CACHING_GROUP_PLUGIN'), constant('CACHING_GROUP_TEMPLATE')]);
        }
    }

    /**
     * Manipulationsschutz ohne Lizenz, macht Setup::forShop() von selbst. $warn fn(array{subject:string,body:string}): void nur für Tests
     */
    public function setFreeIntegrity(string $pluginDir, string $templatesDir = '', ?\Closure $warn = null): void
    {
        $this->freeDir = $pluginDir;
        $this->templatesDir = $templatesDir;
        $this->warn = $warn;
    }

    // lädt + prüft das Original-ZIP, setzt Setup::forShop() (Kit 1.35)
    private ?\Closure $originalZip = null;

    /** @param \Closure(\Plugin\MGD_SEOoverride_Plugin\Kit\Update\UpdateInfo):string $download */
    public function setOriginalZip(\Closure $download): void
    {
        $this->originalZip = $download;
    }

    public function reset(): ?OriginalReset
    {
        if ($this->freeDir === '' || $this->originalZip === null) {
            return null;
        }

        return new OriginalReset($this->product, $this->pluginName, $this->version, $this->freeDir, $this->templatesDir, $this->file('backup'),
            fn (): ?string => $this->installClient()?->fetchOriginal(), $this->originalZip, $this->afterReset(...));
    }

    private function afterReset(): void
    {
        try {
            foreach (['kit-integrity.json', 'kit-integrity-1.json', 'kit-integrity-2.json'] as $n) {
                \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck::forget(new JsonFileStore($this->file($n)));
            }
            self::flushCache();
        } catch (\Throwable) {
        }
    }

    private function freeCheck(): void
    {
        $f = \Plugin\MGD_SEOoverride_Plugin\Kit\License\FreeIntegrity::class;
        if ($this->freeDir === '' || !$f::applies($this->product)) {
            return;
        }
        $targets = $f::targets($this->freeDir, $this->version, 'template-package', $this->templatesDir, 'template.xml');
        $store = fn (int $i): JsonFileStore => new JsonFileStore($this->file($i === 0 ? 'kit-integrity.json' : 'kit-integrity-' . $i . '.json'));
        $http = $this->http ?? new CurlTransport('MGDKit/1.0 (jtl5)');
        if ((new \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck(null, $store(0), $http, $f::KEYS))->due()) {
            // Liste nur mit eingeschalteten automatischen Updates laden
            $r = $f::run($targets, $this->product, $this->version, $store, $this->installClient()?->isEnabled() === true ? $http : null);
            if ($r['notify']) {
                $m = $f::message($this->pluginName, $this->domain, $this->version, $r['changed']);
                $this->warn !== null ? ($this->warn)($m) : AdminWarn::mail($m['subject'], $m['body']);
            }
        }
        foreach (array_keys($targets) as $i) {
            $s = $store($i)->load();
            if (($s['integrity'] ?? '') === \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck::CHANGED && ($s['version'] ?? '') === $this->version) {
                AdminWarn::notice($this->product, $this->pluginName);
                break;
            }
        }
    }

    // fälliger Tagescheck, wirft nie
    private function dailyCheck(): void
    {
        try {
            if ($this->integritySku === '' && !$this->licenseEnabled) {
                $this->freeCheck();

                return;
            }
            if ($this->integritySku === '' || !$this->licenseEnabled) {
                return;
            }
            $store = new JsonFileStore($this->file('kit-integrity.json'));
            $check = new \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck($this->license(), $store,
                $this->http ?? new CurlTransport('MGDKit/1.0 (jtl5)'), $this->integrityKeys);
            if ($check->due()) {
                $r = $check->run($this->integritySku, $this->version, $this->integrityDir);
                // Befund > einmal Mail, wie bei den Gratis-Plugins
                if ($r['notify']) {
                    $m = \Plugin\MGD_SEOoverride_Plugin\Kit\License\FreeIntegrity::message($this->pluginName, $this->domain, $this->version, $r['changed']);
                    $this->warn !== null ? ($this->warn)($m) : AdminWarn::mail($m['subject'], $m['body']);
                }
            }
            if (\Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck::changedIn($store)) {
                AdminWarn::notice($this->product, $this->pluginName);
            }
        } catch (\Throwable) {
        }
    }

    /** Bootstrap: installed/enabled/updated > true, Backend > false (max 1x am Tag). Nie im Frontend */
    public function ping(bool $force = false): void
    {
        try {
            $this->installClient()?->ping($force);
        } catch (\Throwable) {
        }
        $this->dailyCheck();
    }

    /**
     * Bootstrap::uninstalled($deleteData): Eintrag auf der Plattform löschen, Datenordner nur bei $deleteData leeren
     * Fehlgeschlagenes Update: JTL ruft das auch auf > dann gar nix anfassen
     * Wirft nie. true = Install-Client war da
     */
    public function uninstall(bool $deleteData = true): bool
    {
        if ($this->updateRunning()) {
            return false;
        }
        $done = false;
        try {
            $c = $this->installClient();
            if ($c !== null) {
                // Daten bleiben > Schalter wie vorher, nur ohne alte Anmeldung
                $deleteData ? $c->setEnabled(false) : $c->signOff();
                $done = true;
            }
        } catch (\Throwable) {
        }
        if ($deleteData) {
            // Katalog-Bilder in mediafiles gleich mit weg
            $this->media?->wipe();
            try {
                self::wipe($this->dataDir);
            } catch (\Throwable) {
            }
        }

        return $done;
    }

    // normal deinstallieren = genau 1 Eintrag, alles andere (auch DB Fehler) > lieber behalten
    private function updateRunning(): bool
    {
        if ($this->pluginRows === null) {
            return false;
        }
        try {
            return ($this->pluginRows)() !== 1;
        } catch (\Throwable) {
            return true;
        }
    }

    public function media(): ?MediaCache
    {
        return $this->media;
    }

    public function recommendations(): ?Recommendations
    {
        try {
            $http = $this->http ?? new CurlTransport('MGDKit/1.0 (jtl5)');
            $slug = $this->catalogSlug !== '' ? $this->catalogSlug : $this->product;

            return new Recommendations($http, new JsonFileStore($this->file('kit-recommendations.json')), 'jtl5', $slug, $this->fallback, null, $this->repo);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Standard aus: kein Netz, kein UI, isPro() = false */
    public function license(): LicenseClient
    {
        $on = $this->licenseEnabled;

        $client = new LicenseClient($on ? ($this->post ?? new CurlPost('MGDKit/1.0 (jtl5)')) : null, new JsonFileStore($this->file('kit-license.json')), $on ? $this->domain : '', $on);
        if ($on && $this->integritySku !== '') {
            // Dateien verändert > nur Pro aus
            $state = new JsonFileStore($this->file('kit-integrity.json'));
            $client->withIntegrity(static fn (): bool => \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck::changedIn($state));
            $client->withWatermark(\Plugin\MGD_SEOoverride_Plugin\Kit\License\Watermark::read($this->integrityDir)['hint'] ?? '');
        }

        return $client;
    }

    // Konto verbinden (Kit 1.20), Ausweis aus install.json
    public function account(): Account
    {
        $st = (new JsonFileStore($this->file('install.json')))->load();
        $cred = Account::credentials($st, $this->product);

        return (new AccountFiles($this->dataDir, $this->verifyDir !== '' ? $this->verifyDir : $this->dataDir))->account($cred, $this->post, waiting: Account::reports($st));
    }

    public function noticeReader(): NoticeReader
    {
        return new NoticeReader($this->installClient(), new JsonFileStore($this->file('kit-notice.json')), $this->product);
    }

    private function legalFeed(): ?LegalFeed
    {
        try {
            return new LegalFeed($this->http ?? new CurlTransport('MGDKit/1.0 (jtl5)'), new JsonFileStore($this->file('kit-lizenztexte.json')));
        } catch (\Throwable) {
            return null;
        }
    }

    public function dashboard(): Dashboard
    {
        $u = $this->updates;
        $g = $this->guard;
        $updates = $u === null ? null : static fn (string $m, array $p): array => $u($g, $m, $p);

        return new Dashboard($this->pluginName, $this->version, $this->product, $this->guard, $updates, $this->noticeReader(),
            $this->recommendations(), $this->license(), $this->installClient(), $this->media, ColorPicker::file($this->dataDir), $this->account(),
            new JsonFileStore($this->file('install.json')), $this->domain, $this->ownPro, $this->reset(), $this->legalFeed(), $this->freeDir !== '' ? $this->freeDir : BundledLicense::dirFrom(__DIR__, 'info.xml'));
    }

    /**
     * Tab "Übersicht"
     * @param array<string,mixed> $post
     * @return array{html:string,deliver:?string,final?:bool}
     */
    public function page(string $method, array $post, string $today): array
    {
        try {
            return $this->dashboard()->handle($method, $post, $today);
        } catch (\Throwable) {
            return ['html' => Dashboard::frame($this->pluginName, '', '<p>Die Seite konnte gerade nicht geladen werden.</p>'), 'deliver' => null];
        }
    }

    /** Tab "Weitere Plugins" */
    public function recommendationsPage(): string
    {
        if (!$this->guard->canManage()) {
            return '<p class="alert alert-danger">Dafür fehlt die Berechtigung.</p>';
        }

        return Dashboard::frame(self::TAB_PLUGINS, self::PLUGINS_INTRO, RecommendationsView::render($this->recommendations(), $this->guard, $this->media));
    }

    // Datenordner leeren + weg. Symlinks nur entfernen, nie folgen
    private static function wipe(string $dir): void
    {
        if (!is_dir($dir) || is_link($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $path = $f->getPathname();
            is_dir($path) && !is_link($path) ? @rmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    private function file(string $name): string
    {
        return rtrim($this->dataDir, '/') . '/' . $name;
    }
}
