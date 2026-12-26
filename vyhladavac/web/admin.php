<?php
require __DIR__.'/lib.php';
session_name('zajazdy');
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Strict', 'secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: DENY'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$_SESSION['t'] ??= bin2hex(random_bytes(16));
$ucet = nacitaj('ucet'); $chyba = ''; $som = !empty($_SESSION['ok']); $form = null;
function spat($s = '', $q = '') { if ($s) $_SESSION['sprava'] = $s; header('Location: admin.php'.$q); exit; }
function pole($k) { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['t'], pole('t'))) spat('Stránka bola otvorená pridlho, skúste to znova.');
    $a = pole('a');
    if ($a === 'nastav' && !$ucet) {
        if (KOD === '' || !hash_equals(KOD, pole('kod'))) { sleep(2); $chyba = 'Kód nesedí.'; }
        elseif (strlen(pole('heslo')) < 10) $chyba = 'Heslo musí mať aspoň 10 znakov.';
        else { zapis('ucet', ['h'=>password_hash(pole('heslo'), PASSWORD_DEFAULT), 'zle'=>0, 'do'=>0]); session_regenerate_id(true); $_SESSION['ok'] = 1; spat('Heslo je nastavené.'); }
    } elseif ($a === 'login' && $ucet) {
        if ($ucet['do'] > time()) $chyba = 'Priveľa pokusov. Skúste o 15 minút.';
        elseif (password_verify(pole('heslo'), $ucet['h'])) { $ucet['zle'] = 0; zapis('ucet', $ucet); session_regenerate_id(true); $_SESSION['ok'] = 1; spat(); }
        else { if (++$ucet['zle'] >= 8) { $ucet['zle'] = 0; $ucet['do'] = time() + 900; } zapis('ucet', $ucet); $chyba = 'Heslo nesedí.'; }
    } elseif ($som) {
        $id = pole('id');
        if ($a === 'von') { session_destroy(); header('Location: admin.php'); exit; }
        if ($a === 'over') { uprav(function (&$d) use ($id) { if (isset($d[$id])) $d[$id]['overene'] = date('Y-m-d'); }); spat('Cena je označená ako dnes overená.'); }
        if ($a === 'vsetky') { $n = uprav(function (&$d) { $n = 0; foreach ($d as &$z) if (!empty($z['auto']) && !$z['verejny'] && buduce($z)) { $z['verejny'] = true; $n++; } return $n; }); spat("Zverejnené zájazdy: $n."); }
        if ($a === 'zmaz') { uprav(function (&$d) use ($id) { unset($d[$id]); }); spat('Zájazd je vymazaný.'); }
        if ($a === 'uloz') {
            $z = ['foto'=>''];
            foreach (['nazov','krajina','miesto','ck','doprava','odkial','strava','text','odkaz'] as $k) $z[$k] = mb_substr(pole($k), 0, $k === 'text' ? 6000 : 300);
            $z['hviezdy'] = max(0, min(5, (int)pole('hviezdy')));
            $z['verejny'] = isset($_POST['verejny']); $z['fotook'] = isset($_POST['fotook']); $z['terminy'] = []; $zle = [];
            if ($z['nazov'] === '' || $z['krajina'] === '' || $z['ck'] === '') $zle[] = 'Vyplňte názov, krajinu a cestovnú kanceláriu.';
            if (!in_array($z['doprava'], DOPRAVA, true) || !in_array($z['strava'], STRAVA, true)) $zle[] = 'Vyberte dopravu a stravu.';
            if ($z['odkaz'] !== '' && !preg_match('~^https?://~i', $z['odkaz'])) $zle[] = 'Odkaz musí začínať na https://';
            foreach ((array)($_POST['td'] ?? []) as $i => $td) {
                $h = fn($k) => is_string($_POST[$k][$i] ?? null) ? trim($_POST[$k][$i]) : '';
                if (!is_string($td) || trim($td) === '' && $h('tc') === '') continue;
                $t = ['d'=>datum($td), 'dni'=>(int)$h('tn'), 'c'=>cislo($h('tc')), 'p'=>cislo($h('tp') === '' ? 0 : $h('tp')), 'lm'=>$h('ts') === 'l', 'x'=>$h('ts') === 'x'];
                if (!$t['d'] || $t['dni'] < 1 || !$t['c'] || $t['p'] === null) $zle[] = 'Termín '.((int)$i + 1).': skontrolujte dátum, počet dní a cenu.';
                $z['terminy'][] = $t;
            }
            if ($z['verejny'] && !$z['terminy']) $zle[] = 'Zverejnený zájazd potrebuje aspoň jeden termín.';
            $novafoto = '';
            $u = $_FILES['foto'] ?? null;
            if (!$zle && $u && $u['error'] !== UPLOAD_ERR_NO_FILE) {
                $typ = $u['error'] === 0 ? @getimagesize($u['tmp_name']) : false;
                $pr = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'][$typ[2] ?? 0] ?? '';
                if (!$pr || $u['size'] > 8e6) $zle[] = 'Fotka musí byť JPG, PNG alebo WEBP do 8 MB.';
                else { $novafoto = bin2hex(random_bytes(8)).'.'.$pr; if (!move_uploaded_file($u['tmp_name'], __DIR__.'/foto/'.$novafoto)) $zle[] = 'Fotku sa nepodarilo uložiť.'; }
            }
            if ($zle) { $chyba = implode(' ', $zle); $form = $z + ['id'=>$id]; }
            else {
                usort($z['terminy'], fn($x, $y) => strcmp($x['d'], $y['d']));
                uprav(function (&$d) use ($id, $z, $novafoto) {
                    $id = isset($d[$id]) ? $id : bin2hex(random_bytes(6));
                    $z['foto'] = $novafoto ?: ($d[$id]['foto'] ?? '');
                    $z['overene'] = isset($_POST['overene']) ? date('Y-m-d') : ($d[$id]['overene'] ?? '2000-01-01');
                    $d[$id] = $z + ($d[$id] ?? []);
                });
                spat('Zájazd je uložený.');
            }
        }
    }
}
$token = '<input type="hidden" name="t" value="'.e($_SESSION['t']).'">';
$sprava = $_SESSION['sprava'] ?? ''; unset($_SESSION['sprava']);
$data = $som ? nacitaj('zajazdy') : [];
if (!$form && isset($_GET['novy'])) $form = ['id'=>'', 'verejny'=>true, 'terminy'=>[]];
if (!$form && is_string($_GET['id'] ?? null) && isset($data[$_GET['id']])) $form = $data[$_GET['id']] + ['id'=>$_GET['id']];
$dat = fn($d) => $d === null ? '' : date('j. n. Y', strtotime($d));
$vstup = fn($k, $n, $x = '') => '<label>'.$n.'<input name="'.$k.'" value="'.e($form[$k] ?? '').'" '.$x.'></label>';
$vyber = function ($k, $n, $a) use (&$form) { $s = '<label>'.$n.'<select name="'.$k.'">'; foreach ($a as $x) $s .= '<option'.(($form[$k] ?? '') === $x ? ' selected' : '').'>'.e($x).'</option>'; return $s.'</select></label>'; };
?>
<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><title>Správa zájazdov</title><meta name="viewport" content="width=device-width,initial-scale=1"><style>
*{box-sizing:border-box;min-width:0}body{margin:0;background:#f6efe4;color:#16241c;font:500 19px/1.5 Arial,sans-serif}main{max-width:1050px;margin:auto;padding:24px 18px 60px}h1{font-size:34px;margin:0 0 18px}h2{font-size:26px;margin:30px 0 10px}
label{display:block;font-weight:700}input:not([type=checkbox]),select,textarea{display:block;width:100%;min-height:54px;font:500 19px Arial,sans-serif;padding:10px 12px;border:2px solid #718578;border-radius:8px;background:#fff;color:#16241c;margin-top:4px}textarea{min-height:150px}
.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-bottom:16px}.t{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;background:#fff;padding:14px;border-radius:10px;margin-bottom:12px}
button,.btn{display:inline-block;min-height:54px;border:0;border-radius:8px;background:#1f4534;color:#fff;font:700 19px Arial,sans-serif;padding:13px 22px;cursor:pointer;text-decoration:none}.o{background:#b0491f}.s{background:#fff;color:#1f4534;border:2px solid #1f4534}.k{display:flex;flex-wrap:wrap;gap:12px;align-items:center}
.z{background:#fff;border-radius:12px;padding:18px;margin-top:14px}.z h3{font-size:24px;margin:0}.z p{margin:4px 0 12px}.zle{color:#a02a10;font-weight:700}.msg{background:#1f4534;color:#fff;padding:14px;border-radius:8px}.err{background:#a02a10;color:#fff;padding:14px;border-radius:8px}
.ch{display:flex;gap:12px;align-items:center;margin:14px 0}.ch input{width:30px;height:30px;flex:none}form.i{display:inline}:focus-visible{outline:4px solid #e08a5e;outline-offset:2px}</style></head><body><main>
<?php if ($sprava) echo '<p class="msg" role="status">'.e($sprava).'</p>'; if ($chyba) echo '<p class="err" role="alert">'.e($chyba).'</p>'; ?>
<?php if (!$som): ?>
<h1>Správa zájazdov</h1><form method="post"><?= $token ?>
<?php if (!$ucet): ?><input type="hidden" name="a" value="nastav"><div class="g"><label>Kód na prvé nastavenie<input name="kod" autocomplete="off"></label><label>Nové heslo (aspoň 10 znakov)<input type="password" name="heslo" autocomplete="new-password"></label></div><button>Nastaviť heslo</button>
<?php else: ?><input type="hidden" name="a" value="login"><div class="g"><label>Heslo<input type="password" name="heslo" autocomplete="current-password" autofocus></label></div><button>Prihlásiť</button><?php endif ?></form>
<?php elseif ($form): ?>
<h1><?= $form['id'] ? 'Upraviť zájazd' : 'Nový zájazd' ?></h1><form method="post" enctype="multipart/form-data"><?= $token ?><input type="hidden" name="a" value="uloz"><input type="hidden" name="id" value="<?= e($form['id']) ?>">
<div class="g"><?= $vstup('nazov','Názov hotela alebo zájazdu').$vstup('krajina','Krajina').$vstup('miesto','Miesto').$vstup('ck','Cestovná kancelária').$vstup('hviezdy','Hviezdičky (0 až 5)','type="number" min="0" max="5"').$vyber('strava','Strava',STRAVA).$vyber('doprava','Doprava',DOPRAVA).$vstup('odkial','Odkiaľ (napr. Bratislava)').$vstup('odkaz','Odkaz na zájazd v CK (vidíš len ty)','type="url"') ?></div>
<label>Náš vlastný text<textarea name="text"><?= e($form['text'] ?? '') ?></textarea></label>
<h2>Termíny a ceny za osobu</h2><div id="ter"><?php $tt = $form['terminy']; $tt[] = []; foreach ($tt as $t): ?><div class="t"><label>Odchod<input name="td[]" placeholder="1. 7. 2027" value="<?= e(isset($t['d']) ? $dat($t['d']) : '') ?>"></label><label>Počet dní<input name="tn[]" inputmode="numeric" value="<?= e($t['dni'] ?? '') ?>"></label><label>Cena €<input name="tc[]" inputmode="decimal" value="<?= e($t['c'] ?? '') ?>"></label><label>Povinné príplatky €<input name="tp[]" inputmode="decimal" value="<?= e($t['p'] ?? '') ?>"></label><label>Stav<select name="ts[]"><option value="">Voľné</option><option value="l"<?= !empty($t['lm']) ? ' selected' : '' ?>>Last minute</option><option value="x"<?= !empty($t['x']) ? ' selected' : '' ?>>Vypredané</option></select></label></div><?php endforeach ?></div>
<button type="button" class="s" onclick="const p=document.getElementById('ter'),n=p.lastElementChild.cloneNode(true);n.querySelectorAll('input,select').forEach(x=>x.value='');p.append(n);n.querySelector('input').focus()">Pridať ďalší termín</button>
<h2>Fotka</h2><?php if (!empty($form['foto'])) echo '<p>Fotka je nahraná. Nová ju nahradí.</p>' ?><label>Vybrať fotku<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
<label class="ch"><input type="checkbox" name="fotook"<?= !empty($form['fotook']) ? ' checked' : '' ?>>Fotku smieme použiť (súhlas hotela alebo CK). Bez toho sa neukáže.</label>
<h2>Uloženie</h2><label class="ch"><input type="checkbox" name="overene">Ceny a termíny som dnes overil v CK</label><label class="ch"><input type="checkbox" name="verejny"<?= !empty($form['verejny']) ? ' checked' : '' ?>>Ukázať na webe</label>
<div class="k"><button class="o">Uložiť zájazd</button><a class="btn s" href="admin.php">Späť bez uloženia</a></div></form>
<?php else: $stare = array_filter($data, fn($z) => $z['verejny'] && buduce($z) && $z['overene'] < date('Y-m-d')); ?>
<h1>Správa zájazdov</h1><div class="k"><a class="btn o" href="?novy">Pridať zájazd</a><a class="btn s" href="./">Pozrieť web</a><form method="post" class="i"><?= $token ?><button class="s" name="a" value="von">Odhlásiť</button></form></div>
<?php $skryte = count(array_filter($data, fn($z) => !empty($z['auto']) && !$z['verejny'] && buduce($z))); if ($skryte): ?><form method="post" onsubmit="return confirm('Zverejniť <?= $skryte ?> stiahnutých zájazdov? Najprv musí CK súhlasiť.')"><?= $token ?><p><?= $skryte ?> stiahnutých zájazdov čaká na zverejnenie. <button class="o" name="a" value="vsetky">Zverejniť stiahnuté</button></p></form><?php endif ?>
<h2><?= count($data) ?> v databáze, dnes treba overiť: <?= count($stare) ?></h2>
<?php uasort($data, fn($x, $y) => strcmp($x['overene'], $y['overene'])); foreach ($data as $id => $z): $b = buduce($z); ?>
<div class="z"><h3><?= e($z['nazov']) ?></h3><p><?= e($z['krajina'].' · '.$z['ck']) ?> · voľné termíny: <?= count($b) ?><br><?php
if (!$z['verejny']) echo 'Skrytý na webe'; elseif (!$b) echo '<span class="zle">Bez voľného termínu, na webe sa neukazuje</span>';
elseif ($z['overene'] >= date('Y-m-d')) echo 'Cena dnes overená'; else echo '<span class="zle">'.($z['overene'] < '2001' ? 'Cena zatiaľ neoverená' : 'Naposledy overené '.$dat($z['overene'])).(overene($z) ? '' : ' – zákazník cenu nevidí').'</span>'; if (!empty($z['nezahrna'])) echo '<br>V cene nie je: '.e(mb_strimwidth($z['nezahrna'], 0, 260, '…')); ?></p>
<div class="k"><?php if ($z['odkaz']) echo '<a class="btn s" target="_blank" rel="noopener noreferrer" href="'.e($z['odkaz']).'">Otvoriť v CK</a>' ?><form method="post" class="i"><?= $token ?><input type="hidden" name="id" value="<?= e($id) ?>"><button name="a" value="over">Cena sedí</button></form><a class="btn s" href="?id=<?= e($id) ?>">Upraviť</a><form method="post" class="i" onsubmit="return confirm('Naozaj vymazať tento zájazd?')"><?= $token ?><input type="hidden" name="id" value="<?= e($id) ?>"><button class="s" name="a" value="zmaz">Vymazať</button></form></div></div>
<?php endforeach; endif ?></main></body></html>
