<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Update\Admin;

// Brücke zum Install-Client (eigener Namensraum, darum Closures). Ein Schalter für alles: automatische Updates an/aus
final class InstallReporting
{
    /**
     * @param \Closure():void $ping Anfrage beim Dienst (max 1x am Tag, nur mit Schalter an, macht der Install-Client selbst)
     * @param \Closure():bool $isEnabled
     * @param \Closure(bool):void $setEnabled
     * @param \Closure():string $status
     * @param (\Closure():bool)|null $ready automatische Updates laufen (Schalter an, Konto, Originaldateien), null = wie $isEnabled
     */
    public function __construct(
        public readonly \Closure $ping,
        public readonly \Closure $isEnabled,
        public readonly \Closure $setEnabled,
        public readonly \Closure $status,
        public readonly string $hint,
        public readonly ?\Closure $ready = null,
        // false = Schalter steht woanders (Kit-Übersicht), hier nur der Stand
        public readonly bool $showSwitch = true,
    ) {
    }
}
