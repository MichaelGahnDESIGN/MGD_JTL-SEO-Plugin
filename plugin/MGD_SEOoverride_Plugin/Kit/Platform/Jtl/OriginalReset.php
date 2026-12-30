<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\License\{CustomPackage, FreeIntegrity};
use Plugin\MGD_SEOoverride_Plugin\Kit\Support\{FolderBackup, FolderReset, ResetTexts, Text};
use Plugin\MGD_SEOoverride_Plugin\Kit\Update\UpdateInfo;

// "Auf Originalzustand zurücksetzen" für JTL-Plugins + mitgelieferte Templates (Kit 1.35)
// Nur Backend + Plugin-Recht + JTL-Token. Original kommt über den Dienst (Größe + SHA-256), Einstellungen liegen in der DB und bleiben
final class OriginalReset
{
    public const FIELD = 'mgd_kit_reset';
    public const BOX_FIELD = 'mgd_kit_reset_ok';
    public const NEWER = ' Das ist eine neuere Version als vorher: Bitte klicke jetzt im Plugin-Manager bei diesem Plugin auf „Aktualisieren“.';

    /**
     * @param \Closure():?string $original Update-JSON zum Zurücksetzen (InstallClient::fetchOriginal)
     * @param \Closure(UpdateInfo):string $download lädt + prüft das ZIP, gibt den Pfad zurück, wirft bei Fehler
     * @param \Closure():void $after Befund der Datei-Prüfung vergessen + JTL-Cache leeren
     */
    public function __construct(
        private readonly string $product,
        private readonly string $pluginName,
        private readonly string $version,
        private readonly string $pluginDir,
        private readonly string $templatesDir,
        private readonly string $backupDir,
        private readonly \Closure $original,
        private readonly \Closure $download,
        private readonly \Closure $after,
    ) {
    }

    /** @return array{ok:bool,msg:string} */
    public function reset(): array
    {
        $zip = '';
        self::preload();
        try {
            $raw = ($this->original)();
            $u = is_string($raw) ? UpdateInfo::parse($raw, $this->product) : null;
            // root_dir = Plugin-Ordner, sonst ist es ein anderes Paket
            if ($u === null || $u->rootDir !== basename($this->pluginDir)) {
                return self::no(ResetTexts::NO_ORIGINAL);
            }
            if (version_compare($u->version, $this->version, '<')) {
                return self::no(ResetTexts::OLDER);
            }
            $templates = array_values(array_filter(array_slice(FreeIntegrity::targets($this->pluginDir, $this->version, 'template-package', $this->templatesDir, 'template.xml'), 1),
                static fn (array $t): bool => !file_exists($t['dir'] . '/.git')));
            foreach (array_merge([$this->pluginDir], array_column($templates, 'dir')) as $dir) {
                if (!FolderReset::replaceable($dir)) {
                    return self::no(ResetTexts::NO_FILES);
                }
            }
            try {
                $zip = ($this->download)($u);
            } catch (\Throwable) {
                return self::no(ResetTexts::BAD_ZIP);
            }
            $store = $this->store();
            $stamp = FolderBackup::stamp();
            $saved = $store?->create($this->pluginDir, $u->rootDir, $this->version, $stamp) !== null;
            foreach ($templates as $t) {
                $saved = $saved && $store?->create($t['dir'], basename($t['dir']), $this->version, $stamp, FolderBackup::THEME) !== null;
            }
            if (!$saved) {
                return self::no(ResetTexts::NO_BACKUP);
            }
            // Text vorher bauen, nach dem Tausch keine neuen Klassen mehr laden
            $ok = 'Fertig: ' . $this->pluginName . ' ist wieder im Originalzustand (Version ' . $u->version . '). Deine Einstellungen sind unverändert.'
                . (version_compare($u->version, $this->version, '>') ? self::NEWER : '');
            // Templates zuerst: Plugin-Ordner ist der, aus dem dieser Code hier läuft
            foreach ($templates as $t) {
                if (!FolderReset::swap($zip, $u->rootDir . '/' . $t['prefix'], $t['dir'], true)) {
                    $ok .= ' Das Template ' . basename($t['dir']) . ' konnte nicht ersetzt werden und ist noch auf dem alten Stand.';
                }
            }
            if (!FolderReset::swap($zip, $u->rootDir . '/', $this->pluginDir)) {
                $this->restoreTemplates($store, $stamp);

                return self::no(ResetTexts::NO_FILES);
            }
            ($this->after)();

            return ['ok' => true, 'msg' => $ok];
        } catch (\Throwable) {
            return self::no('Das Zurücksetzen hat nicht geklappt. Bitte prüfe das Plugin, ggf. über „Sicherung zurückspielen“.');
        } finally {
            if ($zip !== '' && is_file($zip)) {
                @unlink($zip);
            }
        }
    }

