<?php
// Denné sťahovanie zájazdov z CK DAKA. Spúšťa ho plánovač (cron): php stiahni.php, alebo adresa stiahni.php?k=KOD_CRON
// Každé spustenie spracuje najdlhšie nekontrolované zájazdy. Nové uloží ako skryté; náš text, fotku a zverejnenie nemení.
require __DIR__.'/lib.php';
const DAKA = 'https://cestovnakancelariadaka.sk';

function stiahni($url) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>true, CURLOPT_MAXREDIRS=>3, CURLOPT_TIMEOUT=>20, CURLOPT_USERAGENT=>'ZajazdyImport/1.0', CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS]);
    $h = curl_exec($c); $kod = curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
    return [$kod, is_string($h) ? $h : ''];
}
function cisty($s) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }
/** „8. 1. - 10. 1. 2027 · BA, TT · 114,00 €“ → termín; null, ak sa zápis nedá spoľahlivo prečítať. */
function termin($s) {
    if (!preg_match('~^(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4})?\s*(?:[-–]\s*(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4}))?\s*·(?:.*·)?\s*([\d.\s]+,\d{2})\s*€$~u', $s, $m)) return null;
    $rok = $m[3] ?: ($m[6] ?? ''); if (!$rok) return null;
    if (!$m[3] && (int)$m[2] > (int)$m[5]) $rok--;
    $od = datum("$m[1].$m[2].$rok"); $do = !empty($m[6]) ? datum("$m[4].$m[5].$m[6]") : $od; $c = cislo($m[7]);
    if (!$od || !$do || !$c || $do < $od) return null;
    return ['d'=>$od, 'dni'=>(new DateTime($od))->diff(new DateTime($do))->days + 1, 'c'=>$c, 'p'=>0, 'lm'=>false, 'x'=>false];
}
/** Vráti údaje zájazdu alebo text chyby. */
function rozober($h) {
    $nazov = $kat = ''; $cenaLd = null;
    preg_match_all('~<script[^>]*application/ld\+json[^>]*>(.*?)</script>~s', $h, $mm);
    foreach ($mm[1] as $j) {
        $j = json_decode($j, true) ?: [];
        foreach (array_is_list($j) ? $j : [$j] as $x) {
            if (($x['@type'] ?? '') === 'Product') { $nazov = cisty($x['name'] ?? ''); $cenaLd = $x['offers']['price'] ?? $x['offers']['lowPrice'] ?? null; }
            if (($x['@type'] ?? '') === 'BreadcrumbList') $kat = cisty($x['itemListElement'][1]['name'] ?? '');
        }
    }
    if ($nazov === '') return 'chýba názov';
    $t = [];
    if (preg_match('~<select[^>]*id="nd-date".*?</select>~s', $h, $s)) {
        preg_match_all('~<option[^>]*>(.*?)</option>~s', $s[0], $o);
        foreach ($o[1] as $x) { $r = termin(cisty($x)); if (!$r) return 'neznámy zápis termínu: '.cisty($x); $t[] = $r; }
    } elseif (stripos($h, 'nd-book-form') !== false) return 'termíny sa nenašli';
    // Cena sa musí zhodovať s druhým údajom na tej istej stránke, inak ju neprevezmeme.
    if ($t && !in_array((float)$cenaLd, array_column($t, 'c'))) return 'cena nesedí s kontrolným údajom: '.$cenaLd;
    $zoz = function ($k) use ($h) {
        if (!preg_match("~nc-detail-incl-box $k.*?<ul>(.*?)</ul>~s", $h, $s)) return '';
        preg_match_all('~<li>(.*?)</li>~s', $s[1], $l); return implode('; ', array_map('cisty', $l[1]));
    };
    $nie = $zoz('is-out'); $strava = 'podľa ponuky CK';
    foreach (['ultra all inclusive', 'all inclusive', 'plná penzia', 'polpenzia', 'raňajky'] as $x) {
        $re = ['plná penzia'=>'pln\S+ penzi', 'polpenzia'=>'polpenzi', 'raňajky'=>'raňajk'][$x] ?? str_replace(' ', '[ -]', $x);
        if (preg_match("~$re~iu", $nazov)) { $strava = $x; break; }
    }
    if (preg_match('~ alebo ~u', $nazov)) $strava = 'podľa ponuky CK';
    if ($kat === $nazov) $kat = '';
    $txt = cisty(preg_replace('~<(script|style|nav|header|footer).*?</\1>~s', ' ', $h));
    $kat = ['Kenská republika'=>'Keňa', 'Thajské kráľovstvo'=>'Thajsko', 'Vietnamská socialistická republika'=>'Vietnam', 'Azerbajdžanská republika'=>'Azerbajdžan', 'Srbská republika'=>'Srbsko', 'Česká republika'=>'Česko', 'Macedónsko'=>'Severné Macedónsko', 'Bosna Hercegovina'=>'Bosna a Hercegovina'][$kat] ?? $kat;
    if (!$kat) foreach (['Mexiko'=>'Mexiko', 'Paríž'=>'Francúzsko'] as $x => $k) if (str_contains($nazov, $x)) $kat = $k;
    return ['nazov'=>$nazov, 'krajina'=>$kat ?: 'Rôzne', 'terminy'=>$t, 'nezahrna'=>$nie, 'zahrna'=>$zoz('is-in'), 'strava'=>$strava, 'hviezdy'=>preg_match('~\b([1-5])\*~', $nazov, $s) ? (int)$s[1] : 0,
        'doprava'=>preg_match('~vlastn\S+ doprav|doprava - vlastná~iu', $nazov.' '.$nie) ? 'vlastná' : (preg_match('~\bleteck|letenk~iu', $nazov) || preg_match('~\bLetecky\b~u', $txt) && !preg_match('~\bAutobusom\b~u', $txt) ? 'letecky' : 'autobusom')];
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;
if (PHP_SAPI !== 'cli' && (KOD_CRON === '' || !hash_equals(KOD_CRON, is_string($_GET['k'] ?? null) ? $_GET['k'] : ''))) { http_response_code(403); exit; }
header('Content-Type: text/plain; charset=utf-8'); ignore_user_abort(true); @set_time_limit(PHP_SAPI === 'cli' ? 0 : 120);
$zam = fopen(__DIR__.'/data/zamok-import', 'c'); if (!flock($zam, LOCK_EX | LOCK_NB)) exit("Už beží.\n");
[$k, $mapa] = stiahni(DAKA.'/sitemap-sk-zajazdy.xml');
preg_match_all('~<loc>\s*('.preg_quote(DAKA, '~').'/produkt/(\d+)-[\w-]+)\s*</loc>~', $mapa, $m);
$url = array_combine($m[2], $m[1]);
if ($k !== 200 || !$url) exit("Zoznam zájazdov sa nenačítal ($k). Nič sa nezmenilo.\n");
$stav = nacitaj('import');
foreach ($url as $n => $u) $rad[$n] = $stav[$n]['kedy'] ?? 0;
asort($rad); $start = time(); $nove = []; $zle = 0;
foreach ($rad as $n => $kedy) {
    if (time() - $start > (PHP_SAPI === 'cli' ? 1500 : 50) || $kedy > time() - 72000) break; // to isté najviac raz za 20 hodín
    sleep(1); [$k, $h] = stiahni($url[$n]);
    $r = $k === 200 ? rozober($h) : "odpoveď $k";
    $stav[$n] = ['kedy'=>time(), 'chyba'=>is_string($r) ? $r : ''];
    if (is_string($r)) $zle++; else $nove[$n] = $r;
    if ($k === 403 || $k === 429) { echo "CK sťahovanie odmieta ($k), končím.\n"; break; }
}
uprav(function (&$d) use ($nove, $url) {
    foreach ($nove as $n => $r) {
        $id = "daka-$n"; $st = $d[$id] ?? null;
        if (!$st && !$r['terminy']) continue;
        $d[$id] = ['terminy'=>$r['terminy'], 'nezahrna'=>$r['nezahrna'], 'zahrna'=>$r['zahrna'], 'overene'=>date('Y-m-d'), 'odkaz'=>$url[$n], 'auto'=>true]
            + ($st ?? ['nazov'=>$r['nazov'], 'krajina'=>$r['krajina'], 'miesto'=>'', 'ck'=>'CK DAKA', 'hviezdy'=>$r['hviezdy'], 'strava'=>$r['strava'], 'doprava'=>$r['doprava'], 'odkial'=>'', 'text'=>'', 'foto'=>'', 'fotook'=>false, 'verejny'=>false]);
    }
    foreach ($d as $id => &$z) if (!empty($z['auto']) && !isset($url[(int)substr($id, 5)])) $z['terminy'] = [];
});
zapis('import', $stav);
echo 'Načítané: '.count($nove).", chyby: $zle, v ponuke CK: ".count($url)."\n";
foreach ($stav as $n => $s) if ($s['chyba']) echo "- $n: {$s['chyba']}\n";
