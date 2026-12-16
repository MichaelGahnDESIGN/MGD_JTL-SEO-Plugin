<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\Install\JsonFileStore;
use Plugin\MGD_SEOoverride_Plugin\Kit\Config\ConfigStore;

// Snapshots als Datei im Datenordner. Plugins mit eigener Tabelle erben davon und machen nur values()/save()
abstract class ConfigSnapshotStore implements ConfigStore
{
    public function __construct(private readonly string $snapFile)
    {
    }

    public function snapshots(): array
    {
        $d = (new JsonFileStore($this->snapFile))->load();

        return is_array($d['list'] ?? null) ? array_values($d['list']) : [];
    }

    public function saveSnapshots(array $snapshots): bool
    {
        try {
            (new JsonFileStore($this->snapFile))->save(['list' => $snapshots]);
            // leise kaputt (json) merkt man nur beim Zurücklesen
            return count($this->snapshots()) === count($snapshots);
        } catch (\Throwable) {
            return false;
        }
    }
}
