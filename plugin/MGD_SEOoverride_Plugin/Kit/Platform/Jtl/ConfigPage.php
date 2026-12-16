<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\Config\{ConfigFile, ConfigService, ConfigTexts as T};
use Plugin\MGD_SEOoverride_Plugin\Kit\Support\Text;

// Tab "Konfiguration" im JTL-Backend. Jeder Schritt: Plugin-Recht + CSRF-Token
// Kein Zwischenspeicher: die Datei geht im Formular mit und wird beim Übernehmen nochmal komplett geprüft
final class ConfigPage
{
    public const DO_FIELD = 'mgd_config_do';
    private const PLATFORM = 'jtl5';

    private string $message = '';
    /** @var array{preview:array<string,mixed>,file:string}|null */
    private ?array $preview = null;

    /**
     * @param ?\Closure $isUpload fn(string $tmp): bool, Tests tauschen is_uploaded_file aus
     * @param ?\Closure $send fn(string $dateiname, string $json): void
     * @param ?\Closure $saved nach Speichern, z. B. Shop-Cache leeren
     */
    public function __construct(
        private readonly ConfigService $service,
        private readonly Guard $guard,
        private readonly string $version,
        private readonly ?\Closure $isUpload = null,
        private readonly ?\Closure $send = null,
        private readonly ?\Closure $saved = null,
    ) {
    }

    /** Formular abarbeiten (nur unser eigenes), Ausgabe kommt danach über render() */
    public function handle(string $method, array $post, array $files): void
    {
        $do = $post[self::DO_FIELD] ?? null;
        if ($method !== 'POST' || !is_string($do)) {
            return;
        }
        if (!$this->guard->canManage()) {
            $this->message = T::message('cap');

            return;
        }
        if (!$this->guard->postValid($method, $post)) {
            $this->message = T::message('nonce');

            return;
        }
        try {
            match ($do) {
                'export' => $this->export(),
                'check' => $this->check($files['mgd_config_file'] ?? null),
                'apply' => $this->apply($post),
                'cancel' => $this->message = T::message('cancelled'),
                'rollback' => $this->rollback($post),
                default => $this->message = T::message('invalid'),
            };
        } catch (\Throwable) {
            $this->preview = null;
            $this->message = T::message('invalid');
        }
    }

    private function export(): void
    {
        $r = $this->service->export(self::PLATFORM, $this->version);
        $name = 'mgd-config-' . $this->service->catalog()->product . '-' . gmdate('Ymd-His') . '.json';
        ($this->send ?? self::download(...))($name, ConfigFile::toJson($r['file']));
    }

