<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Update;

use Plugin\MGD_SEOoverride_Plugin\Kit\Update\Admin\{InstallReporting, UpdatesPage};
use Plugin\MGD_SEOoverride_Plugin\Kit\Update\Crypto\KeyRing;
use Plugin\MGD_SEOoverride_Plugin\Kit\Update\Http\CurlHttpClient;
use Plugin\MGD_SEOoverride_Plugin\Kit\Update\License\{LicenseProvider, NullLicenseProvider};
use Plugin\MGD_SEOoverride_Plugin\Kit\Update\Store\JsonFileStateStore;

// Baut Client und Admin-Seite aus den Plugin-Angaben. rootKeysFile = gepinnte root-keys.json im Plugin
final class Factory
{
    public static function page(
        string $rootKeysFile,
        string $dataDir,
        string $product,
        string $edition,
        string $pluginName,
        string $installedVersion,
        string $domain,
        string $shopVersion,
        callable $csrfValid,
        callable $canManage,
        string $csrfField,
        ?LicenseProvider $license = null,
        array $requiredFiles = ['info.xml'],
        ?string $simpleUrl = null,
        ?InstallReporting $install = null,
        ?\Closure $downloadKey = null,
        ?\Closure $markVerify = null,
        ?\Closure $filter = null,
    ): UpdatesPage {
        $raw = is_file($rootKeysFile) ? file_get_contents($rootKeysFile) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        $store = new JsonFileStateStore(rtrim($dataDir, '/') . '/state.json');
        $client = self::client(is_array($data) ? $data : [], $dataDir, $product, $edition, $installedVersion, $domain, $shopVersion, $license, $requiredFiles, $simpleUrl, $downloadKey, $markVerify, $filter);

        return new UpdatesPage($client, $store, $csrfValid, $canManage, $csrfField, $pluginName, $installedVersion, null, $install);
    }

    /** nur der Client ohne Admin-Seite (Zurücksetzen im Kit) @param array<string,mixed> $rootKeys */
    public static function client(array $rootKeys, string $dataDir, string $product, string $edition, string $installedVersion, string $domain, string $shopVersion,
        ?LicenseProvider $license = null, array $requiredFiles = ['info.xml'], ?string $simpleUrl = null, ?\Closure $downloadKey = null, ?\Closure $markVerify = null, ?\Closure $filter = null): UpdateClient
    {
        $cfg = new ClientConfig($product, $edition, $installedVersion, $domain, KeyRing::fromRootFile($rootKeys), $dataDir, $shopVersion, $requiredFiles, ClientConfig::DEFAULT_BASE_URL, $simpleUrl);

        return new UpdateClient($cfg, new CurlHttpClient($cfg->allowedHosts(), $cfg->userAgent()), $license ?? new NullLicenseProvider(),
            new JsonFileStateStore(rtrim($dataDir, '/') . '/state.json'), null, $downloadKey, $markVerify, $filter);
    }
}
