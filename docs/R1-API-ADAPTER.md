# R1 – GPS-Schreibadapter

**Stand:** 03.12.2026 · **Branch:** `rewrite/gps-photo-workflow` · **Rewrite-Basis:** [PR #8](https://github.com/lfflr/piwigo-openstreetmap/pull/8)

## Speicherwege

- Der Fotoeditor speichert per POST und bietet einen POST-Knopf zum Entfernen der Koordinaten. Bei einem Foto ohne Koordinaten bleiben die Eingabefelder leer.
- Die Sammelbearbeitung (`OSM GeoTag`) schreibt ein Koordinatenpaar in JPEG-Originale ohne GPS und in die zugehörigen Piwigo-Datensätze. Fotos mit GPS in der Datei oder in Piwigo werden übersprungen. Der Adapter prüft vor dem Update die gesamte Auswahl.
- Im Einzelmodus ruft Piwigos Speicher-Hook `osm.geo.setCoordinates` für geänderte GPS-Felder auf. „Speichern“ und „Alle Fotos speichern“ zeigen den GPS-Status pro Foto an. Piwigo speichert die übrigen Metadaten zuerst. Schlägt das GPS-Speichern fehl, bleibt die GPS-Änderung für einen erneuten Versuch erhalten.
- Der Adapter validiert positive Bild-IDs und endliche Koordinaten in den Wertebereichen ±90° und ±180°. `0, 0` wird gespeichert. Bestehende Positionen werden im Fotoeditor ausdrücklich korrigiert oder gelöscht. Beim Löschen entfernt der Adapter die GPS-Metadaten aus dem Original und setzt beide Datenbankspalten auf `NULL`. Der Batch-Webservice weist Löschanfragen ab.

## Berechtigungen

- POST, Administratorsitzung und ein gültiger `pwg_token` sind Pflicht. API-Schlüssel und Gast- oder Benutzerkonten haben keine GPS-Schreibrechte. Der Community-Batch-Manager bietet keine GPS-Schreibaktion.
- Piwigo prüft die Sichtbarkeitsstufe des Fotos und den Zugriff auf mindestens eines seiner zugeordneten Alben. Bei Fotos ohne Zuordnung genügt die erforderliche Sichtbarkeitsstufe. Der Adapter berechnet die Albumrechte direkt, weil die Verwaltung den Berechtigungscache der Galerie nicht immer lädt.
- `main.inc.php` registriert `osm.geo.setCoordinates` über `ws_add_methods`. Der alte GPS-Hook in `pwg.images.setInfo` wurde entfernt. Die Datenbankstruktur, vorhandene GPS-Werte und Orts-Presets werden übernommen.

## Frühere Prüfung des Datenbank-Schreibadapters mit Piwigo 16.5.0

Die folgenden Befunde stammen aus der Phase vor dem Schreiben ins JPEG-Original. Die aktuelle Release-Abnahme ist in der [Übergabe](HANDOVER-CURRENT.md) dokumentiert.

- Piwigo 16.5.0, PHP 8.3.37, MariaDB 11.4.10 und Chrome. Drei temporäre Fotoeinträge auf einem vorhandenen künstlichen Test-JPEG in zwei temporären Alben. Die Requests liefen ausschließlich gegen `127.0.0.1`.
- Fotoeditor und Sammelbearbeitung setzten und löschten Koordinaten. Die Datenbank bestätigte Nullwerte als Koordinaten, die Löschung als `NULL` sowie unveränderte Fotos bei ungültigen Koordinaten, fehlendem oder falschem Token und gesperrtem Album. Die gemischte Sammelauswahl wurde ohne Teiländerung abgewiesen.
- Chrome bestätigte „Speichern“ und „Alle Fotos speichern“ im Einzelmodus. Ein ungültiges Koordinatenpaar wurde angezeigt und konnte korrigiert werden. Die anschließend gespeicherten Werte und das Löschen wurden in der Datenbank geprüft.
- Der Dienst wies Gäste, normale Konten und einen gültigen Administrator-API-Schlüssel ab. Ein Administrator mit niedriger Sichtbarkeitsstufe durfte ein Foto mit höherer Stufe nicht ändern. Die Freigabe eines privaten Albums wirkte in derselben Sitzung. Die temporären Fotos, Alben, Konten und der Schlüssel wurden entfernt.
- Die vier Geo-CLI-Tests und die Syntaxprüfungen waren erfolgreich.

## Lokale Prüfung mit Piwigo 17.0.0beta1

- Offizielles [Beta-Paket](https://piwigo.org/forum/d/35006) unter `C:\Projekte\Piwigo\OSM-Testgalerie17`, mit PHP 8.3.37 und separatem MariaDB-11.4.10-Prozess. Web-Port 18768 und Datenbank-Port 13317 lauschten ausschließlich auf Loopback. Plugin-Stand war `rewrite/gps-photo-workflow` auf `60b0081` mit den lokalen Rewrite-Änderungen.
- Fotoeditor, Sammelbearbeitung und Einzelmodus speicherten und löschten GPS-Koordinaten auf künstlichen Fotos. Geprüft wurden `0, 0`, ein Breitengrad oder Längengrad von null, ungültige und unvollständige Paare sowie unveränderte Daten bei abgewiesenen Aktionen. In der Sammelbearbeitung blieb bei einer gemischten Auswahl auch das freigegebene Foto unverändert.
- Gast und normales Konto konnten keine GPS-Werte ändern. Ein gültiger Admin-API-Schlüssel wurde für GPS abgewiesen. Fehlende und falsche Sitzungstoken sowie GET-Schreibversuche wurden abgewiesen. Die Zugriffsbeschränkung bei höherer Foto-Sichtbarkeitsstufe und der Entzug eines privaten Albums in derselben Sitzung wurden bestätigt.
- Chrome bestätigte Speichern und Löschen im Fotoeditor, die Auswahl eines gespeicherten Ortes und das Löschen in der Sammelbearbeitung sowie „Speichern“ und „Alle Fotos speichern“ im Einzelmodus. Der Einzelmodus zeigte einen ungültigen Wert an und erlaubte den erneuten Versuch.
- Die Vorlage für gespeicherte Orte in der Sammelbearbeitung wurde angepasst, um eine Smarty-Deprecation zu beseitigen. Die vier Geo-CLI-Tests waren erfolgreich. Die Prüfung deckt die Beta ab. Eine spätere stabile Piwigo-17-Version braucht eine erneute Abnahme.
- Künstliche Fotos, Alben, Konten, API-Schlüssel, Orts-Preset und Chrome-Profile wurden entfernt. Web- und Datenbankprozess der Beta wurden beendet. Die Prüfskripte liegen im `tmp`-Verzeichnis der separaten Instanz.

## Upgrade mit vorhandenen Daten

Eine getrennte Kopie der lokalen Piwigo-16.5.0-Galerie wurde mit dem [offiziellen Beta-Paket](https://piwigo.org/forum/d/35006) auf 17.0.0beta1 aktualisiert. Die Migrationsschritte 182 und 183 liefen über Piwigos Upgrade-Feed. Die zwölf vorhandenen GPS-Datensätze, zwei zusätzliche Fotofälle, zwei in der 16er-Kopie angelegte Orte und 24 Albumzuordnungen waren nach dem Upgrade identisch. Ortsverwaltung, Ortsauswahl der Sammelbearbeitung, Fotokarte und Albumübersicht lasen die erhaltenen Daten. Ablauf und Bereinigung stehen in [HANDOVER-CURRENT.md](HANDOVER-CURRENT.md).
