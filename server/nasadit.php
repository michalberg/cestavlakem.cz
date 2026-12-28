<?php
/*
 * Stáhne z GitHubu hotový web (větev "web") a nahraje ho do složky, ve které skript leží.
 * Volá ho GitHub po každé změně. Zdroj je pevně daný, proto nepotřebuje heslo:
 * kdo skript zavolá navíc, jen spustí kontrolu, jestli není nová verze.
 */
const REPO = 'michalberg/cestavlakem.cz';
const VETEV = 'web';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
@set_time_limit(180);

function konec($kod, $zprava) {
    http_response_code($kod);
    echo $zprava . "\n";
    exit;
}

function stahni($url, $soubor = null) {
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_FAILONERROR => true,
        CURLOPT_USERAGENT => 'nasazeni-webu',
    ]);
    if ($soubor !== null) {
        $f = fopen($soubor, 'wb');
        curl_setopt($c, CURLOPT_FILE, $f);
    } else {
        curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
    }
    $vysledek = curl_exec($c);
    $chyba = curl_error($c);
    curl_close($c);
    if ($soubor !== null) fclose($f);
    if ($vysledek === false) konec(502, 'Stažení z GitHubu selhalo: ' . $chyba);
    return $vysledek;
}

$koren = __DIR__;
$stav = $koren . '/.nasazeni';
if (!is_dir($stav) && !mkdir($stav, 0755)) konec(500, 'Nejde vytvořit pracovní složka.');
if (!class_exists('ZipArchive') || !function_exists('curl_init')) konec(500, 'Na serveru chybí zip nebo curl.');

$zamek = fopen($stav . '/zamek', 'c');
if (!flock($zamek, LOCK_EX | LOCK_NB)) konec(409, 'Nasazení právě běží.');

$refs = stahni('https://github.com/' . REPO . '.git/info/refs?service=git-upload-pack');
if (!preg_match('~([0-9a-f]{40}) refs/heads/' . VETEV . '\n~', $refs, $m)) konec(502, 'Větev nenalezena.');
$verze = $m[1];
$nasazena = is_file($stav . '/verze') ? trim(file_get_contents($stav . '/verze')) : '';
if ($nasazena === $verze) konec(200, 'aktualni ' . $verze);

$archiv = $stav . '/web.zip';
stahni('https://codeload.github.com/' . REPO . '/zip/' . $verze, $archiv);
$zip = new ZipArchive();
if ($zip->open($archiv) !== true) konec(500, 'Archiv nejde otevřít.');

// Nejdřív kontrola celého archivu, teprve potom zápis
$soubory = [];
for ($i = 0; $i < $zip->numFiles; $i++) {
    $jmeno = $zip->getNameIndex($i);
    $cesta = substr($jmeno, strpos($jmeno, '/') + 1);
    if ($cesta === '' || substr($cesta, -1) === '/') continue;
    // Skripty ani soubory začínající tečkou se z GitHubu nepřebírají
    if (preg_match('~(^|/)\.|\\\\|\.(php\d*|phtml|phar|cgi|pl|py|sh)$~i', $cesta)) continue;
    $soubory[$cesta] = $i;
}
if (!isset($soubory['index.html'], $soubory['404.html']) || count($soubory) < 100) konec(500, 'Archiv není úplný, web zůstal beze změny.');

// Stránky až po obrázcích a stylech, aby neodkazovaly na chybějící soubory
uksort($soubory, function ($a, $b) {
    $ha = (int) (substr($a, -5) === '.html');
    $hb = (int) (substr($b, -5) === '.html');
    return $ha === $hb ? strcmp($a, $b) : $ha - $hb;
});

$zmeneno = 0;
foreach ($soubory as $cesta => $i) {
    $obsah = $zip->getFromIndex($i);
    $cil = $koren . '/' . $cesta;
    if ($obsah === false) konec(500, 'Soubor nejde přečíst: ' . $cesta);
    if (is_file($cil) && filesize($cil) === strlen($obsah) && md5_file($cil) === md5($obsah)) continue;
    if (!is_dir(dirname($cil)) && !mkdir(dirname($cil), 0755, true)) konec(500, 'Nejde vytvořit složka pro ' . $cesta);
    $docasny = $stav . '/zapis';
    if (file_put_contents($docasny, $obsah) !== strlen($obsah) || !rename($docasny, $cil)) konec(500, 'Nejde zapsat ' . $cesta);
    @chmod($cil, 0644);
    $zmeneno++;
}
$zip->close();

// Smazat jen to, co nahrálo minulé nasazení a v novém už není
$smazano = 0;
$seznam = $stav . '/soubory.json';
$minule = is_file($seznam) ? json_decode(file_get_contents($seznam), true) : [];
foreach ((array) $minule as $cesta) {
    if (isset($soubory[$cesta])) continue;
    if (is_file($koren . '/' . $cesta) && unlink($koren . '/' . $cesta)) $smazano++;
    for ($d = dirname($cesta); $d !== '.' && @rmdir($koren . '/' . $d); $d = dirname($d));
}
file_put_contents($seznam, json_encode(array_map('strval', array_keys($soubory))));
file_put_contents($stav . '/verze', $verze);
unlink($archiv);
konec(200, "nasazeno $verze (zapsáno $zmeneno, smazáno $smazano)");
