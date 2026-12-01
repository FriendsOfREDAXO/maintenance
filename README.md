# Wartung

Sperrt Frontend und Backend, sofort oder geplant.

## Sperren

- **Gesperrt:** Haken setzen, speichern.
- **Geplant von/bis:** setzt und entfernt den Haken automatisch, ohne Cronjob. Ohne „bis“ bleibt die Sperre bestehen.
- **Domains einzeln:** nur mit YRewrite.
- **Zugang:** Link je Domain kopieren, im Passwort-Modus das Passwort.
- **Admins** kommen immer durch.

Menü: `F` Frontend (halb gefüllt: nur einzelne Domains), `B` Backend.

## Einstellungen

### Frontend

- **Wartungsseite:** Überschrift und Text, oder Umleitung auf eine URL.
- **Ankündigung:** erscheint im Zeitraum dort, wo dieser Code im Template steht, und auf der Wartungsseite:

```php
<?= \FriendsOfREDAXO\Maintenance\Maintenance::getAnnouncement() ?>
```

### Backend

- **Wartungsseite:** wie im Frontend.
- **Ankündigung:** erscheint automatisch für alle Angemeldeten.

### Ausnahmen

- **Zugriff trotz Frontend-Sperre:** REDAXO-Benutzer, IP-Adressen (auch CIDR), Link oder Passwort.
- **Hinter einem Proxy:** Der Server muss die echte Besucher-IP kennen (z. B. `mod_remoteip`), sonst können IP-Ausnahmen und der search_it-Durchlass für alle gelten.

### Erweitert

- **Nur Status senden:** keine Wartungsseite, nur der HTTP-Status.
- **Retry-After:** sagt Suchmaschinen, wann sie wiederkommen sollen.

## Für Entwickler

### Konsole

```bash
php redaxo/bin/console maintenance:mode status
php redaxo/bin/console maintenance:mode frontend on
php redaxo/bin/console maintenance:mode frontend off
php redaxo/bin/console maintenance:mode backend on
php redaxo/bin/console maintenance:mode backend off
php redaxo/bin/console maintenance:mode all on
php redaxo/bin/console maintenance:mode all off
php redaxo/bin/console maintenance:mode domain example.com --lock
php redaxo/bin/console maintenance:mode domain example.com --unlock
```

`all off` hebt auch die Sperren einzelner Domains auf, `all on` stellt sie nicht wieder her.

### Anpassen

- **Eigene Wartungsseite:** `redaxo/src/addons/project/fragments/maintenance/frontend.php`
- **search_it:** wird automatisch durchgelassen.

## Credits

[Friends Of REDAXO](https://github.com/FriendsOfREDAXO), Projekt-Lead: [Simon Krull](https://github.com/crydotsnake), [Thomas Skerbis](https://github.com/skerbis), [Marco Hanke](https://github.com/marcohanke).
Danke an [Christian Gehrke](https://github.com/chrison94), [Joachim Dörr](https://github.com/joachimdoerr), [Thorben](https://github.com/eaCe), [Oliver Kreischer](https://github.com/olien), [Alexander Walther](https://www.alexplus.de) u. v. a.
