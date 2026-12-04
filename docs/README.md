# Entwicklungsdokumentation – Wegweiser

Dieses Verzeichnis ist die **maßgebliche Dokumentationsstelle** für neue Chats und die phasenweise Neuentwicklung von `lfflr/piwigo-openstreetmap`.

**Version 16.f für Piwigo 16.5.0:** [Release-ZIP und Prüfsumme](https://github.com/lfflr/piwigo-openstreetmap/releases/tag/16.f) · [Installation und Update](INSTALLATION-16.5-DE.md).

1. **[Aktuelle Übergabe](HANDOVER-CURRENT.md)** – verifizierter Projektstand, Branch/PR, Testnachweise, offene Punkte und nächste Schritte.
2. **[Entwicklungsplan](REWRITE-PLAN.md)** – Architektur, Arbeitspakete R0–R5 und Abnahmekriterien.
3. **[Neuen Chat starten](CHAT-START.md)** – kurze, kopierbare Anweisung zum Fortsetzen.
4. **[Piwigo-Plugin-Standards](PIWIGO-PLUGIN-STANDARDS.md)** – API, Sicherheit, Lebenszyklus, Smarty 5 und Architekturentscheidungen mit Quellen.
5. **[Legacy-Analyse](DEVELOPMENT-HANDOVER.md)** – bisherige statische Codebefunde, teilweise noch zu bestätigen.

**Pflegepflicht:** Nach jeder Entwicklungsphase die aktuelle Übergabe sowie den Status im Entwicklungsplan aktualisieren. Nur tatsächlich ausgeführte Tests als bestanden dokumentieren.

**GitHub:** https://github.com/lfflr/piwigo-openstreetmap · [Rewrite-Basis #8](https://github.com/lfflr/piwigo-openstreetmap/pull/8) · [Entwicklungs-PR #18](https://github.com/lfflr/piwigo-openstreetmap/pull/18) · [Upstream-Draft #303](https://github.com/Piwigo/piwigo-openstreetmap/pull/303).

6. **[R1-Sicherheitsvertrag](R1-SECURITY-CONTRACT.md)** – Schreib-API, Eingabevalidierung, Rechte/CSRF und verpflichtende Negativtests.

7. **[R1-API-Adapter](R1-API-ADAPTER.md)** – früher Entwurfsstand des Piwigo-GPS-Schreibadapters, belegte Tests und offene Integrationsrisiken.
