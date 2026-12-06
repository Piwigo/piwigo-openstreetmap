# Entwicklungsdokumentation – Wegweiser

Dieses Verzeichnis ist die **maßgebliche Dokumentationsstelle** für neue Chats und die Weiterentwicklung auf `master` von `lfflr/piwigo-openstreetmap`.

**Version 16.g für Piwigo 16.5.0:** [Release-ZIP und Prüfsumme](https://github.com/lfflr/piwigo-openstreetmap/releases/tag/16.g) · [Installation und Update](INSTALLATION-16.5-DE.md).

1. **[Aktuelle Übergabe](HANDOVER-CURRENT.md)** – verifizierter Projektstand, Branch/PR, Testnachweise, offene Punkte und nächste Schritte.
2. **[Entwicklungsplan](REWRITE-PLAN.md)** – Architektur, Arbeitspakete R0–R5 und Abnahmekriterien.
3. **[Neuen Chat starten](CHAT-START.md)** – kurze, kopierbare Anweisung zum Fortsetzen.
4. **[Piwigo-Plugin-Standards](PIWIGO-PLUGIN-STANDARDS.md)** – API, Sicherheit, Lebenszyklus, Smarty 5 und Architekturentscheidungen mit Quellen.
5. **[Legacy-Analyse](DEVELOPMENT-HANDOVER.md)** – historische Befunde zur Codebasis vor dem Rewrite.

6. **[R1-Sicherheitsvertrag](R1-SECURITY-CONTRACT.md)** – Schreib-API, Eingabevalidierung, Rechte/CSRF und verpflichtende Negativtests.

7. **[R1-API-Adapter](R1-API-ADAPTER.md)** – früher Entwurfsstand des Piwigo-GPS-Schreibadapters, belegte Tests und offene Integrationsrisiken.

Der Fork hat den Rewrite übernommen. Die Fork-PRs [#8](https://github.com/lfflr/piwigo-openstreetmap/pull/8), [#17](https://github.com/lfflr/piwigo-openstreetmap/pull/17) und [#18](https://github.com/lfflr/piwigo-openstreetmap/pull/18) sind geschlossen. Der [Upstream-PR #303](https://github.com/Piwigo/piwigo-openstreetmap/pull/303) ist als Draft offen.
