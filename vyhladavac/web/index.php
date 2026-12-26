<?php
require __DIR__.'/lib.php';
/** Obrázok krajiny: foto/krajiny/bulharsko.jpg (malé písmená, bez diakritiky, medzera = pomlčka). */
function krajina_foto($k) {
    static $m = [];
    if (isset($m[$k])) return $m[$k];
    $s = strtr(mb_strtolower($k), ['á'=>'a','ä'=>'a','č'=>'c','ď'=>'d','é'=>'e','í'=>'i','ĺ'=>'l','ľ'=>'l','ň'=>'n','ó'=>'o','ô'=>'o','ŕ'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ý'=>'y','ž'=>'z']);
    $s = trim(preg_replace('~[^a-z0-9]+~', '-', $s), '-');
    foreach (['jpg','jpeg','png','webp'] as $p) if (is_file(__DIR__."/foto/krajiny/$s.$p")) return $m[$k] = "foto/krajiny/$s.$p";
    return $m[$k] = '';
}
function miesto_foto($id, $z) {
    static $m = null, $sub = [];
    $m ??= require __DIR__.'/miesta.php';
    foreach ($m as [$k, $re, $s]) {
        if ($k !== '' && $k !== $z['krajina'] || !preg_match("~$re~iu", $z['nazov'])) continue;
        $sub[$s] ??= array_values(preg_grep('~/'.$s.'(-\d+)?\.(jpe?g|png|webp)$~', glob(__DIR__."/foto/miesta/$s*") ?: []));
        if ($sub[$s]) return 'foto/miesta/'.basename($sub[$s][crc32((string)$id) % count($sub[$s])]);
    }
    return '';
}
$von = [];
foreach (nacitaj('zajazdy') as $id => $z) {
    if (empty($z['verejny'])) continue;
    $ok = overene($z); $t = [];
    foreach (buduce($z) as $x) $t[] = ['d'=>$x['d'], 'dni'=>$x['dni'], 'c'=>$ok ? $x['c'] : null, 'p'=>$ok ? $x['p'] : null, 'lm'=>!empty($x['lm'])];
    $f = $z['foto'] && !empty($z['fotook']) ? 'foto/'.$z['foto'] : ''; $kf = $f ? '' : (miesto_foto($id, $z) ?: krajina_foto($z['krajina']));
    if ($t) $von[] = ['n'=>$z['nazov'], 's'=>$z['krajina'], 'o'=>$z['miesto'], 'h'=>(int)$z['hviezdy'], 'ck'=>$z['ck'], 'txt'=>$z['text'],
        'v'=>$z['doprava'], 'l'=>$z['odkial'], 'st'=>$z['strava'], 'ov'=>$z['overene'], 'a'=>!empty($z['auto']),
        'je'=>strucne($z['zahrna'] ?? '', false), 'nie'=>strucne($z['nezahrna'] ?? '', true), 'f'=>$f ?: $kf, 'il'=>$kf !== '', 't'=>$t];
}
$json = json_encode($von, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
header('Cache-Control: no-cache');
?>
<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><title>Vyhľadávač zájazdov – Cestovná agentúra Zpolu</title>
<meta name="description" content="Zájazdy cestovných kancelárií s cenou a termínmi."><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Manrope:wght@500;700;800&display=swap"><link rel="stylesheet" href="styl.css"></head><body>
<header><div class="w"><h1>Kam pôjdete na dovolenku?</h1><form id="f">
<label>Hľadať<input type="search" id="q" placeholder="Hotel alebo miesto"></label><label>Krajina<select id="s"></select></label><label>Mesiac odchodu<select id="m"></select></label><label>Doprava<select id="v0"></select></label><label>Strava<select id="st"></select></label>
<label class="r">Cena za osobu do <output id="o"></output><input type="range" id="c"></label><label class="c"><input type="checkbox" id="lm">Len last minute</label><button class="btn g" type="reset">Zrušiť výber</button></form></div></header>
<main class="w"><div class="bar"><h2 id="n" aria-live="polite"></h2><label>Zoradiť<select id="z"><option value="c">Od najlacnejšej</option><option value="d">Podľa termínu</option><option value="h">Podľa hviezdičiek</option></select></label></div><div id="v"></div><p class="viac"><button class="btn" id="dalsie" hidden>Zobraziť ďalšie</button></p></main>
<footer><div class="w">Nenašli ste, čo hľadáte? Zavolajte nám: <a href="tel:+421905585456">0905 585 456</a></div></footer><dialog id="g"></dialog>
<script>const T=<?= $json ?>,STRAVA=<?= json_encode(STRAVA, JSON_UNESCAPED_UNICODE) ?>;</script><script src="hladaj.js"></script></body></html>
