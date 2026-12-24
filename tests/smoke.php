<?php
// Spielt die App über HTTP durch, mit eigener Wegwerf-Datenbank.
declare(strict_types=1);

$data = sys_get_temp_dir() . '/toolbox-test-' . bin2hex(random_bytes(4));
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);
$server = proc_open(
    [PHP_BINARY, '-d', 'log_errors=1', '-d', 'display_errors=0', '-d', 'error_reporting=-1', '-S', $address, '-t', dirname(__DIR__) . '/public'],
    [1 => ['file', "$data.log", 'w'], 2 => ['file', "$data.log", 'a']],
    $pipes, null, ['TOOLBOX_DATA' => $data] + getenv()
);
register_shutdown_function(function () use ($server, $data) {
    proc_terminate($server);
    foreach (['uploads', 'sessions', ''] as $dir) {
        foreach (glob("$data/$dir/*") as $file) {
            is_file($file) && unlink($file);
        }
        is_dir("$data/$dir") && rmdir("$data/$dir");
    }
    @unlink("$data.log");
});

$failed = 0;
function check(string $what, bool $ok): void
{
    global $failed;
    echo $ok ? '  ok    ' : '  FEHLT ', $what, "\n";
    $failed += $ok ? 0 : 1;
}

final class Browser
{
    private CurlHandle $curl;
    public int $status = 0;
    public string $body = '';
    public string $location = '';

    public function __construct(private string $base)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_HEADERFUNCTION => function ($_, $line) {
            if (stripos($line, 'Location:') === 0) {
                $this->location = trim(substr($line, 9));
            }
            return strlen($line);
        }]);
    }

    public function get(string $path): self
    {
        return $this->send($path, [CURLOPT_HTTPGET => true]);
    }

    /** Holt erst $from, um wie ein Browser das CSRF-Token mitzuschicken. */
    public function submit(string $path, array $fields, ?string $from = null): self
    {
        $this->get($from ?? $path);
        preg_match('/name="csrf" value="(\w+)"/', $this->body, $match);
        return $this->post($path, $fields + ['csrf' => $match[1] ?? '']);
    }

    public function post(string $path, array $fields): self
    {
        return $this->send($path, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $fields]);
    }

    public function has(string $text): bool
    {
        return str_contains($this->body, $text);
    }

    private function send(string $path, array $options): self
    {
        $this->location = '';
        curl_setopt_array($this->curl, $options + [CURLOPT_URL => $this->base . $path]);
        $this->body = (string) curl_exec($this->curl);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        return $this;
    }
}

for ($i = 0; $i < 50 && !@stream_socket_client("tcp://$address"); $i++) {
    usleep(100_000);
}
$base = "http://$address/";
$password = bin2hex(random_bytes(8));
$png = "$data-bild.png";
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
$fake = "$data-fake.png";
file_put_contents($fake, '<?php echo "kein Bild";');
register_shutdown_function(fn() => array_map('unlink', [$png, $fake]));

$db = null;
$row = function (string $sql) use (&$db, $data) {
    $db ??= new PDO("sqlite:$data/toolbox.sqlite");
    return $db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
};

echo "Zugang\n";
$anna = new Browser($base);
check('Ohne Konto führt alles zur Einrichtung', $anna->get('')->location === '/setup.php');
check('Zu kurzes Passwort wird abgelehnt', $anna->submit('setup.php', ['username' => 'anna', 'password' => 'kurz'])->status === 422);
check('Erstes Konto lässt sich anlegen', $anna->submit('setup.php', ['username' => 'anna', 'password' => $password])->location === '/');
$guest = new Browser($base);
foreach (['', 'index.php?folder=1', 'account.php', 'admin/', 'admin/link.php', 'admin/folder.php', 'admin/category.php', 'admin/users.php', 'image.php?f=x', 'setup.php'] as $path) {
    $guest->get($path);
    check("Ohne Login gesperrt: /$path", $guest->status === 303 && $guest->location === '/login.php' && $guest->body === '');
}
check('POST ohne CSRF-Token wird abgelehnt', $anna->post('admin/category.php', ['name' => 'X'])->status === 403);

