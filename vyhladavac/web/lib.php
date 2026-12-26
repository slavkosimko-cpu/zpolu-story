<?php
require __DIR__.'/nastavenie.php';
date_default_timezone_set('Europe/Bratislava');
const STRAVA = ['podľa ponuky CK','bez stravy','raňajky','polpenzia','plná penzia','all inclusive','ultra all inclusive'];
const DOPRAVA = ['letecky','autobusom','vlastná','loďou','vlakom'];
const PREFIX = "<?php exit; ?>\n"; // súbor s dátami sa z webu nedá prečítať ani bez .htaccess

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function nacitaj($f, $d = []) {
    $p = __DIR__."/data/$f.php";
    if (!is_file($p)) return $d;
    $j = json_decode(substr(file_get_contents($p), strlen(PREFIX)), true);
    if (!is_array($j)) { http_response_code(500); exit('Dáta sa nepodarilo prečítať. Nič neukladajte, obnovte zálohu z priečinka data.'); }
    return $j;
}
function zapis($f, $d) {
    $p = __DIR__."/data/$f.php";
    if ($f === 'zajazdy' && is_file($p)) copy($p, __DIR__.'/data/zaloha-'.date('N').'.php');
    $t = $p.'.tmp';
    $s = PREFIX.json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    if (file_put_contents($t, $s) !== strlen($s) || !rename($t, $p)) throw new RuntimeException('Nepodarilo sa uložiť dáta.');
    if (function_exists('opcache_invalidate')) @opcache_invalidate($p, true);
}
/** Načíta zájazdy, upraví ich vo funkcii a uloží; zámok bráni prepísaniu pri súbežnej úprave. */
function uprav(callable $f) {
    $z = fopen(__DIR__.'/data/zamok', 'c');
    if (!$z || !flock($z, LOCK_EX)) throw new RuntimeException('Dáta sa nepodarilo uzamknúť.');
    $a = nacitaj('zajazdy');
    $r = $f($a);
    zapis('zajazdy', $a);
    flock($z, LOCK_UN);
    return $r;
}
function cislo($s) {
    $s = str_replace([' ', "\u{a0}", "\u{202f}", '€'], '', trim((string)$s));
    if (str_contains($s, ',') || preg_match('~^\d{1,3}(\.\d{3})+$~', $s)) $s = str_replace(['.', ','], ['', '.'], $s); // 3.059,00 = 3059
    return is_numeric($s) && $s >= 0 && $s < 1000000 ? round((float)$s, 2) : null;
}
function datum($s) {
    $s = str_replace(' ', '', trim((string)$s));
    foreach (['Y-m-d', 'j.n.Y', 'd.m.Y'] as $f) {
        $d = DateTime::createFromFormat('!'.$f, $s);
        $chyby = DateTime::getLastErrors();
        if ($d && (!$chyby || !$chyby['warning_count'])) return $d->format('Y-m-d');
    }
    return null;
}
function buduce($z) { return array_values(array_filter($z['terminy'], fn($t) => $t['d'] >= date('Y-m-d') && empty($t['x']))); }
function overene($z) { return $z['overene'] >= date('Y-m-d', strtotime('-'.MAX_DNI.' days')); }
