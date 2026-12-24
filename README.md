<!-- MGD-HEADER -->
<p align="center"><a href="https://Michael-Gahn.de"><img src="assets/mgd-logo.png" alt="Michael Gahn DESIGN" width="48"></a></p>

<p align="center"><img src="assets/banner.svg" alt="MGD JTL SEO Plugin" width="100%"></p>

<p align="center">
  <img alt="Lizenz" src="https://img.shields.io/github/license/MichaelGahnDESIGN/MGD_JTL-SEO-Plugin?label=Lizenz">
  <a href="https://github.com/MichaelGahnDESIGN/MGD_JTL-SEO-Plugin/releases/latest"><img alt="Release" src="https://img.shields.io/github/v/release/MichaelGahnDESIGN/MGD_JTL-SEO-Plugin?label=Release"></a>
  <img alt="Sprache" src="https://img.shields.io/badge/Sprache-PHP-2f6fed">
  <a href="https://Michael-Gahn.de"><img alt="by Michael Gahn DESIGN" src="https://img.shields.io/badge/by-Michael%20Gahn%20DESIGN-cd1616"></a>
</p>
<!-- /MGD-HEADER -->

# MGD JTL SEO & PageSpeed

**Technisches SEO und Core-Web-Vitals-Optimierung für JTL-Shop 5.**

> Aktuelle Version: **2.5.10**  
> Mindestversion: **JTL-Shop 5.7.0**  
> Lizenz: **GPL-3.0-or-later**  
> Hersteller: **Michael Gahn DESIGN**