echo "Speichern\n";
$anna->submit('admin/link.php', ['title' => 'Annas <b>Wiki</b>', 'url' => 'example.com/wiki', 'category' => 'new', 'new_category' => 'Arbeit', 'image' => new CURLFile($png)]);
$link = $row('SELECT * FROM links');
check('Link mit neuer Kategorie und Bild gespeichert', ($link['url'] ?? '') === 'https://example.com/wiki' && $link['image']);
check('Titel erscheint maskiert in der Toolbox', $anna->get('')->has('Annas &lt;b&gt;Wiki&lt;/b&gt;'));
check('Eigenes Bild wird ausgeliefert', $anna->get('image.php?f=' . $link['image'])->body === file_get_contents($png));
foreach (['javascript:alert(1)', 'javascript://x/%0aalert(1)', 'data:text/html,x', 'ftp://example.com', 'https://', ''] as $bad) {
    check("Adresse abgelehnt: \"$bad\"", $anna->submit('admin/link.php', ['title' => 'X', 'url' => $bad, 'category' => $link['category_id']])->status === 422);
}
check('Falsches Bild wird abgelehnt', $anna->submit('admin/link.php', ['title' => 'X', 'url' => 'example.com', 'category' => $link['category_id'], 'image' => new CURLFile($fake, 'image/png', 'a.png')])->status === 422);
check('Kategorie ist Pflicht', $anna->submit('admin/link.php', ['title' => 'X', 'url' => 'example.com', 'category' => ''])->status === 422);
$anna->submit('admin/link.php', ['title' => 'NAS', 'url' => 'nas.local:8080/x', 'category' => 'new', 'new_category' => 'arbeit']);
check('Host mit Port erlaubt, Kategorie nicht doppelt', $row('SELECT url FROM links WHERE title = "NAS"')['url'] === 'https://nas.local:8080/x' && $row('SELECT COUNT(*) n FROM categories')['n'] == 1);

echo "Ordner\n";
$anna->submit('admin/folder.php', ['title' => 'Server', 'category' => 'new', 'new_category' => 'Technik']);
$folder = $row('SELECT * FROM folders');
$anna->submit('admin/link.php', ['id' => $link['id'], 'title' => 'Wiki', 'url' => $link['url'], 'folder' => $folder['id']]);
$moved = $row("SELECT * FROM links WHERE id = {$link['id']}");
check('Link übernimmt die Kategorie des Ordners, Bild bleibt', $moved['folder_id'] == $folder['id'] && $moved['category_id'] == $folder['category_id'] && $moved['image'] === $link['image']);
check('Ordner zeigt den Link', $anna->get("index.php?folder={$folder['id']}")->has('Wiki'));
$anna->submit('admin/folder.php', ['id' => $folder['id'], 'title' => 'Server', 'category' => $link['category_id']]);
check('Ordner wechselt die Kategorie mitsamt Links', $row("SELECT * FROM links WHERE id = {$link['id']}")['category_id'] == $link['category_id']);
$anna->submit('admin/category.php', ['action' => 'delete', 'id' => $link['category_id']], 'admin/');
check('Volle Kategorie lässt sich nicht löschen', (bool) $row("SELECT 1 FROM categories WHERE id = {$link['category_id']}"));

