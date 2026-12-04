# OpenStreetMap 16.e in Piwigo 16.5.0 installieren

Diese Anleitung verwendet das lokal bereitgestellte Archiv `piwigo-openstreetmap-16.e.zip`. Du benötigst Dateizugriff auf die betreffende Piwigo-Installation und ein Piwigo-Konto mit Webmaster-Rechten.

## Neuinstallation

1. Entpacke das ZIP in einen temporären Ordner. Es enthält den Ordner `piwigo-openstreetmap`.
2. Kopiere diesen Ordner in das Verzeichnis `plugins` deiner Piwigo-Installation. Prüfe den Zielpfad: `plugins/piwigo-openstreetmap/main.inc.php` muss direkt erreichbar sein. Bei der Standardkonfiguration braucht PHP beim Installieren Schreibzugriff auf die Datei `osmmap.php` im Piwigo-Hauptverzeichnis beziehungsweise die Möglichkeit, sie dort anzulegen.
3. Melde dich als Webmaster an. Öffne **Administration → Plugins**, suche **OpenStreetMap** unter den installierten Plugins und aktiviere es.
4. Lade die Plugin-Seite neu. Prüfe den Status **aktiv** und die Version **16.e**. Öffne die Plugin-Einstellungen und aktiviere die Fotokarte, falls gewünscht. Öffne zum Funktionstest ein Foto mit bekannten GPS-Koordinaten und kontrolliere seinen Marker.

## Update von 16.b, 16.c oder 16.d

1. Sichere die Galerie-Datenbank und den bisherigen Ordner `plugins/piwigo-openstreetmap` an einem Ort außerhalb des Plugin-Verzeichnisses.
2. Deaktiviere **OpenStreetMap** in der Plugin-Verwaltung. Die Aktion **Deinstallieren** löscht Plugin-Daten, darunter die gespeicherten Orte.
3. Ersetze den bisherigen Plugin-Ordner vollständig durch den gleichnamigen Ordner aus dem ZIP. So entfällt auch die überholte Datei `include/ws_functions.inc.php`.
4. Aktiviere **OpenStreetMap** wieder und lade die Verwaltung neu. Piwigo übernimmt die Paketversion beim Laden des Plugins. Prüfe Version **16.e**, einen gespeicherten Ort sowie ein vorhandenes Foto mit GPS und Tags.

## Zusätzliche Funktionen

Für das Schreiben von GPS in Original-JPEGs braucht PHP Zugriff auf ExifTool und Schreibrechte an den betreffenden Originalen. Für den Adress-Tag-Sync wird ein eigener oder dafür zugelassener Nominatim-kompatibler Adressdienst benötigt. Dessen Reverse-Endpunkt lässt sich über `$conf['osm_geocoding_endpoint']` in `local/config/config.inc.php` einstellen. Ein erster Lauf im Modus **Simulation** zeigt das Ergebnis vor dem Schreiben. Der Sync verwendet die eingebauten Piwigo-Tags.

Ab 16.e kann der Webmaster den Reverse-Endpunkt direkt im Tags-Tab speichern, sofern ihn die lokale Konfiguration nicht vorgibt. Ohne Adressdienst zählt die Simulation die Fotos mit GPS. Bei ausgeschaltetem JavaScript verarbeitet **Abgleich starten** das erste Paket, **Fortsetzen** das jeweils nächste.

### Beispiel mit overpass.ch

Kopiere diese URL in **OpenStreetMap → Tags → Reverse-URL des eigenen Adressdienstes**. Ersetze `YOUR_API_KEY` durch deinen persönlichen overpass.ch-Schlüssel und klicke neben dem Feld auf **Einstellungen sichern**.

```text
https://api.overpass.ch/v1/YOUR_API_KEY/nominatim/reverse
```

Beim Adressabgleich sendet Piwigo die GPS-Koordinaten und die gewählte Sprache an overpass.ch. [Dokumentation des Reverse-Endpunkts](https://overpass.ch/docs#geocoding)