[![Release](https://img.shields.io/github/v/release/MichaelGahnDESIGN/MGD_JTL-SEO-Plugin?display_name=tag)](https://github.com/MichaelGahnDESIGN/MGD_JTL-SEO-Plugin/releases)
[![JTL-Shop](https://img.shields.io/badge/JTL--Shop-%3E%3D%205.7.0-0b80c9)](https://www.jtl-software.de/jtl-shop)
[![License](https://img.shields.io/badge/License-GPL--3.0--or--later-blue)](LICENSE)

## Worum geht es?

MGD JTL SEO & PageSpeed ist ein updatefestes JTL-Shop-5-Plugin für technische Performance- und SEO-Optimierungen. Es greift nicht in JTL-Core-Dateien, das NOVA-Template oder ein Child-Template ein. Alle Änderungen werden zur Laufzeit über offizielle Plugin-Hooks vorgenommen und lassen sich durch Deaktivieren des Plugins wieder abschalten.

Entstanden ist das Projekt aus einem realen Performance-Fall in einem produktiven JTL-Shop. Ziel ist ausdrücklich **kein künstliches Hochdrücken eines Lighthouse-Scores um jeden Preis**, sondern eine sichere Verbesserung von Ladeprioritäten, Core Web Vitals und technischer SEO, ohne Warenkorb, Checkout, Tracking oder andere Shopfunktionen leichtfertig zu gefährden.

## Aktueller Funktionsumfang

### PageSpeed und Core Web Vitals

* automatische Erkennung eines wahrscheinlichen LCP-Hintergrundbildes auf der Startseite
* Preload des LCP-Bildes mit hoher Ladepriorität
* optional feste LCP-Bild-URL für Sonderlayouts
* optionales Inlining sehr kleiner lokaler CSS-Dateien
* `decoding="async"` für Bilder, sofern noch kein Decoding-Hinweis vorhanden ist
* optionales, konservatives Lazy Loading für spätere Inhaltsbilder
* frei konfigurierbare Anzahl von Bildern, die vom zusätzlichen Lazy Loading ausgenommen werden
* optionale `preconnect`-Hinweise für bekannte Drittanbieter-Ursprünge
* experimentelles `defer` nur für ausdrücklich freigegebene JavaScript-URL-Muster

### Administrationsbereich

Das Plugin enthält eigene, verständlich beschriftete Bereiche für:

* **Dashboard** mit Status und sicheren Empfehlungen
* **PageSpeed** mit Erklärungen zu LCP, Bildern, CSS, JavaScript und Caching
* **Übersicht** mit Info, Updates (Prüfsumme), Weitere Plugins und Installation melden (Baukasten)
* **Weitere Plugins**: Liste anderer MGD-Plugins für JTL-Shop (nur Ansehen, nichts wird installiert)
* **Impressum** mit Herstellerinformationen
* **Einstellungen** für alle technischen Optimierungen

### Updates

Im Backend gibt es den Punkt **Übersicht**. Er sagt dir, ob es eine neue Version gibt.

So geht es Schritt für Schritt:

1. Öffne im JTL-Backend das Plugin und klicke auf **Übersicht**.
2. Setze den Haken **Update-Prüfung einschalten** und klicke auf **Speichern**. Vorher sucht das Plugin nie nach Updates.
3. Klicke auf **Jetzt nach Updates suchen**. Auch dieser Klick löst genau eine Abfrage aus.
4. Gibt es ein Update, setze den Haken zur Bestätigung und klicke auf **Paket herunterladen und prüfen**.
5. Speichere die geprüfte ZIP-Datei und lade sie in der **JTL-Pluginverwaltung** hoch. Mache vorher eine Datensicherung.

Das Plugin installiert **nie selbst**. Es tauscht keine Dateien aus und aktiviert nichts automatisch. Das macht nur JTL, wenn du die ZIP dort hochlädst.

Was geprüft wird: Prüfsumme (SHA-256), Dateigröße und der Inhalt der ZIP. Passt die Prüfsumme nicht, wird das Paket abgelehnt.

Was gesendet wird: nur die IP-Adresse deines Servers (technisch nötig). Keine Besucher-, Kunden- oder Bestelldaten.

Wo der Zustand liegt: im Ordner `templates_c/mgd-seo-update/` im Shop, mit Zugriffssperre (`.htaccess`).

⚠️ Der Update-Kanal arbeitet im einfachen Modus: Eine kleine Textdatei auf theme.michael-gahn.de (`plugin-updates/mgd-jtl-seo.json`) nennt Version und SHA-256-Prüfsumme, das ZIP kommt von GitHub, die Prüfsumme wird beim Download nachgerechnet. Das ist eine Prüfsumme, keine Signatur. Zusätzlich gilt:

* Die signierte Variante (mit Schlüsseln in `update/root-keys.json`) ist vorbereitet, aber noch nicht aktiv.
* Installiert wird weiterhin nur über die JTL-Pluginverwaltung.

Mehr dazu: Update-Client-Konzept im Repository MichaThemeV5-Pro (`docs/JTL-UPDATE-CLIENT.md`).

### Installation melden

Meldet sich höchstens einmal am Tag bei theme.michael-gahn.de (Plugin, Version, Shopsystem, Domain, zufällige ID). Abschaltbar in den Einstellungen.

So funktioniert es:

1. Beim Installieren, Aktivieren und Updaten meldet sich das Plugin einmal bei theme.michael-gahn.de.
2. Danach meldet es sich höchstens einmal am Tag, und zwar nur, wenn jemand im JTL-Backend ist. Besucher im Shop merken davon nichts.
3. Gesendet werden nur: Plugin-Name, Version, Shopsystem, die Domain deines Shops und eine zufällige Installations-ID.
4. Abschalten: Öffne im Plugin den Punkt **Übersicht**. Nimm den Haken bei **Installation bei Michael Gahn DESIGN melden** raus und klicke auf **Speichern**. Dann wird der Eintrag auf theme.michael-gahn.de gelöscht, und es wird nichts mehr gesendet.

Das Plugin funktioniert immer voll weiter, auch wenn du die Meldung abschaltest oder die Plattform nicht erreichbar ist.

## Warum diese Optimierungen?

Bei JTL-Shop 5 können insbesondere OPC-Hintergrundbilder für den Largest Contentful Paint relevant sein. Ein CSS-Hintergrundbild wird vom Browser später entdeckt als ein normales Bild im initialen HTML. Ein gezielter Preload kann die Ressource deutlich früher bekannt machen. Auch kleine renderblockierende Stylesheets, unnötig früh geladene Skripte und nicht priorisierte Bilder können die mobile Lighthouse-Bewertung verschlechtern.

Das Plugin arbeitet deshalb nach dem Prinzip: **messen, gezielt optimieren, erneut messen**.

## Installation

1. Lade die aktuelle ZIP aus dem Bereich **Releases** herunter.
2. Öffne im JTL-Shop-Backend **Plugins → Plugin-Manager → Upload**.
3. Lade die ZIP unverändert hoch.
4. Installiere und aktiviere das Plugin.
5. Öffne die Plugin-Einstellungen.
6. Verwende beim ersten Test die Standardwerte.
7. Leere danach einmal die relevanten JTL-Caches.
8. Öffne die Startseite einmal normal und teste anschließend erneut mit PageSpeed Insights.

### Empfohlene Starteinstellungen

| Einstellung | Empfehlung |
|---|---|
| Plugin aktiv | Ja |
| LCP-Preload Startseite | Ja |
| LCP-Bild-URL | leer, automatische Erkennung |
| Kleine lokale CSS-Dateien inline | Ja |
| Maximale Inline-CSS-Größe | 4096 Bytes |
| Bild-Decoding optimieren | Ja |
| Zusätzliches Lazy Loading | Nein, zunächst messen |
| Anzahl Bilder vor Lazy Loading | 4 |
| Preconnect-Ursprünge | leer, nur gezielt ergänzen |
| JavaScript-Muster für defer | leer, erst nach Funktionstest |

## Was das Plugin bewusst nicht automatisch macht

Einige PageSpeed-Maßnahmen gehören nicht in ein Shop-Plugin. Dazu zählen unter anderem Brotli/Gzip-Konfiguration, HTTP/2 oder HTTP/3, Server-TTLs für statische Dateien, Reverse-Proxy-Caching, Redis-Konfiguration und Hostingwechsel. Das Plugin soll solche Punkte künftig diagnostizieren und erklären, aber nicht ungefragt die Serverkonfiguration verändern.

Auch jQuery oder andere zentrale JTL-Skripte werden nicht pauschal auf `defer` gesetzt. Eine solche Änderung kann abhängige Plugins, Varianten, Warenkorb, Checkout oder Consent-Management beschädigen.

## Datenschutz

Die Performance-Optimierungen laufen lokal im Shop. Die Installations-Meldung (siehe **Installation melden**) sendet höchstens einmal am Tag Plugin-Name, Version, Shopsystem, Domain und eine zufällige ID an theme.michael-gahn.de. Sie ist ab Werk an und im Tab **Übersicht** abschaltbar. Nach Updates sucht das Plugin nur, wenn du die Update-Prüfung einschaltest oder auf "Jetzt nach Updates suchen" klickst. Ein Download-Paket kommt von GitHub. Dabei sehen die Server technisch die Server-IP, den Zeitpunkt und den User-Agent des Requests. Das Plugin überträgt keine Kundendaten, Bestellungen, Formulareingaben oder Zugangsdaten.

## Projektstruktur

```text
plugin/
└── MGD_SEOoverride_Plugin/
    ├── Bootstrap.php
    ├── info.xml
    ├── src/
    │   ├── FrontendOptimizer.php
    │   └── Update/
    └── adminmenu/

wiki/                  ausführliche Anwender- und Entwicklerdokumentation
Dokumentation/         Architektur, Releases und technische Entscheidungen
scripts/               Release-Build
.github/workflows/     Qualitätsprüfung und Release-Automation
```

Die interne Plugin-ID bleibt zunächst `MGD_SEOoverride_Plugin`. Sie stammt aus der ersten produktiven Testversion und wird aus Kompatibilitätsgründen beibehalten. Der sichtbare Produktname lautet **MGD JTL SEO & PageSpeed**.

## Dokumentation

Der Einstieg befindet sich unter [`wiki/Home.md`](wiki/Home.md). Besonders relevant sind:

* [Installation und Updates](wiki/Installation-und-Updates.md)
* [PageSpeed und Core Web Vitals](wiki/PageSpeed-und-Core-Web-Vitals.md)
* [LCP-Optimierung](wiki/LCP-Optimierung.md)
* [Bilder und Lazy Loading](wiki/Bilder-und-Lazy-Loading.md)
* [CSS und JavaScript](wiki/CSS-und-JavaScript.md)
* [Datenschutz und Sicherheit](wiki/Datenschutz-und-Sicherheit.md)
* [Fehlerbehebung](wiki/Fehlerbehebung.md)
* [Für Entwickler](wiki/Fuer-Entwickler.md)

## Entwicklung und Beiträge

Fehlerberichte und nachvollziehbare Verbesserungsvorschläge sind willkommen. Vor Änderungen an produktiven Shops sollten Backups vorhanden sein. Pull Requests sollten möglichst klein, nachvollziehbar und ohne JTL-Core-Patches umgesetzt werden.

Siehe [`CONTRIBUTING.md`](CONTRIBUTING.md) und [`SECURITY.md`](SECURITY.md).

## Hersteller und Impressum

**Michael Gahn DESIGN**  
Michael Gahn  
Dr.-Theodor-Brugsch Str. 12  
08529 Plauen  
Sachsen, Deutschland

Telefon: +49 (0) 151 59156639  
E-Mail: Anfrage@Michael-Gahn.de  
USt-IdNr.: DE288143343

Vollständiges Impressum: https://Michael-Gahn.de/impressum/

## Haftungshinweis

Das Plugin kann technische Optimierungen unterstützen, garantiert aber weder bestimmte PageSpeed-Werte noch Suchmaschinen-Rankings. Ergebnisse hängen unter anderem von Hosting, Template, Plugins, Drittanbietern, Bildern, Inhalten, Tracking und der jeweiligen Messumgebung ab.

<!-- MGD-RELATED:START -->
## Skill-Empfehlungen

## Verwandte MGD Projekte

<details><summary>Alle MGD-Skills und Werkzeuge anzeigen</summary>

| Projekt | Befehl | Wofür |
|---|---|---|
| [MGD_Todo_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Todo_SKILL) | `/todo` | Aufgabenliste in einer HTML-Datei, dazu /board, /wissen, /fragenkatalog, /prozesse |
| [MGD_DEV_SKILL](https://github.com/MichaelGahnDESIGN/MGD_DEV_SKILL) | `/dev` | Release, Sync, Backup, Cleanup, Tests und Wissensdokumentation |
| [MGD_Autopilot_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Autopilot_SKILL) | `/autopilot` | Projektziele sicher unbeaufsichtigt abarbeiten |
| [MGD_Backup_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Backup_SKILL) | `/backup` | Backups lokal, NAS und Cloud mit Prüfsummen |
| [MGD_AI-Thread](https://github.com/MichaelGahnDESIGN/MGD_AI-Thread) | `/thread` | Ehrliche Übergabe, bevor das Kontextfenster voll ist |
| [MGD_ProjectClean_SKILL](https://github.com/MichaelGahnDESIGN/MGD_ProjectClean_SKILL) | `/projectclean` | Abschluss und Aufräumen: Version, Tests, Commit, Doku, Backup |
| [MGD_Living-Documentation](https://github.com/MichaelGahnDESIGN/MGD_Living-Documentation) | `/doku` | Lebendige Dokumentation: keine Entscheidung geht verloren |
| [MGD_BugReport_SKILL](https://github.com/MichaelGahnDESIGN/MGD_BugReport_SKILL) | `/bugreport` | Handbuch für Bug-Reports, Feedback und QA in Apps |
| [MGD_AI-PlayTest_SKILL](https://github.com/MichaelGahnDESIGN/MGD_AI-PlayTest_SKILL) | `/playtest` | Test aus Nutzerperspektive für KI-gebaute Funktionen |
| [MGD_AI-Testaccount_SKILL](https://github.com/MichaelGahnDESIGN/MGD_AI-Testaccount_SKILL) | `/testaccount` | Testkonten per Plus-Adresse mit klaren Sicherheitsregeln |
| [MGD_Software-Updater_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Software-Updater_SKILL) | `/software-updater` | Update-Systeme planen und umsetzen |
| [MGD_Divi5-Dev_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Divi5-Dev_SKILL) | `/divi` | WordPress und Divi 5: Animationen, Plugins, Child-Themes |
| [MGD_JTL-OPC_SKILL](https://github.com/MichaelGahnDESIGN/MGD_JTL-OPC_SKILL) | `/jtl-opc` | JTL-Shop-5-Seiten im OnPage Composer automatisch befüllen |
| [MGD-SEO](https://github.com/MichaelGahnDESIGN/MGD-SEO) | `/seo` | SEO-Skill mit lokalem Prüfkern |
| [MGD-Motion-Graphics-Video-Skill](https://github.com/MichaelGahnDESIGN/MGD-Motion-Graphics-Video-Skill) | `/mgd-video` | Reels, YouTube, Werbefilme und Animationen |
| [MGD-Foundry-VTT_Skill](https://github.com/MichaelGahnDESIGN/MGD-Foundry-VTT_Skill) | `/vttl-notizbuch` | Foundry VTT und D&D-Notizbücher |
| [MGD_AI-Basic-Projektordner_TOOL](https://github.com/MichaelGahnDESIGN/MGD_AI-Basic-Projektordner_TOOL) | `Vorlage` | Projektordner für ChatGPT Codex, Cowork und Claude Code |
| [MGD_Docker_Projektbuilder](https://github.com/MichaelGahnDESIGN/MGD_Docker_Projektbuilder) | `Generator` | Docker-Plattform-Gerüste aus sechs Fragen |
| [MGD_Claude-Codex_MCP](https://github.com/MichaelGahnDESIGN/MGD_Claude-Codex_MCP) | `MCP` | Lokales MCP für Aufgaben, Chat und Übergaben zwischen KI-Agenten |

</details>

Mit `/skill-update` (im Todo-Skill) holst du alle lokal installierten MGD-Skills auf den neuesten Stand.
<!-- MGD-RELATED:END -->

Alle MGD-Plugins für WordPress, Shopware, JTL und Shopify findest du im Katalog: [theme.michael-gahn.de/plugins](https://theme.michael-gahn.de/plugins).

<!-- MGD-USAGE-SUPPORT:START -->
> [!CAUTION]
> **Nutzung auf eigene Gefahr**
>
> Die Nutzung dieses Projekts erfolgt auf eigene Verantwortung. Prüfe Funktionen, Anleitungen und Ergebnisse für deinen konkreten Einsatzzweck und sichere betroffene Daten vor Änderungen. Tests und Beispiele können nicht alle Systemumgebungen und Anwendungsfälle abdecken.

> [!TIP]
> **Support durch Michael Gahn DESIGN**
>
> Unterstützung bei Einrichtung, individuellen Anpassungen und Fehleranalyse erhältst du bei [Michael Gahn DESIGN](https://michael-gahn.de/kontakt/) oder per E-Mail an [Anfrage@Michael-Gahn.de](mailto:Anfrage@Michael-Gahn.de). Der Support kann kostenpflichtig sein; Umfang und Kosten werden vorab abgestimmt.
<!-- MGD-USAGE-SUPPORT:END -->

<!-- MGD-LEGAL -->
---

## Lizenz

Dieses Projekt steht unter der [GPL-3.0-or-later](https://www.gnu.org/licenses/gpl-3.0.html). Den vollständigen Text enthält die Datei [LICENSE](LICENSE).

## Impressum

**Angaben gemäß § 5 DDG (Digitale-Dienste-Gesetz)**

Michael Gahn DESIGN  
Michael Gahn  
Dr.-Theodor-Brugsch Str. 12  
08529 Plauen  
Sachsen  
Deutschland

Tel.: +49 (0) 151 59156639  
E-Mail: Anfrage@Michael-Gahn.de

Umsatzsteuer-Identifikationsnummer gemäß § 27 a Umsatzsteuergesetz:  
Ust-ID: DE288143343

Wir sind zur Teilnahme an einem Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle weder verpflichtet noch bereit.

**Redaktionell verantwortlich:**

Michael Gahn DESIGN  
Michael Gahn  
Dr.-Theodor-Brugsch Str. 12  
08529 Plauen  
Sachsen  
Deutschland

Tel.: +49 (0) 151 59156639  
E-Mail: Anfrage@Michael-Gahn.de
<!-- /MGD-LEGAL -->


## Lizenzwechsel und Dienste (Entwurf)

Bis Version 2.5.10: GPL (`LICENSE-GPL-bis-v2.5.10.txt`), diese Versionen bleiben GPL. Ab der nächsten Hauptversion (3.0.0) gilt der **MGD-Lizenzvertrag**: https://theme.michael-gahn.de/lizenzvertrag (ab Veröffentlichung). Kostenlose Nutzung bleibt möglich; keine Weitergabe/kein Weiterverkauf, Hinweise auf Michael Gahn DESIGN bleiben. Updates und Support mit Konto auf https://theme.michael-gahn.de und nur für unveränderte Installationen. Nach dem Update erscheint einmal ein Hinweis-Modal. _Entwurf, anwaltlich zu prüfen._