echo "Trennung der Konten\n";
$anna->submit('admin/users.php', ['action' => 'create', 'username' => 'ben', 'password' => $password]);
$ben = new Browser($base);
check('Neues Konto kann sich anmelden', $ben->submit('login.php', ['username' => 'BEN', 'password' => $password])->location === '/');
check('Bens Toolbox ist leer', $ben->get('')->has('Noch leer.') && !$ben->has('Wiki') && !$ben->get('admin/')->has('Arbeit'));
check('Fremdes Bild gesperrt', $ben->get('image.php?f=' . $link['image'])->status === 404);
check('Fremder Ordner gesperrt', $ben->get("index.php?folder={$folder['id']}")->status === 404);
foreach (['link' => $link['id'], 'folder' => $folder['id'], 'category' => $link['category_id']] as $type => $id) {
    check("Fremd ($type): ansehen gesperrt", $ben->get("admin/$type.php?id=$id")->status === 404);
    check("Fremd ($type): löschen gesperrt", $ben->submit("admin/$type.php", ['action' => 'delete', 'id' => $id])->status === 404);
    check("Fremd ($type): ändern gesperrt", $ben->submit("admin/$type.php", ['id' => $id, 'title' => 'H', 'name' => 'H', 'url' => 'example.com'])->status === 404);
}
check('Link in fremde Kategorie abgelehnt', $ben->submit('admin/link.php', ['title' => 'X', 'url' => 'example.com', 'category' => $link['category_id']])->status === 422);
check('Link in fremden Ordner abgelehnt', $ben->submit('admin/link.php', ['title' => 'X', 'url' => 'example.com', 'category' => 'new', 'new_category' => 'Y', 'folder' => $folder['id']])->status === 422);
check('Benutzerverwaltung nur für Admins', $ben->get('admin/users.php')->status === 403);
check('Annas Daten sind unverändert', $row('SELECT (SELECT COUNT(*) FROM links) + (SELECT COUNT(*) FROM folders) n')['n'] == 3);
$ben->submit('admin/link.php', ['title' => 'Bens Link', 'url' => 'example.org', 'category' => 'new', 'new_category' => 'Arbeit', 'image' => new CURLFile($png)]);
check('Gleicher Kategoriename in beiden Konten möglich', $ben->get('')->has('Bens Link') && !$anna->get('')->has('Bens Link'));

echo "Löschen und Passwörter\n";
$anna->submit('admin/folder.php', ['action' => 'delete', 'id' => $folder['id']]);
$kept = $row("SELECT * FROM links WHERE id = {$link['id']}");
check('Ordner löschen behält seine Links', $kept && $kept['folder_id'] === null && !$row('SELECT * FROM folders'));
$anna->submit('admin/link.php', ['action' => 'delete', 'id' => $link['id']]);
check('Link löschen entfernt auch das Bild', !$row("SELECT * FROM links WHERE id = {$link['id']}") && !is_file("$data/uploads/{$link['image']}"));
$benId = $row('SELECT id FROM users WHERE username = "ben"')['id'];
$anna->submit('admin/users.php', ['action' => 'reset', 'id' => $benId, 'new_password' => "neu-$password"]);
check('Neues Passwort beendet alte Sitzungen', $ben->get('')->location === '/login.php');
for ($i = 0; $i < 5; $i++) {
    $guest->submit('login.php', ['username' => 'ben', 'password' => 'falsch']);
}
check('Nach 5 Fehlversuchen ist Schluss', $guest->submit('login.php', ['username' => 'ben', 'password' => "neu-$password"])->has('Zu viele Fehlversuche'));
$anna->submit('admin/users.php', ['action' => 'delete', 'id' => $benId]);
check('Konto löschen entfernt alle Daten und Bilder', !$row("SELECT 1 FROM links WHERE user_id = $benId") && !$row("SELECT 1 FROM categories WHERE user_id = $benId") && !glob("$data/uploads/*"));
$anna->submit('admin/users.php', ['action' => 'delete', 'id' => 1]);
check('Eigenes Admin-Konto ist geschützt', (bool) $row('SELECT 1 FROM users WHERE id = 1'));
check('Abmelden wirkt', $anna->submit('logout.php', [], 'admin/')->location === '/login.php' && $anna->get('')->location === '/login.php');
check('Keine PHP-Warnungen', !preg_match('/PHP (Warning|Notice|Deprecated|Fatal)|Warning:|Deprecated:/', file_get_contents("$data.log")));

echo $failed ? "\n$failed Prüfung(en) fehlgeschlagen\n" : "\nAlles in Ordnung\n";
exit($failed ? 1 : 0);
