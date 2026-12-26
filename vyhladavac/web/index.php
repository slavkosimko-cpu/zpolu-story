<?php
require __DIR__.'/lib.php';
$von = [];
foreach (nacitaj('zajazdy') as $z) {
    if (empty($z['verejny'])) continue;
    $ok = overene($z);
    foreach (buduce($z) as $t) $von[] = [
        'n'=>$z['nazov'], 's'=>$z['krajina'], 'o'=>$z['miesto'], 'h'=>(int)$z['hviezdy'], 'ck'=>$z['ck'], 'txt'=>$z['text'],
        'v'=>$z['doprava'], 'l'=>$z['odkial'], 'st'=>$z['strava'], 'd'=>$t['d'], 'dni'=>$t['dni'], 'lm'=>!empty($t['lm']),
        'c'=>$ok ? $t['c'] : null, 'p'=>$ok ? $t['p'] : null, 'ov'=>$z['overene'],
        'f'=>$z['foto'] && !empty($z['fotook']) ? 'foto/'.$z['foto'] : ''];
}
$json = json_encode($von, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
header('Cache-Control: no-cache');
?>
<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><title>Vyhľadávač zájazdov – Cestovná agentúra Zpolu</title>
<meta name="description" content="Zájazdy cestovných kancelárií s konečnou cenou vrátane povinných príplatkov."><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Manrope:wght@500;700;800&display=swap"><link rel="stylesheet" href="styl.css"></head><body>
<header><div class="w"><h1>Kam pôjdete na dovolenku?</h1><form id="f">
<label>Krajina<select id="s"></select></label><label>Mesiac odchodu<select id="m"></select></label><label>Doprava<select id="v0"></select></label><label>Strava<select id="st"></select></label>
<label class="r">Konečná cena za osobu do <output id="o"></output><input type="range" id="c"></label><label class="c"><input type="checkbox" id="lm">Len last minute</label><button class="btn g" type="reset">Zrušiť výber</button></form></div></header>
<main class="w"><div class="bar"><h2 id="n" aria-live="polite"></h2><label>Zoradiť<select id="z"><option value="c">Od najlacnejšej</option><option value="d">Podľa termínu</option><option value="h">Podľa hviezdičiek</option></select></label></div><div id="v"></div></main>
<footer><div class="w">Nenašli ste, čo hľadáte? Zavolajte nám: <a href="tel:+421905585456">0905 585 456</a></div></footer><dialog id="g"></dialog>
<script>const Z=<?= $json ?>,STRAVA=<?= json_encode(STRAVA, JSON_UNESCAPED_UNICODE) ?>;</script><script src="hladaj.js"></script></body></html>
