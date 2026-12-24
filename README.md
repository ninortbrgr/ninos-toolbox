# ninos-toolbox

Die Toolbox Website von Nino: eine persönliche Link-Sammlung mit Login.
Jedes Konto sieht nur, was es selbst gespeichert hat.

- **Toolbox** (`/`): nur deine Links nach Kategorie, Ordner zum Öffnen, Suche (einfach lostippen)
- **Admin Interface** (`/admin/`): Links, Ordner und Kategorien anlegen, ändern, löschen
- **Benutzer** (`/admin/users.php`, nur Admins): Konten anlegen, Passwort setzen, löschen

## Lokal starten

PHP ab 8.1 mit `pdo_sqlite`, `mbstring` und `fileinfo`. Mehr braucht es nicht.

```bash
php -S localhost:8000 -t public
```

Beim ersten Aufruf von <http://localhost:8000> legst du das erste Konto an. Es ist Admin.
Eine offene Registrierung gibt es nicht; weitere Konten legt ein Admin an.

## Auf einen Server bringen

1. Das Web-Verzeichnis (Document Root) auf `public/` stellen. Alles andere darf nicht über das Web erreichbar sein. Bei Apache sperren die `.htaccess`-Dateien den Rest zusätzlich, bei nginx nicht.
2. PHP braucht Schreibrechte auf `data/`.
3. HTTPS verwenden.
4. Die Seite sofort nach dem Hochladen aufrufen und das erste Konto anlegen. Bis dahin kann das jeder, der die Adresse kennt.

## Daten

Datenbank (SQLite), Bilder und Sitzungen liegen in `data/`. Der Ordner entsteht von selbst und
ist nicht im Git. Für ein Backup reicht eine Kopie davon. Mit der Umgebungsvariable
`TOOLBOX_DATA` lässt er sich an einen anderen Ort legen.

## Tests

```bash
php tests/smoke.php
```

Startet die App mit einer leeren Wegwerf-Datenbank und spielt die wichtigsten Abläufe durch,
vor allem die Trennung zwischen Konten. Braucht die PHP-Erweiterung `curl`.