    /** @return array{ok:bool,msg:string} */
    public function restore(): array
    {
        self::preload();
        try {
            $b = $this->backup();
            $root = basename($this->pluginDir);
            if ($b === null || !FolderBackup::safe($b['file'], $root)) {
                return self::no(ResetTexts::NO_RESTORE);
            }
            $store = $this->store();
            if ($store === null || !FolderReset::swap($b['file'], $root . '/', $this->pluginDir)) {
                return self::no(ResetTexts::RESTORE_FAILED);
            }
            $bad = $this->restoreTemplates($store, $b['stamp']);
            ($this->after)();

            return ['ok' => true, 'msg' => ResetTexts::RESTORED . ($bad === [] ? '' : ' Nicht geklappt hat: Template ' . implode(', ', $bad) . '.')];
        } catch (\Throwable) {
            return self::no(ResetTexts::RESTORE_FAILED);
        }
    }

    /** letzte Sicherung, aber nur wenn sie zur installierten Version passt (Datenbank) @return array{file:string,time:int,version:string,stamp:string}|null */
    public function backup(): ?array
    {
        $b = $this->store()?->latest(basename($this->pluginDir));

        return $b !== null && $b['version'] === $this->version ? $b : null;
    }

    public function html(string $tokenInput): string
    {
        $form = static fn (string $do, string $body): string => '<form method="post" class="mgd-kit-reset">' . $tokenInput
            . '<input type="hidden" name="' . self::FIELD . '" value="' . $do . '">' . $body . '</form>';
        $out = '<p>' . Text::e(ResetTexts::INTRO) . '</p><div class="alert alert-warning"><p>' . Text::e(ResetTexts::WARN)
            . ' Bei einem mitgelieferten Template bleiben deine custom.css- und custom.js-Dateien erhalten.' . Text::e(rtrim(' ' . CustomPackage::resetWarn($this->pluginDir))) . '</p></div>'
            . $form('reset', '<p><label><input type="checkbox" name="' . self::BOX_FIELD . '" value="1" required> ' . Text::e(ResetTexts::BOX) . '</label></p>'
                . '<button type="submit" class="btn mgd-ui-btn">' . Text::e(ResetTexts::GO) . '</button>');
        $b = $this->backup();
        if ($b !== null) {
            $out .= $form('restore', '<p>' . Text::e(sprintf(ResetTexts::BACKUP, gmdate('d.m.Y H:i', $b['time']))) . '</p>'
                . '<button type="submit" class="btn mgd-ui-btn">' . Text::e(ResetTexts::RESTORE) . '</button>');
        }

        return $out;
    }

    /** @return list<string> Templates, die nicht zurückgespielt werden konnten */
    private function restoreTemplates(?FolderBackup $store, string $stamp): array
    {
        $bad = [];
        foreach ($this->templatesDir === '' ? [] : ($store?->themes($stamp) ?? []) as $t) {
            if (!FolderBackup::safe($t['file'], $t['slug']) || !FolderReset::swap($t['file'], $t['slug'] . '/', rtrim($this->templatesDir, '/') . '/' . $t['slug'])) {
                $bad[] = $t['slug'];
            }
        }

        return $bad;
    }

    // alles laden, was nach dem Tausch noch gebraucht wird (dann liegen andere Dateien da, evtl. ein älteres Kit)
    private static function preload(): void
    {
        foreach ([ResetTexts::class, Text::class, FolderBackup::class, FolderReset::class, FreeIntegrity::class, \Plugin\MGD_SEOoverride_Plugin\Kit\License\DailyCheck::class, \Plugin\MGD_SEOoverride_Plugin\Kit\Install\JsonFileStore::class] as $c) {
            class_exists($c);
        }
    }

    private function store(): ?FolderBackup
    {
        $dir = FolderBackup::folder($this->backupDir);

        return $dir === null ? null : new FolderBackup($dir);
    }

    /** @return array{ok:bool,msg:string} */
    private static function no(string $msg): array
    {
        return ['ok' => false, 'msg' => $msg];
    }
}
