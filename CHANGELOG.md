# Changelog

## Unveröffentlicht

### Breaking Changes

- Ausnahmen für Hosts und YRewrite-Domains (`allowed_domains`, `allowed_yrewrite_domains`) entfallen.
- Die Wartungsseite hat einen Text statt Deutsch/Englisch, der Sprachumschalter entfällt. Die eingestellte Überschrift wird jetzt angezeigt.
- Eigene Fragmente `maintenance/frontend.php` zeigen weiter die alten Texte, bis sie `Maintenance::getFrontendText()` verwenden.
- Alte Zeitpläne (`scheduled_start`, `scheduled_end`) werden nicht übernommen. Eine gerade laufende geplante Sperre bleibt bestehen und muss von Hand aufgehoben werden.
- `all_domains_locked` geht in `block_frontend` auf. Die Backend-Seiten haben neue Adressen.
- Der Extension Point `MAINTENANCE_MEDIA_UNBLOCK_LIST` entfällt. Der Media Manager liefert Bilder ohnehin vor der Sperre aus, die Ausnahme ließ dagegen jede Seite durch.
- Silent Mode lässt IP-Ausnahmen, Link und angemeldete Benutzer durch.
- Admins mit aktiver 2FA sehen das gesperrte Frontend erst nach der Bestätigung.
- Lässt sich die 2FA nicht prüfen, bleibt das gesperrte Frontend zu. Der Grund steht im System-Log.

### Neu

- Alle Sperren in einer Tabelle, Planung je Zeile ohne Cronjob.
- Ankündigung, Text und Vorschau fürs Backend, Feld für Retry-After.
- `maintenance:mode status` zeigt geplante Zeiträume.

### Bugfixes

- Ungültige CIDR-Einträge geben nicht mehr jede IP frei.
- Benutzer mit aktiver 2FA kommen nach der Bestätigung ins gesperrte Frontend, bisher blieben sie ausgesperrt.
- Das Reload-Intervall wird als Zahl ausgegeben (XSS).
- Umbenannte YRewrite-Domains behalten ihre Sperre und Planung.
- Escaping im Reload-Link, CSRF-Token beim Sperren.
- `maintenance:mode on|off` ist erfolgreich, wenn der Zustand schon stimmt. `all off` entsperrt auch einzelne Domains.

## Version 4.1.0 – 2026-03-18

### Neue Features

- **IP-CIDR-Support**: Die IP-Whitelist unterstützt jetzt CIDR-Bereiche (z.B. `192.168.1.0/24`, `2001:db8::/32`). IPv4 und IPv6 werden vollständig unterstützt. Einzelne IPs und CIDR-Ranges können gemischt, kommagetrennt eingetragen werden.
- **search_it-Integration**: Der search_it-Crawler wird automatisch erkannt und darf das Frontend auch während der Wartung crawlen. Der Crawler-Request wird anhand des Parameters `search_it_build_index` und der Absender-IP (Loopback/Server-IP) identifiziert. Ein manueller IP-Eintrag in der Whitelist ist nicht mehr nötig.

### Bugfixes

- **Cronjob-Whoops behoben**: Der Aufruf von `rex_cronjob_manager::registerType()` wurde aus dem direkten Boot-Kontext in den `PACKAGES_INCLUDED`-Extension-Point verschoben. Damit ist garantiert, dass der Cronjob-Manager bereits geladen ist, und es kommt kein Whoops mehr bei bestimmten Ladeszenarien (z.B. Console-Kontext).

---

## Version 4.0.1

- Bugfixes und Stabilisierung

## Version 4.0.0

- Domain-spezifische Wartung (YRewrite-Integration)
- Backend-Wartungsmodus mit Impersonate-Warnung
- Konsolen-Befehle für alle Modi

## Version 3.5.0

- Zeitgesteuerte Wartung (Cronjob-basiert)
- Silent Mode für Staging/Development
- Mehrsprachige Sperrseite (DE/EN)
- Neue Planungs-Seite im Backend

## Version 3.0.0

- YRewrite-Domain-Ausnahmen
- Wartungsankündigung mit Zeitraum
- Erweiterte Zugriffskontrolle
