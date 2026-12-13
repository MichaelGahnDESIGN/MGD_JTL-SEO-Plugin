<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\Install\{CurlTransport, Factory, InstallClient, JsonFileStore, Transport};
use Plugin\MGD_SEOoverride_Plugin\Kit\Account\{Account, AccountFiles};
use Plugin\MGD_SEOoverride_Plugin\Kit\Catalog\{MediaCache, Recommendations};
use Plugin\MGD_SEOoverride_Plugin\Kit\License\{CurlPost, HttpPost, LicenseClient};

// Alle Kit-Teile für ein JTL-Plugin an einer Stelle. Baut Setup::forShop(), Tests bauen direkt
// Zustand im Datenordner (templates_c/<plugin>_update): install.json, state.json (Update-Client), kit-*.json
final class JtlKit
{
    public const TAB_DASHBOARD = 'Übersicht';
    public const TAB_PLUGINS = 'Weitere Plugins';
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

    // fälliger Tagescheck, wirft nie
    private function dailyCheck(): void
    {
        try {
            if ($this->integritySku === '' || !$this->licenseEnabled) {
                return;
            }
            $check = new \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck($this->license(), new JsonFileStore($this->file('kit-integrity.json')),
                $this->http ?? new CurlTransport('MGDKit/1.0 (jtl5)'), $this->integrityKeys);
            if ($check->due()) {
                $check->run($this->integritySku, $this->version, $this->integrityDir);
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
     * Bootstrap::uninstalled($deleteData): Eintrag auf der Plattform löschen (immer), Datenordner nur bei $deleteData leeren
     * Wirft nie. true = Install-Client war da
     */
    public function uninstall(bool $deleteData = true): bool
    {
        $done = false;
        try {
            $c = $this->installClient();
            if ($c !== null) {
                $was = $c->isEnabled();
                $c->setEnabled(false);
                // Daten bleiben > Schalter wie vorher, nur ohne alte Anmeldung
                if (!$deleteData && $was) {
                    $c->setEnabled(true);
                }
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
        return new NoticeReader($this->installClient(), new JsonFileStore($this->file('kit-notice.json')), $this->product, new JsonFileStore($this->file('state.json')));
    }

    public function dashboard(): Dashboard
    {
        $u = $this->updates;
        $g = $this->guard;
        $updates = $u === null ? null : static fn (string $m, array $p): array => $u($g, $m, $p);

        return new Dashboard($this->pluginName, $this->version, $this->product, $this->guard, $updates, $this->noticeReader(),
            $this->recommendations(), $this->license(), $this->installClient(), $this->media, ColorPicker::file($this->dataDir), $this->account(),
            new JsonFileStore($this->file('install.json')), $this->domain, $this->ownPro);
    }

    /**
     * Tab "Übersicht"
     * @param array<string,mixed> $post
     * @return array{html:string,deliver:?string}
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
