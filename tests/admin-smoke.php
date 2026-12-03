<?php declare(strict_types=1);
// Smoke Test eigene Admin-Tabs ohne JTL. Aufruf: php tests/admin-smoke.php

namespace JTL\Plugin {
    interface PluginInterface {}
}

namespace {
    $plugin = dirname(__DIR__) . '/plugin/MGD_SEOoverride_Plugin';
    define('PFAD_ROOT', $plugin . '/');
    spl_autoload_register(static function (string $c) use ($plugin): void {
        $pre = 'Plugin\\MGD_SEOoverride_Plugin\\';
        if (strncmp($c, $pre, strlen($pre)) === 0) {
            $f = $plugin . '/' . str_replace('\\', '/', substr($c, strlen($pre))) . '.php';
            if (is_file($f)) {
                require $f;
            }
        }
    });

    $oPlugin = new class implements \JTL\Plugin\PluginInterface {
        public function getConfig(): object { return new class { public function getValue(string $k): string { return 'Y'; } }; }
        public function getMeta(): object { return new class { public function getVersion(): string { return '9.9.9'; } }; }
    };

    $fails = 0;
    foreach (['dashboard', 'pagespeed', 'impressum'] as $page) {
        ob_start();
        include $plugin . '/adminmenu/' . $page . '.php';
        $html = (string)ob_get_clean();
        // nur eigene Teile, Kit CSS gehoert der plattform
        $own = preg_replace('~<(style|script)\b(?![^>]*data-mgd-own)[^>]*>.*?</\1>~s', '', $html);
        preg_match_all('~#[0-9a-f]{3,8}\b|rgba?\([^)]*\)~i', (string)$own, $m);
        $checks = [
            'MGD Rahmen + Umschalter' => str_contains($html, 'class="mgd-ui mgd-seo"') && str_contains($html, 'data-mgd-mode="dark"'),
            'keine eigenen Farbwerte' => $m[0] === [],
            'kein alter GitHub Updater Text' => !str_contains($html, 'GitHub-Repository'),
        ];
        foreach ($checks as $name => $ok) {
            echo ($ok ? 'OK    ' : 'FEHLER') . " $page: $name" . ($ok ? '' : ' ' . implode(' ', array_unique($m[0]))) . "\n";
            $fails += $ok ? 0 : 1;
        }
    }
    exit($fails === 0 ? 0 : 1);
}
