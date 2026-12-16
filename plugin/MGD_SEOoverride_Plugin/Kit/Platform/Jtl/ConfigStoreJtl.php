<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\Config\OptionCatalog;

// Speicher = normale JTL Plugin-Einstellungen (tplugineinstellungen), Option-ID = ValueName aus info.xml
// (b1_text passt auch auf b1Text). Alles ist dort Text > hier in Katalog-Typen umwandeln
final class ConfigStoreJtl extends ConfigSnapshotStore
{
    private const TRUE = ['1', 'Y', 'on', 'true'];
    private const FALSE = ['0', 'N', 'off', 'false', ''];

    /** @param object $db JTL\DB\DbInterface */
    public function __construct(private readonly object $db, private readonly int $pluginDbId, private readonly OptionCatalog $catalog, string $snapFile)
    {
        parent::__construct($snapFile);
    }

    public function values(): array
    {
        $rows = $this->rows();
        $out = [];
        foreach ($this->catalog->exportable() as $id) {
            $name = self::nameIn($rows, $id);
            if ($name === null) {
                continue;
            }
            $v = $this->decode($this->catalog->option($id)['type'], $rows[$name]);
            if ($v !== null) {
                $out[$id] = $v;
            }
        }

        return $out;
    }

    public function save(array $values): bool
    {
        try {
            $rows = $this->rows();
            $current = $this->values();
            foreach ($this->catalog->exportable() as $id) {
                $def = $this->catalog->option($id);
                if (array_key_exists($id, $values)) {
                    if (array_key_exists($id, $current) && $current[$id] === $values[$id]) {
                        continue;
                    }
                    $v = $values[$id];
                } elseif (array_key_exists($id, $current)) {
                    // Zeile bleibt (JTL Einstellungsseite braucht sie) > Standard rein
                    $v = $def['default'];
                } else {
                    continue;
                }
                $name = self::nameIn($rows, $id);
                $sql = $name !== null
                    ? 'UPDATE tplugineinstellungen SET cWert = :v WHERE kPlugin = :p AND cName = :n'
                    : 'INSERT INTO tplugineinstellungen (kPlugin, cName, cWert) VALUES (:p, :n, :v)';
                $this->db->queryPrepared($sql, ['v' => self::encode($def['type'], $v, $name !== null ? $rows[$name] : ''), 'p' => $this->pluginDbId, 'n' => $name ?? $id]);
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<string,string> cName => cWert */
    private function rows(): array
    {
        $out = [];
        foreach ($this->db->getObjects('SELECT cName, cWert FROM tplugineinstellungen WHERE kPlugin = :p', ['p' => $this->pluginDbId]) as $r) {
            $out[(string) $r->cName] = (string) $r->cWert;
        }

        return $out;
    }

    private static function nameIn(array $rows, string $id): ?string
    {
        foreach ([$id, lcfirst(str_replace('_', '', ucwords($id, '_')))] as $n) {
            if (array_key_exists($n, $rows)) {
                return $n;
            }
        }

        return null;
    }

    private function decode(string $type, string $raw): mixed
    {
        return match (true) {
            $type === 'bool' => in_array($raw, self::TRUE, true) ? true : (in_array($raw, self::FALSE, true) ? false : null),
            $type === 'int' => preg_match('/^-?\d{1,9}$/D', $raw) === 1 ? (int) $raw : null,
            $type === 'float' => is_numeric($raw) ? (float) $raw : null,
            $type === 'set' => $raw === '' ? [] : (is_array($d = json_decode($raw, true)) ? array_values($d) : null),
            $type === 'color' && $raw === '' => null,
            default => $raw,
        };
    }

    // bool im gleichen Stil wie vorher (Y/N, on/off, 1/0)
    private static function encode(string $type, mixed $v, string $old): string
    {
        if ($type === 'bool') {
            $pair = in_array($old, ['Y', 'N'], true) ? ['Y', 'N'] : (in_array($old, ['on', 'off'], true) ? ['on', 'off'] : ['1', '0']);

            return $v ? $pair[0] : $pair[1];
        }

        return $type === 'set' ? (string) json_encode($v) : (string) $v;
    }
}