    private static function download(string $name, string $json): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo $json;
        exit;
    }

    private function check(mixed $f): void
    {
        if (!is_array($f) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_string($f['tmp_name'] ?? null) || !($this->isUpload ?? is_uploaded_file(...))($f['tmp_name'])) {
            $this->message = T::message('nofile');

            return;
        }
        if ((int) ($f['size'] ?? 0) > ConfigFile::MAX_BYTES) {
            $this->message = T::message('too_big');

            return;
        }
        $json = (string) file_get_contents($f['tmp_name'], false, null, 0, ConfigFile::MAX_BYTES + 1);
        $r = $this->service->previewFile($json, self::PLATFORM);
        if (!$r['ok']) {
            $this->message = T::message((string) ($r['errors'][0]['code'] ?? 'invalid'));

            return;
        }
        $this->preview = ['preview' => $r, 'file' => $json];
    }

    private function apply(array $post): void
    {
        $raw = $post['mgd_config_data'] ?? null;
        $rev = $post['mgd_config_revision'] ?? null;
        // Endmarke fehlt > PHP hat Felder abgeschnitten (max_input_vars), dann gar nix
        if (!is_string($raw) || !is_string($rev) || preg_match('/^[a-f0-9]{64}$/D', $rev) !== 1 || strlen($raw) > 400000 || ($post['mgd_config_end'] ?? '') !== '1') {
            $this->message = T::message('invalid');

            return;
        }
        $json = (string) base64_decode($raw, true);
        $head = $this->service->previewFile($json, self::PLATFORM);
        if (!$head['ok']) {
            $this->message = T::message((string) ($head['errors'][0]['code'] ?? 'invalid'));

            return;
        }
        $fields = array_values(array_filter((array) ($post['mgd_config_fields'] ?? []), 'is_string'));
        $r = $this->service->apply(ConfigFile::parse($json)['file']['options'], $rev, $fields);
        $this->done($r['ok'], 'applied', (string) $r['error']);
    }

    private function rollback(array $post): void
    {
        $id = $post['mgd_config_snapshot'] ?? null;
        $r = $this->service->rollback(is_string($id) ? $id : '');
        $this->done($r['ok'], 'restored', (string) $r['error']);
    }

    private function done(bool $ok, string $good, string $bad): void
    {
        if (!$ok) {
            $this->message = T::message($bad) ?: T::message('invalid');

            return;
        }
        try {
            $this->saved !== null && ($this->saved)();
        } catch (\Throwable) {
        }
        $this->message = T::message($good) . ' ' . T::RELOAD;
    }

    // ---- HTML ----

    public function render(string $pluginName, int $pluginDbId, int $menuId): string
    {
        if (!$this->guard->canManage()) {
            return '<p class="alert alert-danger">Dafür fehlt die Berechtigung.</p>';
        }
        $hidden = $this->guard->tokenInput();
        if ($pluginDbId > 0 && $menuId > 0) {
            // damit JTL wieder diesen Reiter aufmacht
            $hidden .= '<input type="hidden" name="kPlugin" value="' . $pluginDbId . '"><input type="hidden" name="kPluginAdminMenu" value="' . $menuId . '">';
        }
        $btn = static fn (string $do, string $label, string $more = ''): string => '<button type="submit" class="btn mgd-ui-btn mgd-ui-btn--light" name="' . self::DO_FIELD . '" value="' . $do . '"' . $more . '>' . Text::e($label) . '</button>';

        $h = $this->message !== '' ? '<div class="alert alert-info mgd-kit-message" role="status"><p>' . Text::e($this->message) . '</p></div>' : '';
        $h .= '<section class="mgd-kit-section mgd-ui-card"><h2>' . Text::e($pluginName) . '</h2>';
        $h .= '<h3>' . Text::e(T::EXPORT) . '</h3><p>' . Text::e(T::EXPORT_HINT) . '</p><form method="post">' . $hidden . $btn('export', T::EXPORT) . '</form>';
        $h .= '<h3>' . Text::e(T::IMPORT) . '</h3><p>' . Text::e(T::IMPORT_HINT) . '</p><form method="post" enctype="multipart/form-data">' . $hidden
            . '<p><label for="mgd-cfg-file">' . Text::e(T::IMPORT_FILE) . '</label><br><input type="file" id="mgd-cfg-file" name="mgd_config_file" accept=".json,application/json" required></p>'
            . $btn('check', T::IMPORT_CHECK) . '</form>';
        if ($this->preview !== null) {
            $h .= $this->previewHtml($hidden, $btn);
        }

        return $h . $this->snapshotHtml($hidden, $btn) . '</section>';
    }

    private function previewHtml(string $hidden, \Closure $btn): string
    {
        $pv = $this->preview['preview'];
        $h = '<div class="mgd-cfg-preview"><h3>' . Text::e(T::PREVIEW) . '</h3>';
        if (($pv['sameSchema'] ?? true) === false) {
            $h .= '<p class="alert alert-info" role="status">' . Text::e(T::OTHER_SCHEMA) . '</p>';
        }
        if ($pv['locked'] !== []) {
            $h .= '<p class="alert alert-info" role="status">' . Text::e(sprintf(T::LOCKED, implode(', ', $pv['locked']))) . '</p>';
        }
        if ($pv['changes'] === []) {
            return $h . '<p>' . Text::e(T::NO_CHANGES) . '</p></div>';
        }
        $h .= '<form method="post">' . $hidden
            . '<input type="hidden" name="mgd_config_data" value="' . base64_encode($this->preview['file']) . '">'
            . '<input type="hidden" name="mgd_config_revision" value="' . Text::e((string) $pv['revision']) . '">'
            . '<table class="table table-striped"><caption class="sr-only">' . Text::e(T::PREVIEW) . '</caption><thead><tr>'
            . '<th scope="col">' . Text::e(T::COL_OPTION) . '</th><th scope="col">' . Text::e(T::COL_OLD) . '</th><th scope="col">' . Text::e(T::COL_NEW) . '</th><th scope="col">' . Text::e(T::COL_TAKE) . '</th></tr></thead><tbody>';
        foreach ($pv['changes'] as $c) {
            $h .= '<tr><th scope="row">' . Text::e((string) $c['id']) . '</th><td>' . Text::e(self::show($c['old'])) . '</td><td>' . Text::e(self::show($c['new'])) . '</td>'
                . '<td><input type="checkbox" name="mgd_config_fields[]" value="' . Text::e((string) $c['id']) . '" aria-label="' . Text::e(T::COL_TAKE . ': ' . $c['id']) . '" checked></td></tr>';
        }

        return $h . '</tbody></table>' . $btn('apply', T::APPLY) . ' ' . $btn('cancel', T::CANCEL) . '<input type="hidden" name="mgd_config_end" value="1"></form></div>';
    }

    private function snapshotHtml(string $hidden, \Closure $btn): string
    {
        $h = '<h3>' . Text::e(T::SNAPSHOTS) . '</h3><p>' . Text::e(T::SNAPSHOTS_HINT) . '</p>';
        $list = $this->service->snapshots();
        if ($list === []) {
            return $h . '<p>' . Text::e(T::SNAPSHOTS_NONE) . '</p>';
        }
        $h .= '<ul>';
        foreach (array_reverse($list) as $s) {
            $n = count((array) ($s['before'] ?? [])) + count((array) ($s['unset'] ?? []));
            $h .= '<li><form method="post" class="mgd-kit-inline">' . $hidden . '<input type="hidden" name="mgd_config_snapshot" value="' . Text::e((string) $s['id']) . '">'
                . $btn('rollback', T::RESTORE) . '</form> ' . Text::e((string) ($s['at'] ?? '')) . ' (' . Text::e((string) ($s['why'] ?? '')) . ', ' . $n . ')</li>';
        }

        return $h . '</ul>';
    }

    private static function show(mixed $v): string
    {
        if (is_bool($v)) {
            return $v ? T::BOOL_ON : T::BOOL_OFF;
        }
        $s = is_array($v) ? implode(', ', array_map('strval', $v)) : (string) $v;

        return $s === '' ? T::EMPTY : mb_substr($s, 0, 120);
    }
}
