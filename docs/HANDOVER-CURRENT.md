# Aktuelle Übergabe für den gemeinsamen Entwicklungschat

**Stand:** [Fork-Release 16.g](https://github.com/lfflr/piwigo-openstreetmap/releases/tag/16.g) für Piwigo 16.5.0 veröffentlicht · [Upstream-Draft #303](https://github.com/Piwigo/piwigo-openstreetmap/pull/303)

**Entwicklungsrepository:** [lfflr/piwigo-openstreetmap](https://github.com/lfflr/piwigo-openstreetmap)

**Arbeitsbasis:** `master` im Fork. Am 04.12.2026 wurde der Rewrite per Fast-Forward von `d94758f` auf `af9d941` übernommen. Der Release-Tag `16.g` bezeichnet den geprüften Paketstand `6b0cdb5`.

**Abgeschlossene Fork-PRs:** GitHub führt die Rewrite-Basis [#8](https://github.com/lfflr/piwigo-openstreetmap/pull/8) als gemergt. Der Tag-Sync [#17](https://github.com/lfflr/piwigo-openstreetmap/pull/17) und der GPS-Foto-Workflow [#18](https://github.com/lfflr/piwigo-openstreetmap/pull/18) wurden geschlossen, nachdem ihre Commits vollständig in `master` enthalten waren. Für diesen Rewrite ist nur noch der [Upstream-PR #303](https://github.com/Piwigo/piwigo-openstreetmap/pull/303) als Draft offen. Sein Quellbranch ist `lfflr:rewrite/gps-photo-workflow`.

**Fork-Ursprung:** [Piwigo/piwigo-openstreetmap](https://github.com/Piwigo/piwigo-openstreetmap)

## Stand und Prüfnachweise

### Auf master nach 16.g: Adress-Tags nach dem Upload

Die standardmäßig ausgeschaltete Option im Tags-Tab verwendet den gespeicherten Reverse-Endpunkt, Präfix, Sprache und die ausgewählten Adressfelder. Upload und manueller Abgleich teilen sich Cache, Dienstsperre und Retry-After. Bei einer fehlgeschlagenen Abfrage bleibt das Foto erhalten. Der manuelle Abgleich kann die Tags später ergänzen.

Lokal mit Piwigo 16.5.0, künstlichen JPEGs über `pwg.images.addSimple` und einem Loopback-Adressdienst geprüft: ausgeschaltet keine Abfrage, ohne GPS keine Tags, am Äquator zwei präfixierte Tags für Ort und Land, Anfrage mit `de-DE`, Cache-Treffer beim zweiten Foto am selben Ort, erfolgreicher Upload bei HTTP 503, keine weitere Anfrage während Retry-After und erfolgreiches Deaktivieren.

### Fork-Release 16.g · 05.12.2026

[Installations-ZIP 16.g](https://github.com/lfflr/piwigo-openstreetmap/releases/download/16.g/piwigo-openstreetmap-16.g.zip) · 974 106 Bytes · SHA-256 `b29f7100210cb0c0f9551b4e4a04141219babf099af1cd0e7cc40be10263d081`. Die Prüfsumme des öffentlichen Downloads stimmt mit dem lokal abgenommenen ZIP überein.

- **Neuinstallation auf Piwigo 16.5.0:** Piwigo aktivierte Version 16.g, legte Einstellungen und Ortstabelle an und registrierte die GPS- und Tag-Sync-APIs.
- **Update von 16.f:** Reverse-URL, Einstellungen, gespeicherte Orte, Foto-GPS, Tags und Originaldateien blieben erhalten. Piwigo entfernte die veralteten Kartendateien. Alle vier bisherigen Karten-URLs führten zur Übersicht.
- **Prüfung des ZIP-Inhalts:** Alle vier Sprachkataloge enthielten die 278 geprüften Schlüssel mit passenden Platzhaltern. Beide mitgelieferten Leaflet-Suchdateien fanden im lokalen Chrome-Test den Ortsnamen `Berlin (Mitte)` bei der Eingabe `berlin (MITTE)`.

### Entwicklungsnachweise für 16.g

- Die alten Menü- und Kategorie-Einstiegsmodule, ihre beiden Templates, die vier alten Weltkarten-Templates und `osm_gen_template()` wurden entfernt. Die vier PHP-Einstiegspunkte für alte Kartenlinks bleiben erhalten. Alle vier leiteten in der lokalen Piwigo-16.5.0-Kopie zur Übersichtskarte weiter.
- Die Sprachdateien für Englisch, Deutsch, Spanisch und Französisch decken die Kartenansichten, den Tag-Sync und die GPS-Bearbeitung ab. PHP lud alle vier Kataloge mit 278 gemeinsamen Schlüsseln und passenden Formatplatzhaltern. Der Tags-Tab zeigte Präfix und Anbieterhinweis in allen vier Sprachen.
- Lokale Abnahme mit künstlichen Fotos und lokalem Adressdienst: Gastzugriff auf die Weltkarte gesperrt, Ausschnittsliste mit 25/25/2 Fotos, Simulation und Wiederaufnahme sowie 52 Tag-Zuordnungen im Schreiblauf. PHP-Lint für 90 Dateien und alle vier Repository-Tests erfolgreich.
- [Fork-PR #16](https://github.com/lfflr/piwigo-openstreetmap/pull/16) ist geschlossen. Seine Paketverarbeitung, der Auftragsfortschritt pro Administrator, Simulation, Wiederaufnahme und der 30-Tage-Adresscache sind in `master` enthalten.
- Leaflet-Suche ([#4](https://github.com/lfflr/piwigo-openstreetmap/pull/4)): Ortsnamen werden ohne Beachtung der Großschreibung wörtlich gesucht. Im lokalen Chrome-Test zeigte die Suche nach `berlin (MITTE)` den Treffer `Berlin (Mitte)`. Für Quell- und Minidatei wurden außerdem Präfix- und Teilstringsuche sowie Punkte, Pluszeichen und eckige Klammern in den sichtbaren Vorschlägen geprüft.

### Veröffentlichtes Paket 16.f

Das Release-ZIP `piwigo-openstreetmap-16.f.zip` hat die SHA-256-Prüfsumme `1a63d862383e7bda8162fcd274f1d6b44a114d8dcd1cfb8871f169c80d45e8ee`. Die [Installationsanleitung](INSTALLATION-16.5-DE.md) beschreibt Neuinstallation und Update.

- **Neuinstallation auf 16.5.0:** Aktivierung, Grundeinstellungen, Ortstabelle und Registrierung der GPS- und Tag-Sync-APIs geprüft. Der Tags-Tab zeigte das overpass.ch-Beispiel. Vorhandene Fotos, GPS-Daten und Tag-Zuordnungen blieben erhalten.
- **Update von 16.e auf 16.f unter Piwigo 16.5.0:** Der gespeicherte Reverse-Endpunkt blieb im Formular und in der Datenbank exakt erhalten. Galeriedaten und Originaldateien entsprachen dem Stand vor dem Update.
- **Codeprüfungen:** PHP-Lint für alle 92 versionierten PHP-Dateien und alle vier Repository-Tests mit PHP 8.3.37 erfolgreich.
- **Offen:** Paketprüfung mit stabilem Piwigo 17. Die früheren Paketprüfungen auf 17.0.0beta1 beziehen sich auf 16.c.

## Frühere Teststände und Entwicklungsverlauf

Die folgenden Befunde und offenen Punkte beziehen sich jeweils auf den genannten Prüfstand. Die heutigen Aufgaben stehen unter [Nächster Arbeitsblock](#nächster-arbeitsblock).

### Lokales Paket 16.e · 04.12.2026

Paketquelle `1106574`, SHA-256 `6449c7457d80c75a52e954dfd14dc938a851f7104f23bca7d766eed2c6dea55b`. Im Plugin-Header sind der ursprüngliche Autor und lfflr für den Rewrite angegeben.

In einer separaten Piwigo-16.5.0-Kopie wurde der Tags-Tab unter 16.d mit deaktivierter Template-Neukompilierung geladen, anschließend 16.e eingespielt. Mit einem gewöhnlichen Administratorkonto bestand der native Formularlauf ohne JavaScript über 52 künstliche GPS-Fotos. Start und schrittweises Fortsetzen nutzten dieselbe Auftragsverwaltung wie der Webservice. Chrome bestand die automatische GPS-Simulation ohne Anbieter sowie den Schreiblauf mit lokalem Adressdienst (52 Foto-Tag-Zuordnungen). Der Webmaster kann den Reverse-Endpunkt im Tags-Tab speichern, wenn keine lokale Konfiguration ihn vorgibt. Das neue Tag-Formular und die versionierten Skripte vermeiden eine Wiederverwendung des alten Startverhaltens. Die genaue Ursache auf der gemeldeten Installation wurde nicht überprüft.

Gäste erhielten beim Direktaufruf der Weltkarte sowie der zugehörigen Marker- und GPX-Daten HTTP 403. Der Weltkartenknopf war ausgeblendet. In Chrome zeigte die Albumübersicht die 52 Testfotos mit Vorschaubildern auf Seiten zu 25, 25 und 2. Zurückblättern und Rücksprung auf die erste Seite nach Zoom bestanden. Paket nur lokal, temporäre Dienste beendet. Für 16.e steht die Prüfung auf Piwigo 17 aus.

### Release-ZIP 16.c auf Piwigo 17.0.0beta1 · 04.12.2026

Zwei getrennte Wegwerfkopien der lokalen 17er-Upgrade-Galerie meldeten über die Galerie-API jeweils 17.0.0beta1. Beide erhielten das unter 16.5.0 geprüfte ZIP vom lokalen Paketdienst. Die SHA-256 entsprach dem unten dokumentierten Paketstand.

- **Neuinstallation bestanden.** Aus der ersten Kopie wurden Plugin-Dateien, Registrierung, OSM-Tabellen, OSM-Einstellungen und Karten-Einstieg vor dem Test entfernt. Piwigos Erweiterungsverwaltung entpackte das Paket. Nach der Aktivierung meldete Piwigo 16.c. Standardkonfiguration, Ortstabelle, Karten-Einstieg, GPS-Schreibadapter und Tag-Sync waren vorhanden. Foto-GPS, native Tags, Zuordnungen und vorhandene Originaldateien entsprachen dem Ausgangsbestand.
- **Update von 16.b bestanden.** Die zweite Kopie enthielt die aktive Vorversion und künstliche Prüfdaten einschließlich zweier hierarchisch verknüpfter Orte. Piwigo zeigte das Update an, lud das ZIP bei der Installation einmal und meldete danach 16.c als aktiv. Das Update-Angebot verschwand. Einstellungen, Orte, Foto-GPS, Tags und Zuordnungen blieben erhalten, die vorhandenen Originaldateien waren bytegleich. Die obsolete Legacy-Datei wurde entfernt.
- Die temporären Kopien und Dienste wurden aufgeräumt. Die Paketabnahme unter stabilem Piwigo 17 bleibt offen. [Installationsanleitung für Piwigo 16.5.0](INSTALLATION-16.5-DE.md)

### Verfügbarkeit für die Paketabnahme unter Piwigo 17 · 04.12.2026

Die frisch abgerufene [offizielle Versionsliste](https://piwigo.org/download/all_versions.php) beginnt mit 16.5.0. Piwigo führt 17.0.0beta1 als Vorabversion ([Ankündigung](https://piwigo.org/forum/d/35006)). Auch die lokale 17er-Testgalerie enthält laut PHPWG_VERSION diese Beta. Die SHA-256 des lokalen 16.c-ZIPs stimmt mit der Paketabnahme unter 16.5.0 überein. Für die stabile 17er-Version bleiben beide Prüfungen offen: Neuinstallation des ZIPs und Update von 16.b in je einer separaten lokalen Kopie.

### Lokales Release-ZIP 16.c auf Piwigo 16.5.0 · 04.12.2026

Paketquelle ist `a60e52d69a08d6123c5cca3d7c77f1db5bb36cc6` auf dem Rewrite-Zweig. Das lokale Archiv `Release-Pakete/piwigo-openstreetmap-16.c.zip` enthält 243 Dateien unter dem bisherigen Plugin-Verzeichnis, einschließlich Lizenz und Drittanbieter-Ressourcen. Der Paketheader trägt `16.c`. Die Verzeichnisse `.github`, `docs` und `tests` sind vom Paket ausgenommen. Größe 985.904 Bytes, SHA-256 `97f49d60a18c079fc437502c5cc51a6fd1af387c877e5956a0e7429a2a5a5e77`. Ein zweiter Build aus derselben Quelle ergab identische Bytes.

- **Neuinstallation.** Die erste Wegwerfkopie enthielt vor der Installation keine Plugin-Dateien, Registrierung, OSM-Konfiguration oder OSM-Tabellen. Piwigos Erweiterungsverwaltung lud das Paket vom Loopback-Dienst. Nach der Aktivierung waren Version 16.c, Standardkonfiguration, Ortstabelle, Karten-Einstieg und die beiden Rewrite-APIs vorhanden. Foto-GPS, native Tags, Zuordnungen und Originaldateien entsprachen dem Ausgangsbestand.
- **Update.** Die zweite Wegwerfkopie startete mit der aktiven Vorversion 16.b (Legacy-Quelle `d218b73`). Piwigo erkannte das Angebot, installierte dasselbe ZIP und meldete danach 16.c als aktiv und kein ausstehendes Update. Einstellungen, gespeicherte Orte mit Eltern-ID, Foto-GPS, Tags und Zuordnungen sowie Originaldateien waren unverändert. Piwigo entfernte beim Update die frühere Datei `include/ws_functions.inc.php` anhand der mitgelieferten `obsolete.list`.
- Beide Prüfungen verglichen die installierten Paketdateien mit dem Archiv. Piwigo verarbeitet und entfernt die Steuerdatei `obsolete.list` beim Entpacken. Die temporären Kopien und Dienste wurden aufgeräumt. Das Paket liegt ausschließlich lokal. Die Abnahme gilt für Piwigo 16.5.0.

### Automatische Update-Erkennung auf Piwigo 16.5.0 · 04.12.2026

In einer temporären Kopie der Release-Testgalerie lief der Legacy-Stand `d218b73` mit der Paketversion `16.b`. Der lokale Erweiterungskatalog meldete den Rewrite `18174bc` als kompatible Revision der bestehenden Erweiterung 701. Nur für die Testarchive wurde im Plugin-Header `Version: auto` durch `16.b` bzw. `16.c` ersetzt. Der Katalog, die Antwort auf die Core-Versionsabfrage und der Paketdownload kamen über Loopback.

- Bei installierter Version `16.b` zeigte die Plugin-Update-Seite für die Katalogversionen `16.a` und `16.b` kein Angebot. Bei `16.c` meldete Piwigos Update-Prüfung (`pwg.extensions.checkUpdates`) ein verfügbares Update. Das serverseitig gerenderte Admin-HTML enthielt die installierte und die neue Version sowie die Installationsaktion mit der lokalen Revisions-ID.
- Die Prüfung allein löste keinen Paketdownload aus. Die anschließend ausdrücklich aufgerufene Installationsaktion lud genau ein Paket. Danach meldeten Plugin-Liste und Datenbank `16.c`. Der Rewrite war aktiv, die Update-Seite enthielt kein weiteres Angebot und die Update-Prüfung meldete kein ausstehendes Update.
- Einstellungen, Orte, Foto-GPS, Tags und Zuordnungen sowie die Hashes der vorhandenen Originalbilder entsprachen dem Ausgangsstand. Temporäre Kopie und Dienste wurden aufgeräumt. Lokales Protokoll: `logs/plugin-version-check.json`. Die Versionsbezeichnungen gelten ausschließlich für die Testpakete. Das endgültige Release-ZIP bleibt separat abzunehmen.

### Plugin-Update und Rückkehr zur Vorversion auf Piwigo 16.5.0 · 03.12.2026

Ausgangspunkt war der aktive Legacy-Stand `d218b73` (Branch `base/piwigo-16.b`). Eine temporäre Kopie des Webroots und des gestoppten MariaDB-Datenverzeichnisses der Release-Testgalerie erhielt zwei hierarchisch verknüpfte Orte sowie zwei zusätzliche Fotodatensätze, einen am Äquator und einen ohne GPS. Ein Loopback-Paketdienst lieferte Git-Archive der beiden Quellstände. Piwigos eigener Erweiterungsmanager (`pwg.extensions.update`) aktualisierte auf `07e4812` und spielte anschließend das Legacy-Paket wieder ein. Alle drei Stände meldeten das Plugin als aktiv. Die GPS-Schreib- und Tag-Sync-Methoden waren nur im Rewrite registriert.

| Verglichener Bestand | Vor Update | Nach Update | Nach Rückkehr |
| --- | ---: | ---: | ---: |
| Gespeicherte Plugin-Einstellungen (Konfigurationszeilen) | 2 | bytegleich | bytegleich |
| Gespeicherte Orte inkl. ID, Name, Koordinaten und Eltern-ID | 2 | identisch | identisch |
| Foto-IDs mit GPS-Werten einschließlich NULL | 14 | identisch | identisch |
| Native Piwigo-Tags / Foto-Tag-Zuordnungen | 8 / 29 | identisch | identisch |
| Vorhandene Originaldateien (SHA-256) | 12 | bytegleich | bytegleich |

**Dateibestand beim Versionswechsel.** Alle im Zielpaket enthaltenen Dateien entsprachen dem jeweiligen Archiv. Piwigo entpackt über den vorhandenen Ordner. Beim Update blieb die frühere Datei `include/ws_functions.inc.php` liegen, beim Zurückspielen des alten Pakets blieben 37 zusätzliche Dateien. Für eine dateigenaue Rückkehr wurde das Plugin deaktiviert, nur der Plugin-Ordner vollständig durch die gesicherte Vorversion ersetzt und das Plugin erneut aktiviert. Ergebnis: null zusätzliche Dateien, alle Datenvergleiche erneut bestanden. Eine Deinstallation würde die Löschroutine des Plugins aufrufen und ist kein Schritt dieser Rückkehr.

Beide Quellstände tragen `Version: auto`. Die Prüfung deckt den ausdrücklich ausgelösten lokalen Paketwechsel ab. Automatische Update-Erkennung und das spätere Veröffentlichungspaket bleiben separat abzunehmen. Temporäre Kopie und Testdaten entfernt, Prüfserver beendet. Lokales Protokoll: `logs/plugin-update-rollback.json`.

### Retry-After nach Abmeldung und erneuter Anmeldung · 03.12.2026

In der separaten Piwigo-16.5.0-Kopie pausierte derselbe Schreibjob bei Foto 2 mit HTTP 429 und bei Foto 3 mit HTTP 503. Bei jeder Pause meldete sich der Testadministrator über Piwigos Sitzungs-API ab. Piwigo bestätigte den Gaststatus und wies den Fortsetzungsversuch ab. Anschließend meldete sich dasselbe Konto mit leerem Cookie-Speicher an und erhielt einen neuen Sitzungstoken. Job-ID, Fortschritt, bisherige Zuordnungen und ursprünglicher Freigabezeitpunkt blieben erhalten. Je zwei verfrühte Fortsetzungsversuche lösten keine Anfrage an den lokalen Adressdienst aus.

Mit 429 und zehn Sekunden Wartezeit wurde das betroffene Foto nach 10,366 Sekunden erneut angefragt. Mit 503 und HTTP-Datum waren es 10,407 Sekunden bei einer Restfrist von 10,130 Sekunden. Die vier künstlichen Fotos erhielten jeweils ihre vier erwarteten Adress-Tags. Ein Wiederholungslauf verwendete vier Cache-Treffer und behielt die 16 Zuordnungen bei. Testdaten bereinigt und temporäre Dienste gestoppt. Lokales Protokoll unter `logs/release-retry-relogin.json`.

### Retry-After nach Neuladen der Tag-Sync-Seite · 03.12.2026

Chrome lud die Tag-Sync-Seite in der separaten Piwigo-16.5.0-Kopie während zweier Pausen desselben Schreibjobs neu. Bei 429 (Sekundenangabe) erschien wieder der Stand 1/4, bei 503 (HTTP-Datum) der Stand 2/4. Job-ID und Freigabezeitpunkt stimmten vor und nach jedem Neuladen überein. Ein Klick auf die gesperrte Fortsetzen-Schaltfläche löste keinen Arbeitsschritt aus. Die Schaltfläche wurde bei Fristablauf ohne weiteres Neuladen bedienbar.

Nach dem Klick auf Fortsetzen erhielt der lokale Adressdienst die nächste Anfrage für das jeweils wartende Foto. Bei 429 vergingen 7,230 Sekunden bei geforderten 6 Sekunden, bei 503 waren es 6,706 Sekunden bei einer Restfrist von 6,467 Sekunden. Die vier künstlichen Fotos hatten am Ende jeweils ihre vier erwarteten Adress-Tags. Ein Wiederholungslauf verwendete vier Cache-Treffer und beließ es bei 16 Zuordnungen. Testdaten bereinigt, temporäre Dienste gestoppt. Lokales Protokoll unter `logs/release-retry-reload.json`.

### Tag-Sync bei HTTP 429 und 503 auf Piwigo 16.5.0 · 03.12.2026

Der lokale Adressdienst beantwortete Foto 2 von 4 zunächst mit 429 und sechs Sekunden Retry-After, Foto 3 mit 503 und einer absoluten GMT-Frist. Jeweils zwei vorzeitige Fortsetzungsversuche behielten Job-ID, Fortschritt, Tag-Zuordnungen und Cache bei. Beim Dienst ging dabei keine Anfrage ein. Nach Freigabe wurde dasselbe Foto erneut angefragt. Die gemessenen Abstände betrugen 7,319 Sekunden bei geforderten 6 Sekunden und 6,532 Sekunden bei einer Restfrist von 6,307 Sekunden. Alle vier Fotos erhielten ihre vier erwarteten Tags. Ein weiterer Schreiblauf verwendete vier Cache-Treffer und behielt die 16 Zuordnungen bei.

Der erste Test einer zweistündigen 503-Frist deckte eine Kürzung auf eine Stunde auf. Der Schreibadapter übernimmt jetzt die vollständige Frist. Die JavaScript-Anzeige prüft lange Wartezeiten in vom Browser unterstützten Timer-Intervallen. Für die zweistündige Frist wurden der gespeicherte Freigabezeitpunkt und ein gesperrter Sofortversuch geprüft. Danach wurde dieser Testjob verworfen. Die kurzen Fristen wurden bis zur erfolgreichen Fortsetzung durchlaufen. Testdaten bereinigt, temporäre Dienste gestoppt. Lokales Protokoll unter `logs/release-retry-after.json` in der Release-Kopie.

### Tag-Sync mit 512 unterschiedlichen Positionen · 03.12.2026

Auf der separaten Piwigo-16.5.0-Kopie liefen zwei vollständige Schreibjobs mit 512 künstlichen Fotoeinträgen, einem gemeinsamen Test-JPEG und 512 verschiedenen GPS-Paaren. Gemessen wurde vom Jobstart bis zum Abschluss der letzten Webservice-Anfrage. Der ausschließlich lokale Adressdienst zählte Anfragen pro Position unabhängig vom Cache-Zähler des Plugins.

| Schreiblauf | Laufzeit | Pakete | Cache-Treffer | Adressabfragen |
| --- | ---: | ---: | ---: | ---: |
| Leerer Cache und erste Vergabe | 635,469 s | 512 | 0 von 512 | 512 |
| Wiederholung mit bestehenden Zuordnungen | 6,920 s | 52 | 512 von 512 | 0 |

Jede Position wurde genau einmal abgefragt. Vier korrekte Tags pro Foto ergaben 2.048 Zuordnungen zu 1.029 verschiedenen Tags. Der Wiederholungslauf erzeugte keine Duplikate. Bei Cache-Fehltreffern wartet der Sync pro Anfrage regulär 1,1 Sekunden. Die Laufzeit umfasst außerdem unterschiedliche Schreibarbeit und Paketanzahl. Beide gemessenen Jobs endeten ohne Warnungen, Fehler oder Timeouts. Ein vorangegangener, durch Windows-Speichermangel abgebrochener Versuch wurde bereinigt und von der Messung ausgeschlossen. Ursprüngliche Fotos, Alben und Tag-Zuordnungen wurden nach der Bereinigung abgeglichen. Lokales Messprotokoll in der Release-Kopie unter `logs/release-unique512.json`.

### Lasttest für den Tag-Sync auf Piwigo 16.5.0 · 03.12.2026

Zwei vollständige Schreibläufe über den lokalen Piwigo-Webservice verarbeiteten jeweils 30.016 synthetische Fotoeinträge in einem privaten Testalbum. Die Einträge verwendeten ein gemeinsames Test-JPEG und 32 gleichmäßig verteilte GPS-Positionen. Für jede Position lieferte ein lokaler Adressdienst Ort, Region, Land und Postleitzahl. Gemessen wurde vom Jobstart bis zum Abschluss des letzten Pakets, einschließlich Datenbankzugriffen und der regulären Wartezeit bei Adressabfragen. Anlage, Kontrolle und Bereinigung der Testdaten lagen außerhalb des Messintervalls.

| Schreiblauf | Laufzeit | Pakete | Cache-Treffer | Adressabfragen |
| --- | ---: | ---: | ---: | ---: |
| Leerer Adresscache, erste Tag-Vergabe | 614,801 s | 3.031 | 29.984 (99,89 %) | 32 |
| Gefüllter Cache, vorhandene Zuordnungen | 359,173 s | 3.002 | 30.016 (100 %) | 0 |

Beide Läufe endeten ohne Warnungen, Fehler oder HTTP-Timeouts. Die Datenbankprüfung bestätigte nach jedem Lauf vier richtige Tags pro Foto, insgesamt 120.064 Zuordnungen zu 69 verschiedenen Tags. Der zweite Lauf verwendete vorhandene Zuordnungen und Adressen. Beide Faktoren tragen zum Laufzeitunterschied bei. Das Szenario misst eine Bibliothek mit häufig wiederkehrenden Positionen. Die ursprünglichen Fotos, Alben, Tag-Einträge und Zuordnungen wurden nach der Bereinigung abgeglichen. Maschinenlesbares Protokoll in der Release-Kopie unter `logs/release-tags-30016.json`.

### Release-Abnahme für GPS und Adress-Tags auf Piwigo 16.5.0 · 03.12.2026

Geprüft wurde der Dateistand von `dad0b46` in der separaten Release-Kopie mit künstlichen JPEGs. Die Sammelaktion schrieb zwei Positionen am Äquator. Zwei weitere Fotos mit GPS in Piwigo beziehungsweise ausschließlich im Original blieben bytegleich. Die Einzelkorrektur im Fotoeditor wurde durch Rücklesen aus dem JPEG und der Datenbank bestätigt.

In Chrome wurden Präfix, Deutsch und vier Adressfelder gewählt. Tag Groups war deaktiviert und sein Plugin-Verzeichnis für den Prüflauf entfernt. Die Simulation bearbeitete drei Fotos und ließ Tag-Einträge, Zuordnungen und Herkunftsdaten unverändert. Der Schreiblauf erzeugte zwölf Adresszuordnungen zu acht verschiedenen Piwigo-Tags. Alle fünf manuellen Zuordnungen blieben erhalten. Ein weiterer Lauf änderte keine Zuordnung. Beide synthetischen Adressen kamen ausschließlich vom Loopback-Dienst. Testdaten bereinigt, Einstellungen und Plugin-Zustand wiederhergestellt, temporäre Dienste gestoppt. Lokales Protokoll unter `logs/release-gps-tag-sync.json` in der Release-Kopie.

### Release-Abnahme der vier Kartenbereiche auf Piwigo 16.5.0 · 03.12.2026

Die separate Release-Kopie verwendete den Plugin-Dateistand von `d01b1cd` (identischer Git-Dateibaum wie `dad0b46` in Draft-PR #18). Chrome öffnete die Kartenansicht als Gast und als regulärer Benutzer mit Gruppenfreigabe und Sichtbarkeitsstufe 8. In beiden Sitzungen wurden alle vier Bereiche über die Kartenlinks aufgerufen. Die Karte zeigte Marker, GPX-Linien und lokal bereitgestellte Kacheln. Die im Browser geladenen Testfotos stimmten in jeder Ansicht namentlich mit der erwarteten Auswahl überein.

| Bereich | Gast: Testfotos / GPX-Spuren | Angemeldeter Benutzer: Testfotos / GPX-Spuren |
| --- | ---: | ---: |
| Aktuelle Auswahl (Schnittmenge zweier Alben) | 1 / 1 | 2 / 2 |
| Aktuelles Album | 3 / 3 | 4 / 4 |
| Überalbum mit Unteralben | 5 / 5 | 7 / 7 |
| Alle sichtbaren Fotos | 6 / 7 | 8 / 9 |

Die Zahlen beziehen sich ausschließlich auf die künstlichen Testdaten. Ein Album enthielt nur eine Spur. Mehrfach zugeordnete Fotos wurden pro Bereich einmal geliefert. Fotos ohne GPS erhielten keinen Marker. Chrome bestätigte auch das Aus- und Einblenden der Spuren. Separate Abfragen der Foto- und GPX-Daten prüften direkte Benutzerfreigaben, Gruppenfreigaben und deren Entzug in derselben Sitzung. Fotos und Spuren gesperrter Alben blieben für unberechtigte Benutzer verborgen. Testkonten, Testgruppe, Alben und Testmedien wurden entfernt. Beide temporären Dienste wurden gestoppt. Lokales Zahlenprotokoll in der Release-Kopie unter `logs/browser-scopes16.json`.

### Verlustfreies GPS-Schreiben für die Olympus E-M1 · 03.12.2026

Der Schreibadapter bearbeitet das GPS-Verzeichnis eines unterstützten E-M1-JPEGs an seiner bestehenden Position. Vor der ersten Vergabe prüft er, ob die benötigten Bytes frei und mit null belegt sind. Eine unbekannte oder überlappende Struktur bricht den Schreibvorgang in der Arbeitskopie ab. Die Prüfung gilt für das Modell E-M1.

In der lokalen Upgrade-Kopie auf Piwigo 17.0.0beta1 erhielten zwei Kopien des E-M1-Kameraoriginals GPS über die Sammelaktion. Der Fotoeditor korrigierte die Position einer Kopie. Nach beiden Schritten waren alle 13.096 MakerNote-Bytes einschließlich der zuvor verlorenen 1.234 Bytes identisch zum Original. Der gesamte Dateiinhalt außerhalb des 114 Byte großen GPS-Bereichs, die Vorschauposition und die dekodierten Vorschaubildpixel stimmten ebenfalls überein. Ein unabhängiger EXIF-Leser bestätigte die neuen Koordinaten. Löschen und erneutes Setzen waren erfolgreich. Eine künstlich belegte Reserve am zweiten Foto führte zum Abbruch des gesamten Batchs. Beide Originale und die geprüften Datenbankwerte blieben dabei unverändert. Prüfprotokoll in der Upgrade-Kopie unter `logs/gps-olympus-lossless-result.json`.

### Bytebilanz der Olympus-E-M1-MakerNotes · 03.12.2026

Der Batch auf der Upgrade-Kopie reproduzierte dieselben Blockprüfsummen wie der vorherige Test. Eine von ExifTool unabhängige Auswertung verfolgte alle 305 numerischen TIFF-Einträge in sechs Olympus-Verzeichnissen einschließlich unbekannter Tag-IDs. Eintragsmenge, Datentypen und Elementzahlen blieben gleich. Bei den Nutzwerten änderte sich nur der bestätigte Vorschaudatenverweis (CameraSettings 0x0101). Die ursprünglichen Verzeichnisse und referenzierten Werte belegten 11.862 der 13.096 Bytes. Der neu gepackte Block belegt genau 11.862 Bytes. Die 71 von diesen Verzeichnissen nicht adressierten Zwischen- und Endbereiche umfassten exakt 1.234 Bytes, davon 852 Nullbytes und 382 Bytes ungleich null. Zusätzlich wurden zwei ungenutzte Bytes innerhalb der vier Byte breiten Wertefelder auf null gesetzt. Diese beiden zählen nicht zur Verkürzung. Die Bedeutung der nicht referenzierten Inhalte für herstellereigene Software ist unbekannt. Das Original wird daher nicht bytegetreu erhalten. Einzelbilanz mit relativen Offsets und Prüfsummen in der Upgrade-Kopie unter `logs/em1-makernote-byte-audit.json`.

### Olympus E-M1 mit original eingebetteter Kameravorschau · 03.12.2026

In der Upgrade-Kopie auf Piwigo 17.0.0beta1 wurden zwei Kopien eines öffentlichen E-M1-Beispiel-JPEGs von Photography Blog im Batch und eine davon anschließend im Fotoeditor mit neuen GPS-Koordinaten beschrieben. Das Ausgangsbild (4.608 × 3.456) enthielt eine Olympus-Vorschau von 1.920 × 1.440 Pixeln. Nach beiden Schreibwegen stimmten alle 565.503 Vorschaubytes und alle dekodierten Pixel mit dem Ausgangszustand überein. Beim Batch verkürzte sich der MakerNote-Block von 13.096 auf 11.862 Bytes. Unter den 135 dekodierten Feldern änderte sich nur die Dateiposition der Vorschau. Die Einzelkorrektur ließ den Block gegenüber dem Batch bytegleich. Die neuen GPS-Werte wurden jeweils unabhängig im Original gelesen. Quelle, Ausgangsprüfsumme und Ergebnisdaten stehen in der Upgrade-Kopie unter `logs/gps-olympus-camera-original-result.json`.

### Dekodierbare Vorschau im Olympus-E-1-Testbild · 03.12.2026

Zwei Kopien des E-1-Testmusters erhielten eine künstliche JPEG-Farbvorschau mit 64 × 48 Pixeln. Nach der GPS-Sammelaktion und nach der GPS-Korrektur im Fotoeditor wurde die Vorschau jeweils über den aktuellen Olympus-Verweis aus dem Original gelesen und vollständig dekodiert. Alle 1.253 JPEG-Bytes und alle dekodierten Pixel stimmten mit der Ausgangsvorschau überein. Beim Batch verkürzte sich der MakerNote-Block um 14 Bytes. Von 113 dekodierten Feldern änderte sich nur die Vorschauposition (7.116 auf 7.228). Bei der Einzelkorrektur blieb der gesamte MakerNote-Block bytegleich. Die neuen GPS-Werte wurden jeweils unabhängig im Original bestätigt. Ausschließlich in der Upgrade-Kopie geprüft, Testdaten bereinigt und Dienste gestoppt. Prüfprotokoll unter `logs/gps-olympus-preview-result.json`.

### Olympus-E-1-MakerNotes beim GPS-Schreiben · 03.12.2026

Zwei Kopien des lokalen Olympus-E-1-Test-JPEGs von ExifTool 13.55 erhielten in der Upgrade-Kopie auf Piwigo 17.0.0beta1 GPS per Batch. Bei beiden verkürzte sich der vollständige MakerNote-Block von 5.816 auf 5.802 Bytes. Alle 113 dekodierten Felder blieben lesbar. Einzig der Verweis auf die Vorschau wechselte von Byte 2.568 auf 7.228. An beiden Positionen wurde derselbe 26-Byte-Testplatzhalter gelesen. Eine echte Kameravorschau war im Muster nicht enthalten. Die anschließende GPS-Korrektur im Fotoeditor ließ den MakerNote-Block gegenüber dem Zustand nach dem Batch bytegenau erhalten. Die GPS-Werte wurden nach beiden Vorgängen unabhängig im JPEG bestätigt. Testdaten bereinigt, Dienste gestoppt. Prüfprotokoll in der Upgrade-Kopie unter `logs/gps-olympus-result.json`.

### Canon-MakerNotes beim GPS-Schreiben · 03.12.2026

In der lokalen Upgrade-Kopie auf Piwigo 17.0.0beta1 erhielten zwei Kopien des ExifTool-Test-JPEGs einer Canon EOS-1D Mark III per Sammelaktion GPS. Der Fotoeditor korrigierte die Position einer Kopie. Nach beiden Schreibwegen bestätigte ein unabhängiger EXIF-Leser die neuen Koordinaten. Der vollständige MakerNote-Block (6.962 Bytes, EXIF-Tag 0x927C) behielt seine SHA-256-Prüfsumme, auch ohne Normalisierung seiner internen Verweise. Alle 270 ausgelesenen Herstellerfelder stimmten mit dem Ausgangszustand überein. Testdaten bereinigt, Dienste gestoppt. Prüfprotokoll in der Upgrade-Kopie unter `logs/gps-canon-result.json`.

### Nikon-D70-MakerNotes beim GPS-Schreiben · 03.12.2026

Zwei künstliche JPEGs erhielten vor dem Test MakerNotes aus dem lokalen Nikon-D70-Testmuster von ExifTool 13.55. In der Upgrade-Kopie auf Piwigo 17.0.0beta1 schrieb die Sammelaktion GPS in beide Originale. Im Fotoeditor wurde eines anschließend korrigiert. Der vollständige EXIF-Eintrag 0x927C der vorbereiteten JPEGs (1.530 Bytes) hatte vor und nach beiden Schreibwegen dieselbe SHA-256-Prüfsumme. Auch die 72 dekodierten Herstellerfelder stimmten überein. Für den Vergleich wurde die Position des Vorschaubilds relativ zum MakerNote-Block ausgewertet. PHP bestätigte die jeweils erwarteten GPS-Werte aus dem Original. Die Testdaten wurden entfernt und die Dienste gestoppt. Prüfprotokoll in der Upgrade-Kopie unter `logs/gps-maker-result.json`.

### Bildqualität und Metadaten beim GPS-Schreiben · 03.12.2026

In der lokalen Upgrade-Kopie auf Piwigo 17.0.0beta1 erhielten zwei künstliche JPEG-Originale GPS über die Sammelaktion. Anschließend wurde die Position eines Originals im Fotoeditor korrigiert. PHP las nach beiden Schreibwegen die erwarteten GPS-Werte direkt aus den Dateien. Die SHA-256-Prüfsummen des JPEG-Bilddatenstroms und der vollständig dekodierten Pixel waren jeweils identisch mit dem Ausgangszustand. Alle 21 ausgelesenen EXIF-, IPTC- und XMP-Felder außerhalb von GPS behielten ihre Werte, einschließlich Aufnahmezeit mit Sekundenbruchteilen, Kameramodell, Orientierung und Bildunterschrift. Herstellerspezifische MakerNotes waren im Testmotiv nicht enthalten. Die Testdaten wurden entfernt und die Dienste gestoppt. Prüfprotokoll in der Upgrade-Kopie unter `logs/gps-quality-result.json`.

### GPS im JPEG-Original und Ortstext auf der Fotokarte · 03.12.2026

Ein gespeicherter Ort liefert einmalig Koordinaten für die ausgewählten Fotos. Der Batch-Manager überspringt Fotos mit Koordinaten in Piwigo oder im Original, auch am Äquator. Die Sammelaktion meldet geschriebene und übersprungene Fotos. Im Fotoeditor lässt sich eine bestehende Position ausdrücklich korrigieren oder löschen. Der Schreibadapter aktualisiert EXIF-GPS im lokalen JPEG-Original und danach Piwigos Koordinaten, Dateigröße und Prüfsumme. Es gibt keine zusätzliche Ortsbeziehung. Spätere Änderungen eines Orts betreffen künftige Vergaben.

Der Schreibvorgang erfordert ein beschreibbares lokales JPEG und ExifTool. Standard ist das Programm `exiftool` im Suchpfad des PHP-Prozesses. Alternativ akzeptiert `$conf['osm_exiftool']` in Piwigos lokaler Konfiguration den absoluten Programmpfad oder eine Argumentliste aus Perl-Interpreter und ExifTool-Skript. Das Lesen und Anzeigen bestehender Koordinaten benötigt diesen Schreibadapter nicht. Bei vorhandenen Adressdaten aus dem Tag-Sync zeigt die Fotoseite Stadtteil, Ort, Region und Land aus dem lokalen Adresscache. Der Seitenaufruf löst keine Adressabfrage aus.

Prüfprotokoll der Upgrade-Kopie auf Piwigo 17.0.0beta1 unter `logs/original-gps-result.json`. Zwei künstliche JPEGs erhielten GPS im Original. Zwei Kontrollfotos mit GPS in Piwigo beziehungsweise ausschließlich in der Datei behielten ihren Dateiinhalt bytegenau. Der Wiederholungslauf und das Verschieben des Orts änderten die Fotos nicht. Der Fotoeditor korrigierte die Position nach ausdrücklicher Auswahl und löschte sie beim separaten Löschvorgang. PHP las die Koordinaten unabhängig von ExifTool aus den Testdateien zurück.

### GPS-Wechsel per Sammelaktion mit gespeichertem Ort · 03.12.2026

Auf Piwigo 17.0.0beta1 in der Upgrade-Kopie ohne Tag Groups geprüft. Die Ortsverwaltung legte einen benannten Testort an. Das Sammelformular zeigte ihn zur Auswahl an. Ein Formularaufruf übernahm seine Koordinaten für zwei Fotos mit unterschiedlichen Ausgangsadressen und ein Foto ohne GPS. Der anschließende Tag-Sync entfernte je Foto drei, vier und null alte automatische Zuordnungen. Alle drei Fotos erhielten dieselben vier Piwigo-Tag-IDs für die neue Adresse. Zwei, eine und eine manuelle Zuordnung blieben erhalten, ebenso die Zuordnungen der Kontrollfotos. Ein Wiederholungslauf ließ die Tag-Einträge, Zuordnungen und Herkunftsdaten unverändert. Ort und Testdaten entfernt. Protokoll in der Upgrade-Kopie unter `logs/tag-sync17-batch-switch-result.json`.

### GPS-Wechsel ohne Tag-Sync zwischen Löschen und Setzen · 03.12.2026

In der lokalen Upgrade-Kopie auf Piwigo 17.0.0beta1 ohne Tag Groups geprüft. Nach dem Löschen im Fotoeditor waren beide GPS-Felder leer. Direkt nach dem Setzen der zweiten künstlichen Position galten noch die ursprünglichen Tag-Zuordnungen. Der erste anschließende Schreiblauf entfernte die drei automatisch zugeordneten Tags für Region, Land und Postleitzahl und verknüpfte alle vier Adressfelder der neuen Position über bereits vorhandene Piwigo-Tag-IDs. Der manuell gesetzte frühere Ortsname mit Sync-Präfix und ein weiteres manuelles Tag blieben am Foto. Die Kontrollfotos behielten ihre Zuordnungen. Der Wiederholungslauf ergab identische Tag-Einträge, Verknüpfungen und Herkunftsdaten. Testdaten bereinigt, Dienste gestoppt. Prüfprotokoll in der Upgrade-Kopie unter `logs/tag-sync17-direct-result.json`.

### Tag-Sync nach erneutem Setzen der GPS-Koordinaten · 02.12.2026

In der Upgrade-Kopie auf Piwigo 17.0.0beta1 ohne Tag Groups geprüft. Nach dem Löschen der Koordinaten im Fotoeditor und einem bereinigenden Schreiblauf erhielt dasselbe künstliche Foto über den GPS-Schreibadapter eine neue Position. Der nächste Schreiblauf ordnete Ort, Region, Land und Postleitzahl der neuen Testadresse jeweils genau einmal zu. Drei Piwigo-Tags entstanden neu. Für das unveränderte Land verwendete der Sync die ursprüngliche Tag-ID. Beide manuellen Zuordnungen am Foto blieben erhalten, darunter der manuell gesetzte, präfixierte frühere Ortsname. Ein weiterer Schreiblauf ließ Tag-Einträge, Fotozuordnungen und gespeicherte Herkunft identisch. Die Testdaten wurden entfernt. Prüfprotokoll in der Upgrade-Kopie unter `logs/tag-sync17-reset-result.json`.

### GPS-Schreibadapter im Fotoeditor und Batch-Manager · 02.12.2026

- Fotoeditor, Sammelbearbeitung und Einzelmodus verwenden dieselbe serverseitige Validierung und Speicherung. Der Einzelmodus nutzt Piwigos Speicher-Hook und zeigt den GPS-Status separat an. Zwei leere Felder oder der Löschen-Knopf im Fotoeditor entfernen beide Koordinaten. `0, 0` bleibt als Position gültig.
- Der Adapter prüft pro Vorgang Administratorsitzung, POST, Sitzungstoken, Albumfreigaben und Sichtbarkeitsstufe. Eine gemischte Sammelauswahl mit einem gesperrten Foto wird vollständig abgewiesen. Fotos ohne Albumzuordnung können Administratoren innerhalb ihrer Sichtbarkeitsstufe bearbeiten.
- Der GPS-Schreib-Hook am allgemeinen Piwigo-Metadatenaufruf wurde entfernt. Der Community-Batch-Manager bietet keine GPS-Schreibaktion mehr. Bestehende Koordinaten und Orts-Presets benötigen keine Migration.
- Lokal geprüft auf Piwigo 16.5.0, PHP 8.3.37 und MariaDB 11.4.10. Fotoeditor und Sammelbearbeitung setzten und löschten Koordinaten in der Datenbank. Chrome bestätigte im Einzelmodus das Speichern pro Foto und für alle Fotos, die Rückmeldung bei ungültigen Werten sowie den anschließenden erneuten Speicherversuch. Die vier Geo-CLI-Tests waren erfolgreich. Details in [R1-API-ADAPTER.md](R1-API-ADAPTER.md).

### Adress-Tags nach dem Löschen von GPS · 02.12.2026

- Der nächste Tag-Sync berücksichtigt Fotos im gewählten Albumbereich, wenn beide GPS-Felder leer sind und automatische Foto-Tag-Zuordnungen gespeichert sind. Der Schreiblauf entfernt diese Zuordnungen für alle Präfixe. Manuelle Zuordnungen, Piwigos Tag-Einträge selbst und Fotos mit nur einer fehlenden Koordinate bleiben erhalten.
- Die Simulation zeigt den Bereinigungszähler und lässt Foto-Tags und Herkunftsdaten unverändert. Bereinigte Fotos brauchen keine Adressabfrage. Wenn für den Bereinigungslauf EXIF-Nachlesen aktiviert ist, hat die Bereinigung Vorrang. Ein späterer Lauf mit ausdrücklich aktiviertem EXIF-Nachlesen kann GPS-Daten aus dem Original erneut übernehmen.
- Lokal in der Upgrade-Kopie auf Piwigo 17.0.0beta1 ohne Tag Groups geprüft. Nach Löschen im Fotoeditor entfernte der Schreiblauf sieben automatische Zuordnungen aus zwei Präfixen. Vier weitere Zuordnungen wurden in einem getrennten Lauf für ein anderes Album entfernt. Fünf manuelle Zuordnungen sowie Tags von Fotos mit GPS oder mit einer nur teilweise fehlenden Position blieben erhalten. Ein Wiederholungslauf blieb unverändert. Die Testdaten wurden entfernt und die Dienste gestoppt. Prüfprotokoll unter `C:\Projekte\Piwigo\OSM-Testgalerie-Upgrade17\logs\tag-sync17-clear-result.json`.

### Adresswechsel beim Tag-Sync · 02.12.2026

- Schema 2 führt `osm_sync_owned_tags` für die vom Tag-Sync neu angelegten Foto-Tag-Zuordnungen ein. Bei einer erfolgreichen Adressabfrage mit ausgewählten Werten ersetzt der Schreiblauf veraltete eigene Zuordnungen für das aktuelle Präfix. Piwigos Tag-Einträge selbst bleiben verfügbar. Zusätzliche manuelle Tags und bereits vor dem Lauf vorhandene passende Zuordnungen bleiben erhalten. Bestehende Tags älterer Versionen werden mangels Herkunftsnachweis nicht automatisch übernommen. Piwigo speichert für dieselbe Kombination aus Foto und Tag eine einzige Zuordnung, sodass die manuelle Wiederzuweisung eines bereits verwalteten Tags zwischen zwei Läufen nicht getrennt erkennbar ist.
- „Adressdaten für diesen Lauf neu abrufen“ umgeht den Cache für einen Auftrag. Damit lassen sich Änderungen beim Adressdienst auch bei gleichbleibenden Koordinaten verarbeiten. Die Simulation kann den Cache aktualisieren. Sie ändert weder Foto-Tag-Zuordnungen noch deren Herkunft. Fehlgeschlagene oder vollständig unbrauchbare Adressabfragen lassen vorhandene Zuordnungen stehen.
- Geprüft in der lokalen Upgrade-Kopie auf Piwigo 17.0.0beta1 in Chrome mit künstlichen Adressdaten und ohne Tag Groups. Migration von Schema 1 auf 2 erfolgreich. Der Adresswechsel entfernte drei veraltete automatische Zuordnungen, ergänzte vier neue und erhielt fünf manuelle Zuordnungen, darunter einen manuell zugewiesenen früheren Orts-Tag. Piwigos Foto-API bestätigte die Ergebnisse. Das Löschen von Testfotos und Tags entfernte die jeweiligen Herkunftseinträge. Die Testdaten wurden entfernt und die Dienste der Kopie gestoppt.

### Wiederholter Tag-Sync ohne Tag Groups · 02.12.2026

- Zwei aufeinanderfolgende Schreibläufe in Chrome auf der lokalen Upgrade-Kopie mit Piwigo 17.0.0beta1. Tag Groups war deaktiviert und lag während beider Läufe außerhalb des Plugin-Verzeichnisses. Nur der lokale Dienst erhielt künstliche Koordinaten.
- Der erste Lauf setzte zwölf Zuordnungen für drei GPS-Fotos und verwendete einen bereits vorhandenen, manuell zugewiesenen Präfix-Tag unter derselben ID. Vier zusätzliche manuelle Zuordnungen, darunter eine mit demselben Präfix, blieben erhalten. Zwei weitere manuelle Zuordnungen wurden zwischen den Läufen ergänzt.
- Der zweite Auftrag hatte eine eigene ID und verarbeitete alle drei GPS-Fotos aus dem Cache. Die gesamte Tag-Tabelle und alle Foto-Tag-Zuordnungen stimmten unmittelbar vor und nach ihm exakt überein. Alle sechs zusätzlichen manuellen Zuordnungen blieben erhalten. Weder Tag-Namen noch Foto-Tag-Paare wurden doppelt angelegt. Piwigos Foto-API bestätigte die Zuordnungen.
- Kein Codeänderungsbedarf. Die Testdaten wurden entfernt, der Ausgangszustand der Kopie wurde wiederhergestellt und ihre Dienste wurden gestoppt. Das Prüfprotokoll liegt unter `C:\Projekte\Piwigo\OSM-Testgalerie-Upgrade17\logs\tag-sync17-rerun-result.json`.

### Tag-Sync mit Piwigos eigenen Tags · 02.12.2026

- Tag-Sync verwendet Piwigos eingebaute Funktionen zum Anlegen und Zuordnen von Tags. Der vollständige Name behält das Format `Präfix:Adresswert`. Die gespeicherte Präfix-Einstellung und vorhandene Tags brauchen keine Migration. Die Oberfläche bezeichnet das Feld als „Tag-Präfix“ und zeigt ein Beispiel für den vollständigen Namen.
- In der lokalen Upgrade-Kopie auf Piwigo 17.0.0beta1 wurde Tag Groups deaktiviert und vorübergehend aus dem Plugin-Verzeichnis verschoben. In Chrome blieben Präfix, Sprache und Feldauswahl nach erneutem Laden erhalten. Die Simulation schrieb keine Tags. Der Schreiblauf erzeugte zwölf normale Piwigo-Tag-Zuordnungen. Piwigos Foto-API bestätigte die vollständigen Namen. Ein vorher mit aktivem Tag Groups erstellter Präfix-Tag wurde unter derselben ID wiederverwendet.
- Zwei künstliche Adressen je Sprache kamen ausschließlich vom lokalen Dienst. Der Schreiblauf übernahm drei Adressen aus dem Cache. Die Testdaten wurden entfernt, die bisherigen Einstellungen und der Aktivierungszustand von Tag Groups wiederhergestellt und die Upgrade-Kopie gestoppt. Das Prüfprotokoll liegt unter `C:\Projekte\Piwigo\OSM-Testgalerie-Upgrade17\logs\tag-sync17-native-result.json`.

### Tag-Sync in der Upgrade-Kopie auf 17.0.0beta1 · 02.12.2026

- Der laufende Rewrite entsprach dem lokalen Checkout. In der Upgrade-Kopie war Tag Groups aktiv. Deutsch wurde für den Test zusätzlich zur bestehenden Sprache Englisch aktiviert. Der Adressdienst lief auf Loopback und akzeptierte ausschließlich die zwei künstlichen Koordinatenpaare und die beiden Testsprachen.
- In Chrome wurden Präfix, Deutsch, Testalbum sowie Ort, Region, Land und Postleitzahl gespeichert. Nach erneutem Laden stimmten alle Einstellungen. Die Simulation bearbeitete drei GPS-Fotos. Zwei Adressabfragen und ein Cache-Treffer lieferten drei Treffer, während Tag-Tabelle und Fotozuordnungen unverändert blieben.
- Der Schreiblauf übernahm die drei Adressen aus dem Cache und schrieb genau zwölf präfixierte Foto-Tag-Zuordnungen. Nicht ausgewählte Felder, ein Foto ohne GPS und ein Foto außerhalb des Testalbums blieben außen vor. Eine anschließende Simulation auf Englisch löste zwei neue lokale Abfragen mit `en-UK` aus. Die deutschen Tags und alle GPS-Werte blieben erhalten.
- Testfotos, Alben, Tags, die vorübergehende Sprachaktivierung und Tag-Sync-Auftragsdaten wurden entfernt. Die vorherigen Einstellungen sind wiederhergestellt und die Upgrade-Kopie ist gestoppt. Es waren keine Codeänderungen nötig. Das Prüfprotokoll liegt unter `C:\Projekte\Piwigo\OSM-Testgalerie-Upgrade17\logs\tag-sync17-result.json`.

### Übersichtskarte nach dem Upgrade auf 17.0.0beta1 · 02.12.2026

- Die vier Bereiche „Aktuelle Auswahl“, „Aktuelles Album“, „Überalbum“ und „Alle sichtbaren Fotos“ lieferten in der Upgrade-Kopie die erwarteten Fotomarker und GPX-Geometrien. Die Testdaten umfassten zehn künstliche Fotodatensätze, zehn GPX-Dateien und sieben Alben. Die Schnittmenge zweier Unteralben unterschied sich vom einzelnen Album. Überalbum und Gesamtbereich enthielten zusätzliche Einträge. Mehrfach zugeordnete Dateien erschienen einmal.
- Gäste sowie zwei Konten mit direkter oder gruppenbasierter Albumfreigabe erhielten die jeweils erwarteten Ergebnisse. Die Prüfung deckte private Alben, direkte Kartenabrufe eines gesperrten Albums, die Foto-Sichtbarkeitsstufe, Kartenausschnitt und mehrseitiges GPX-Nachladen ab. Beide Antwortarten wurden privat und ohne Zwischenspeicherung ausgeliefert.
- Die Beta behielt nach dem Entzug einer Albumfreigabe per Piwigo-API zeitweise einen veralteten Berechtigungscache. Der Rewrite verwendet für Fotomarker, GPX und Kartenausschnittsgrenzen den aktuellen Albumzugriff. Für explizite Kartenaufrufe wird die Rechteprüfung vor dem Aufbau der Piwigo-Auswahl aktualisiert. Tests bestätigten den direkten und gruppenbasierten Berechtigungsentzug in unveränderten Sitzungen.
- Chrome zeigte alle vier Ansichten jeweils als Gast und als Nutzer mit Gruppenfreigabe. Fotomarker, GPX-Linien, deren Schalter und ein Album mit einer GPX-Spur ohne Fotos wurden mit lokalen Kacheln geprüft. Künstliche Daten und Vorschaubilder sind entfernt, die Upgrade-Kopie ist gestoppt. Das Prüfprotokoll liegt unter `C:\Projekte\Piwigo\OSM-Testgalerie-Upgrade17\logs\overview17-result.json`.

### Upgrade einer Galeriekopie von 16.5.0 auf 17.0.0beta1 · 02.12.2026

- Die lokale Piwigo-16.5.0-Galerie wurde lesend kopiert. Die Kopie lief mit dem lokalen Rewrite aus PR #8 auf Port 18769 und mit eigener MariaDB 11.4.10 auf Port 13318. Sie enthielt zwölf Fotos mit GPS-Daten und keine gespeicherten Orte. In der 16er-Kopie kamen zwei künstliche Fotofälle mit `0, 0` und ohne GPS sowie zwei über die Plugin-Verwaltung angelegte Orte hinzu.
- Nach dem Wechsel auf das offizielle Beta-Paket meldete `upgrade.php`, dass die Datenbankstruktur aktuell sei, und setzte die Datenbankversion auf 17. Die Migrationen 182 und 183 wurden über `upgrade_feed.php` angewendet. Der Folgeabruf meldete null offene Migrationen. Der Rewrite blieb aktiv.
- Alle 14 GPS-Datensätze, 24 Albumzuordnungen und beide Ortsdatensätze stimmten vor und nach dem Upgrade exakt überein. Verglichen wurden auch die Orts-IDs, Namensbytes, Koordinaten und Elternreferenzen. Die Orte waren in der Verwaltung und als Vorgaben in der Sammelbearbeitung verfügbar. Fotoansicht und Albumkarte lieferten die geprüften GPS-Marker. Das Foto ohne GPS erschien ohne Marker.
- Die vier künstlichen Einträge wurden aus der Kopie entfernt und die beiden Kopie-Dienste gestoppt. Danach entsprachen die verbleibenden GPS-Werte, Albumzuordnungen und Orte wieder dem lesend abgeglichenen Original auf Piwigo 16.5.0. Für die stabile Piwigo-17-Version steht der Upgrade-Test noch aus.

### GPS-Schreibadapter mit Piwigo 17.0.0beta1 · 02.12.2026

- Separater lokaler Neuaufbau unter `C:\Projekte\Piwigo\OSM-Testgalerie17` mit PHP 8.3.37 und eigener MariaDB 11.4.10. Web-Port 18768 und Datenbank-Port 13317 waren auf Loopback beschränkt. Der Rewrite-Stand wurde aus dem lokalen Checkout übernommen.
- Speichern, Löschen und Berechtigungen wurden im Fotoeditor und in beiden Batch-Modi geprüft. Die Rollen- und Rechtefälle umfassten Gäste, normale Konten, gültige Administrator-API-Schlüssel, private Alben, einen Berechtigungsentzug in derselben Sitzung und die Foto-Sichtbarkeitsstufe. Eine gemischte Sammelauswahl mit gesperrtem Foto blieb vollständig unverändert.
- Die Vorlage für Orts-Presets in der Sammelbearbeitung löst keine Smarty-Deprecation mehr aus. Chrome bestätigte die Bedienelemente in allen drei Modi, einschließlich Orts-Preset. Die vier Geo-CLI-Tests waren erfolgreich. Die Testdaten wurden entfernt und die beiden Beta-Dienste gestoppt. Prüfdetails und verbleibende Grenzen stehen in [R1-API-ADAPTER.md](R1-API-ADAPTER.md).

### GPX-Spuren in der Übersicht · 02.12.2026

- GPX-Tracks und GPX-Routen werden als umschaltbare Linien in der Übersicht und im Albumkartenbanner dargestellt. Die Karte kann auch Alben ohne GPS-Fotos anzeigen. Track-Segmente bleiben einzeln. Der Kartenausschnitt berücksichtigt die geladenen Spuren, solange der Betrachter die Karte noch nicht verschoben oder gezoomt hat.
- Der lesende JSON-Abruf verwendet dieselben vier Bereiche und dieselben Piwigo-Berechtigungen wie die Fotomarker. Albumfreigabe und Sichtbarkeitsstufe werden bei jedem Abruf geprüft. Mehrfach zugeordnete Spuren erscheinen einmal. Die Antwort enthält geometrische Daten und angezeigte Namen. Sie wird privat und ohne Zwischenspeicherung ausgeliefert.
- Die Übersicht liest lokale GPX-Dateien aus den Medienverzeichnissen. Unterstützt werden Dateien bis 2 MiB und 20.000 Punkte. Unlesbare, fehlerhafte oder größere Dateien werden übersprungen und in der Karte gemeldet. Die Dateien werden in Paketen von bis zu vier Einträgen verarbeitet.
- Lokal mit neun künstlichen GPX-Dateien und einem künstlichen GPS-Foto geprüft. Die vier Bereiche lieferten für Gast, freigeschaltetes Konto und Administrator jeweils die erwarteten Spuren. Geprüft wurden zwei private Alben mit unterschiedlichen Freigaben, eine höhere Sichtbarkeitsstufe, ein Berechtigungsentzug in derselben Sitzung, eine Mehrfachzuordnung und direkte Abrufe über gesperrte Alben.
- Chrome zeigte getrennte Segmente, eine GPX-Karte ohne GPS-Fotos, das Ein- und Ausblenden der Spuren, die Fehlermeldung zu einer defekten Datei und die gemeinsame Darstellung mit Fotomarkern. Die Kacheln kamen aus einer lokalen Testdatei. Testdateien, Testalben und Testkonto wurden entfernt.

### Karteneinstellungen in der Verwaltung · 02.12.2026

- Der Tab „Karteneinstellungen“ bündelt die Optionen für Fotokarte, Übersicht und Kachelanbieter. Die Fotokarte hat Einstellungen für Sichtbarkeit, Überschrift, Höhe, Startzoom, Koordinaten und den Link zur Übersicht. Übersicht und Galeriemenü teilen sich die Einstellung für Menülink und Beschriftung.
- Der Albumkartenbanner kann für alle Alben mit GPS-Fotos, nur für ausgewählte Alben oder gar nicht angezeigt werden. Die Auswahl bleibt beim Wechsel des Modus gespeichert. Bestehende Installationen übernehmen den zuvor wirksamen Bannermodus und Menüeintrag, bis sie einen neuen Wert speichern.
- Die Anbieterliste und die öffentlichen Karten verwenden denselben Kachelkatalog. Eigene HTTP- und HTTPS-Vorlagen benötigen Koordinatenplatzhalter und einen Quellenhinweis. Einstellungen für GPX- und Batch-Karten stehen unter „Weitere Kartenwerkzeuge“. Die Verwaltung bewahrt vorhandene Werte älterer Optionen in `osm_conf`. Der Umbau benötigt keine Datenbankmigration.
- Lokal mit Chrome geprüft. Das responsive Formular klappte die passenden Zusatzfelder auf und ließ sich speichern. Die Fotokarte übernahm Höhe, Startzoom, Anbieter und Kacheln vom lokalen Testdienst. Die drei Bannermodi sowie die Foto- und Menüschalter wurden in der Galerie geprüft. Ungültige URL- und Albumeingaben wurden abgewiesen. Die ursprünglichen lokalen Einstellungen wurden bytegenau wiederhergestellt.

### Neue öffentliche Kartenoberfläche · 02.12.2026

- Fotostandort, Übersicht und Albumkartenbanner verwenden dieselbe Kartenoberfläche und denselben konfigurierten Kachelanbieter. Die Fotokarte liest die bereits von Piwigo freigegebenen Fotodaten, setzt den Marker direkt und verlinkt intern zur Karte des Albums oder zur Gesamtansicht. Die Einstellung für den Fotokartenlink steuert diesen Einstieg.
- Galerie-Menü und Albumaktionen verlinken auf die Übersicht. Die vier alten Plugin-Kartenadressen leiten zum passenden Bereich der Übersicht weiter. Die bisherigen eingebetteten Karten sind durch die neue Navigation und den Albumkartenbanner ersetzt. Wenn noch keine Bannerliste gespeichert ist, gilt die vorhandene Einstellung für Albumkarten als Vorgabe.
- Lokal auf Piwigo 16.5.0 mit Chrome und ausschließlich lokalen Testkacheln geprüft. Fotokarte, Marker und Kacheln waren bei 1.280 und 390 Pixeln Fensterbreite sichtbar. Der Fotolink führte zur Albumkarte, der Menülink zur Gesamtansicht. Geprüft wurden außerdem die vier Kartenbereiche, alle vier alten Kartenadressen, das Albumkartenbanner, gültiger Breitengrad null und die Fotoseite ohne GPS. PHP-Syntaxprüfung, JavaScript-Syntaxprüfung und die bestehenden vier PHP-Tests waren erfolgreich.
- Die laufende Testgalerie enthält diesen Stand. Temporäre Fotodatensätze wurden entfernt. Die separate GPX-Ansicht bleibt im Code erreichbar.

### Marker nach Kartenausschnitt · 02.12.2026

- Die Übersicht und der schmale Albumkartenbanner laden Marker nach dem Öffnen, Verschieben oder Zoomen. Das HTML enthält die Startgrenzen und die Kartenkonfiguration. Der lesende JSON-Abruf prüft den Ausschnitt und verwendet bei jeder Anfrage den aktuellen Piwigo-Kontext. Pro Antwort werden bis zu 1.000 Marker angezeigt. In dichten Ausschnitten können weitere Marker über die Schaltfläche geladen werden. Beim Wechsel des Ausschnitts werden überholte Anfragen abgebrochen und ihre Antworten verworfen.
- Lokaler Test mit Piwigo 16.5.0, PHP 8.3.37, MariaDB 11.4.10 und Chrome 158. 37.104 künstliche Fotoeinträge verteilten sich auf aktuelle Auswahl, Album, Überalbum und weitere Alben. Davon waren 36.000 Fotos öffentlich, 1.000 Fotos auf zwei private Alben verteilt, 100 Fotos nur mit erhöhter Sichtbarkeitsstufe zugänglich und vier Fotos ohne GPS.
- Im Browser starteten alle vier Kartenbereiche mit höchstens 1.000 Markern und rund 21 kB HTML. Im selben engen Kartenausschnitt erschienen für den Gast zwei Marker in der Auswahl, einer im Album, drei im Überalbum und vier unter allen sichtbaren Fotos. Ein dichter Ausschnitt lieferte 1.501 Marker in zwei Antworten mit 1.000 und 501 Markern ohne Doppelungen. Fotolink, Albumkartenbanner, leerer Ausschnitt, Datumsgrenze und veraltete Antworten bei schnellen Kartenwechseln wurden ebenfalls geprüft.
- Die vier Ausschnittsabfragen wurden als Gast, als Benutzer mit Zugriff auf eines der zwei privaten Alben und als Administrator geprüft. Direkte Kartenabrufe über gesperrte Alben lieferten keine Marker. Nach Entzug der Freigabe und Neuberechnung der Piwigo-Berechtigungen verschwand der private Marker bei der nächsten Anfrage derselben Sitzung. Die JSON-Antworten sind für private Sitzungen gekennzeichnet und werden nicht zwischengespeichert.
- Syntaxprüfung und die bestehenden vier PHP-Tests waren erfolgreich. Testfotos, Alben, temporäres Konto, Kartenkacheldienst und Testdateien wurden lokal aufgeräumt. Die Testgalerie enthält nach der Wiederaufnahme die geprüfte Plugin-Kopie. Für die vom unterbrochenen Lauf überschriebenen Kartenoptionen wurden die Plugin-Standardwerte wiederhergestellt.

### Leistung der Übersichtskarte · 02.12.2026

Chrome 158 auf der lokalen Piwigo-16.5.0-Galerie mit PHP 8.3.37 und MariaDB 11.4.10. Die künstliche Bibliothek enthielt 31.104 Fotoeinträge auf einem lokalen Test-JPEG. Darunter waren 1.000 Fotos in einem privaten Album, 100 Fotos mit erhöhter Sichtbarkeitsstufe und vier Fotos ohne GPS. 250 sichtbare Fotos waren zusätzlich dem privaten Album zugeordnet. Die Gastansichten lieferten die erwarteten Markerzahlen ohne Doppelungen. Ein Klick auf einen Einzelmarker öffnete das Popup mit Fototitel und Link.

Je Bereich eine Aufwärmnavigation und drei gemessene Browseraufrufe. Die Zeit reicht von der Navigation bis zu sichtbaren Markern und einer geladenen lokalen Kachel. Angegeben sind die Mediane. Die Bytezahl bezeichnet die unkomprimierte HTML-Antwort einschließlich der Kartendaten. Kacheln und andere separate Dateien sind darin nicht enthalten.

| Bereich | Marker | Karte sichtbar vorher → nachher | HTML vorher → nachher (Bytes) | Längste Browseraufgabe vorher → nachher |
| --- | ---: | ---: | ---: | ---: |
| Aktuelle Auswahl | 12.000 | 3.625 → 2.316 ms | 2.911.460 → 1.540.451 | 644 → 81 ms |
| Aktuelles Album | 6.000 | 6.783 → 1.377 ms | 1.463.584 → 780.807 | 392 → 62 ms |
| Überalbum mit Unteralben | 18.000 | 7.907 → 2.578 ms | 4.367.093 → 2.300.087 | 711 → 99 ms |
| Alle sichtbaren Fotos | 30.000 | 9.539 → 3.823 ms | 7.278.351 → 3.819.348 | 1.711 → 122 ms |

- Die Übersicht enthält jetzt kompaktes JSON. Leaflet gruppiert die Marker in zeitlich begrenzten Arbeitsschritten und erstellt das Popup erst beim Öffnen. Die Albumabfrage nutzt die eindeutige Foto-Album-Zuordnung. Bei anderen Albumumfängen werden die sichtbaren Zuordnungen zusammengefasst, bevor die Fotodaten geladen werden. Die Auswahl begrenzt große ID-Listen und filtert die Fotos über ihre ID vor der Gruppierung. Sichtbarkeitsprüfungen und zugängliche Fotolinks bleiben Teil der Abfrage.
- Die lokale Zeit bis zur ersten Serverantwort schwankte. Bei 30.000 Markern dauerte der Nachtest insgesamt 3.767 bis 8.771 ms. Von der ersten Antwort bis zur sichtbaren Karte lag der Median in diesem Bereich bei 2.053 ms vorher und 1.983 ms nachher. Im Überalbum stieg diese Teilzeit von 924 auf 1.171 ms, während die längste Browseraufgabe deutlich kürzer wurde. Diese Messung beschreibt den Stand vor dem Laden nach Kartenausschnitt.
- PHP-Syntaxprüfung, JavaScript-Syntaxprüfung und die vier vorhandenen PHP-Tests waren erfolgreich. Die Testalben und Fotoeinträge, das Test-JPEG sowie die temporären Dateien wurden entfernt. Galerie-Konfiguration und Plugin-Dateien der Testgalerie wurden zurückgesetzt. Die temporären Dienste wurden beendet.

### Lokale Abnahme von EXIF, Fotokarte und Schlagworten

- Paket auf `rewrite/gps-photo-workflow`, Ausgangscommit `3d575abdc8a23fb6a66708f84bc2ae6db6c11278` aus [#17](https://github.com/lfflr/piwigo-openstreetmap/pull/17), der auf [#8](https://github.com/lfflr/piwigo-openstreetmap/pull/8) basiert. Der Upload übernimmt Piwigos GPS-EXIF-Import und ergänzt bei fehlenden Koordinaten einen lokalen GPS-Nachleseschritt. Der Admin-Paketlauf liest auf Wunsch fehlende GPS-Daten alter Originale nach. Die Fotokarte verwendet das Piwigo-Ereignis `loc_end_picture` und übernimmt vorhandene Kartenoptionen. Keine neue Datenbankmigration.
- Lokal mit Piwigo 16.5.0, PHP 8.3.37 und MariaDB 11.4.10 geprüft. JPEG-Dateien mit echten GPS-EXIF-Feldern und eine Datei ohne GPS wurden hochgeladen. Bei der ersten Datei wurde Breitengrad 0 gespeichert und als Marker in der Fotoseite ausgegeben. Bei der zweiten wurde der historische Zustand durch leere GPS-Spalten simuliert. Der Paketlauf las GPS aus dem unveränderten Original nach und die Fotoseite gab danach den Marker an der erwarteten Position aus. Das Foto ohne GPS behielt leere Koordinaten und erhielt keinen Marker oder Adress-Tag.
- In Chrome mit dem Theme Modus waren Karte, lokale Testkacheln und Marker bei `0, 13.5` sowie nach dem Batch bei `52.5, 13` sichtbar. Das alte Foto vor dem Batch und die Kontrolle ohne GPS zeigten kein Kartenpanel.
- Im Tags-Tab wurden Präfix, Englisch als Adresssprache sowie Ort, Region, Land und Postleitzahl ausgewählt, gespeichert und nach erneutem Laden geprüft. Die Simulation bearbeitete drei Fotos, fand zwei Positionen und meldete eine Warnung für das Foto ohne GPS. Sie schrieb weder GPS noch Tags. Der Schreiblauf setzte die vier separaten präfixierten Tags pro GPS-Foto und verwendete beide Antworten aus dem Cache. Die Adresseingaben und die Kacheln kamen von lokalen Testdiensten.
- In Smart Pocket bei 390 × 844 Pixeln waren beide GPS-Marker und die lokalen Kacheln sichtbar. Das GPS-lose Foto blieb ohne Karte. Smart Pocket bietet keinen Platzhalter für die Fotokarte und erzeugt auf den Fotoseiten einen JavaScript-Syntaxfehler im eigenen Footer. Das Plugin bindet die mobile Fotokarte an den Bildinhalt, initialisiert sie separat und passt sie an die tatsächliche Containergröße an. Die Albumübersicht lädt ihre Kacheln auch in Smart Pocket.
- PHP 8.3.37 prüfte die Syntax von 87 Dateien. `GeoSmokeTest`, `GeoExtendedTest` (38 Assertions), `GeoWriteInputTest` (19 Assertions) und `GeoApiAdapterTest` waren erfolgreich. Der vorhandene JavaScript-Prüflauf für Anhalten, Fortsetzen und Zurücksetzen war ebenfalls erfolgreich.
- Die Abnahme lief in der lokalen Testgalerie auf `127.0.0.1:18767`. Testalben, Fotos, Tags und Orts-Preset wurden entfernt, die temporäre Konfiguration zurückgesetzt und der Server beendet. Der erste Lauf hat das lokale Protokoll `logs/gps-workflow-test.log` neu geschrieben.

### Übersichtskarte und schmale Albumkarte

- Die Kartenaktion erscheint auf der Fotoübersicht. `selection` verwendet die von Piwigo aufgelöste aktuelle Auswahl einschließlich weiterer Seiten. `album` zeigt direkt zugeordnete Fotos. `parent` umfasst das Überalbum und seine Unteralben. `all` berücksichtigt sämtliche sichtbaren Albumzuordnungen. Die Albumansicht und die Suche können dadurch bewusst unterschiedliche Marker liefern.
- Jede Kartenabfrage berücksichtigt die für den Betrachter freigegebenen Alben und die Sichtbarkeitsstufe des Fotos. Mehrfach zugeordnete Fotos erscheinen einmal, und der Link im Marker führt in ein zugängliches Album. Geprüft mit Gast und Administrator, einem privaten Album, einem separat geschützten Foto und mehrfachen Zuordnungen. In Chrome öffnete die Kartenaktion die erwartete Auswahl. Lokale Kacheln und der Fotolink am Marker wurden geladen.
- Unter der Kartenkonfiguration lassen sich einzelne Alben für die schmale Karte auswählen. Die Auswahl wird in `osm_conf.category_description.banner_albums` gespeichert. Der Banner verlinkt auf die große Kartenansicht des Albums. Geprüft wurden Speichern und Wiederladen der Auswahl, Kacheln im schmalen Banner und das Ausbleiben des Banners im Nachbaralbum.
- Die Karten übernehmen den konfigurierten Kachelanbieter, einschließlich eigener URL-Vorlage. Die Browserprüfung verwendete die eigene URL-Vorlage mit Loopback-Kacheln. Einen künstlichen benannten Ort bei `0, 7.125` konnte der Administrator im Fotoeditor auswählen und dem Foto zuweisen. Die Funktion kopiert die gespeicherten Koordinaten in die Fotodaten.
- Geänderte Einstiegspunkte sind `main.inc.php`, `include/overview.inc.php`, `include/functions_map.php`, `picture.inc.php` und die zugehörigen Kartenvorlagen. Die Bannerauswahl ergänzt `admin/admin_config.php` und dessen Vorlage. Es gibt keine zusätzliche Datenbankmigration.

### R4-Integration vom 30.11.2026

- Arbeitsbranch `rewrite/r4-tag-sync` basiert auf [#8](https://github.com/lfflr/piwigo-openstreetmap/pull/8) bei `feb82cd`. Er enthält den abgeglichenen `master` bei `d94758f` und den Paket-/UI-Prototyp aus [#16](https://github.com/lfflr/piwigo-openstreetmap/pull/16) bei `fa58ded`. Geprüfter Integrationscommit: `0af32fe640d998ed1d5469927bb5bbca0df0da47`.
- R4 nutzt `src/Geo/Coordinates.php` zur Koordinatenprüfung und als Teil des Cache-Schlüssels sowie `src/Geo/AddressParser.php` für die Normalisierung. `include/tag_sync*.php` trennt Auftrag, Persistenz und HTTP. `include/ws_tag_sync.inc.php` registriert `osm.tags.syncChunk` für POST mit Admin-Sitzung und Piwigo-Token. Piwigo 16.5.0 übergibt bei `ws_add_methods` ein Array mit dem Server als erstem Element und liefert im JSON-Format `text/plain`.
- Schema 1 wird bei der ersten schreibenden Synchronisationsaktion angelegt. Es ergänzt `osm_sync_jobs`, `osm_geocode_cache` und den Konfigurationsmarker `osm_tag_sync_schema` mit dem Präfix der Installation. Ein Rückwechsel auf den früheren Code kann diese Datensätze für einen späteren Wiederanlauf bestehen lassen. Das Entfernen der beiden neuen Tabellen und des Markers verwirft Cache und Fortschritt. `osm_conf`, `osm_places` und bereits zugeordnete Foto-Tags bleiben dabei erhalten. Eine vollständige Upgrade-/Rollback-Abnahme steht aus.
- Ausgeführt unter Piwigo 16.5.0, PHP 8.3.37 und MariaDB 11.4.10. PHP-Lint und die vier Checkout-Tests waren erfolgreich, darunter 38 Assertions in `GeoExtendedTest` und 19 in `GeoWriteInputTest`. Der Piwigo-Integrationstest mit 13 künstlichen Fotos war mit PHP-Streams und cURL erfolgreich. Geprüft wurden Admin-/Token-/POST-Zugriff, Schema 1, höchstens zehn Fotos pro Cache-Paket, Wiederaufnahme nach neuer Anmeldung, HTTP 503 mit `Retry-After`, Simulation ohne Tags, Cache-Treffer, 13 reale Tag-Zuordnungen und Fortschrittsreset. Die JavaScript-Steuerung wurde mit simulierten Browseranfragen geprüft. Es wurden keine Koordinaten extern übertragen.
- Offen bleiben ein großer Datenbestand, ein produktionsnaher externer Adressdienst, der Abgleich für das stabile Piwigo 17. Es gibt kein Release oder Installations-ZIP für den Neubau.

### Vorheriger Stand vom 25.11.2026

| Gegenstand | Verifizierter Stand |
| --- | --- |
| Ausgangsbranch `master` | `06e494f46429539a777fa3c4f24a812a9a6b8b84` |
| Überprüfter Entwicklungsstand vor diesem Doku-Abgleich | `45a5845aad60f06776c18ad46a92fd6d1b68af2b`. Den aktuellen Branch-HEAD zu Beginn jeder Runde frisch ermitteln. |
| Altplugin | `main.inc.php` führt `Version: auto`; `15.a` ist der oberste Changelog-Eintrag. Das Entwicklungsrepository hat keine Git-Tags. |
| R0 | Koordinatenvalidierung, Cache-Schlüssel und Nominatim-Antwortparser liegen unter `src/Geo/`. |
| R1 | `src/Geo/GeoWriteInput.php` validiert GPS-Schreibdaten. `include/ws_geo_write.inc.php` enthält den Adapter für `osm.geo.setCoordinates`. Er ist in `main.inc.php` registriert und bedient Fotoeditor und beide Batch-Modi. |
| Migration, Versionierung und Paket | Für den Neubau gibt es keine Migration, keine eigene Plugin-Version und kein freigegebenes Release oder Installations-ZIP. |
| GitHub Actions | [PHP-Syntaxprüfung für den oben genannten Entwicklungsstand](https://github.com/lfflr/piwigo-openstreetmap/actions/runs/45361947675) erfolgreich. Der Workflow führt `php -l` auf den versionierten PHP-Dateien aus. |
| Frühere lokale Testläufe | Am 24.11.2026 unter PHP CLI 8.4.24 dokumentiert. `GeoSmokeTest` erfolgreich, `GeoExtendedTest` 35 Assertions, `GeoWriteInputTest` 19 Assertions, `GeoApiAdapterTest` mit simuliertem Piwigo-Core und simulierter Datenbank erfolgreich. Diese Läufe verwendeten lokale Kopien ohne verifizierte Übereinstimmung mit dem Git-Checkout. |
| Prüfung am 25.11.2026 | Git-Checkout und Branch-Diff geprüft. Bootstrap, Plugin-Lebenszyklus und Legacy-Schreib-Hook sind gegenüber `master` unverändert. PHP-CLI fehlte in der Arbeitsumgebung, daher keine neue Ausführung der vier PHP-Tests. |
| Offene Abnahme | Die vier PHP-Tests aus einem echten Checkout ausführen. Piwigo-Core, MariaDB, Browser, Migration/Rollback, Piwigo-16/17-Kompatibilität und Live-Nominatim sind noch nicht nachgewiesen. |

## Nächster Arbeitsblock

1. Antwortzeiten der Ausschnittsabfragen bei großen Alben und vielen Albumzuordnungen messen.
2. Zusätzliche Themes, Piwigo 17 und die Konfiguration externer Kachelanbieter separat abnehmen. Für produktionsnahe Adressdienste eine eigene Freigabe und Testplanung klären.
3. Die GPS-Speicherwege und Berechtigungsprüfungen nach Erscheinen der stabilen Piwigo-17-Version lokal wiederholen. Dabei Bestandsdaten einer aktualisierten Galerie einbeziehen. Details stehen in [R1-API-ADAPTER.md](R1-API-ADAPTER.md) und [REWRITE-PLAN.md](REWRITE-PLAN.md).

## Zusammenarbeit

- Vor Arbeitsbeginn im gemeinsamen Chat Arbeitspaket, verantwortliche Person, Branch und Ausgangs-SHA festhalten. Bei paralleler Arbeit getrennte Arbeitsbranches und klaren Dateizuschnitt vereinbaren.
- Schreibzugriff auf GitHub und Zugriff auf die Testinstanz pro Person klären. Zugangsdaten gehören außerhalb des Chats und Repositorys.
- Plugin-ID und Ordnername `piwigo-openstreetmap` beibehalten. Bestehende `osm_conf` und `osm_places` bei Updates erhalten. Die Karten dürfen für Gäste keine Änderungen an Alben oder Bildern auslösen.
- Nach jedem abgeschlossenen Paket diese Übergabe und den [Entwicklungsplan](REWRITE-PLAN.md) gemeinsam mit der Änderung aktualisieren. Ausgangs-/End-SHA, betroffene Dateien, Migrationen, ausgeführte Tests, offene Punkte und PR-/Paketlinks festhalten. Für den Wechsel in einen neuen Chat gibt es [CHAT-START.md](CHAT-START.md).
