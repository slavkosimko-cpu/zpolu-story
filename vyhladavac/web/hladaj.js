{
const Z=T.flatMap((t,i)=>t.t.map(d=>({...t,...d,i})));
let kolko=30;const bez=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
const $=i=>document.getElementById(i),e=t=>String(t).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const eur=x=>x.toLocaleString('sk-SK',{minimumFractionDigits:x%1?2:0,maximumFractionDigits:2})+' €';
const sum=z=>z.c===null?null:Math.round((z.c+z.p)*100)/100;
const M=['január','február','marec','apríl','máj','jún','júl','august','september','október','november','december'];
const dat=d=>{const[y,m,x]=d.split('-');return`${+x}. ${+m}. ${y}`};
const dn=n=>n+(n===1?' deň':n<5?' dni':' dní'),hv=h=>h+(h===1?' hviezdička':h<5?' hviezdičky':' hviezdičiek');
const uniq=a=>[...new Set(a)].filter(Boolean);
const op=(i,a,f=x=>x)=>$(i).innerHTML='<option value="">Nerozhoduje</option>'+a.map(x=>`<option value="${e(x)}">${e(f(x))}</option>`).join('');
op('s',uniq(Z.map(z=>z.s)).sort((a,b)=>a.localeCompare(b,'sk')));
op('m',uniq(Z.map(z=>z.d.slice(0,7))).sort(),x=>M[x.slice(5)-1]+' '+x.slice(0,4));
op('v0',uniq(Z.map(z=>z.v)));op('st',STRAVA.slice(1).filter(s=>Z.some(z=>z.st===s)));
const ceny=Z.map(sum).filter(x=>x!==null),max=Math.ceil(ceny.reduce((a,b)=>Math.max(a,b),100)/50)*50,c=$('c');
c.min=Math.floor(ceny.reduce((a,b)=>Math.min(a,b),max-50)/50)*50;c.max=max;c.step=50;c.defaultValue=max;c.value=max;
const foto=z=>z.f?`<img src="${e(z.f)}" alt="${e(z.il?z.s+' – ilustračný obrázok':z.n)}" loading="lazy">${z.il?'<span class="il">Ilustračný obrázok</span>':''}`:`<div class="bez">${e(z.s)}</div>`;
const kde=z=>e([z.s,z.o].filter(Boolean).join(', '));
const cena=z=>z.c===null?'<div class="cena">Cenu overíme<small>zavolajte 0905 585 456</small></div>':`<div class="cena">${eur(sum(z))}<small>${z.a?'základná cena za osobu':'za osobu vrátane povinných príplatkov'}</small></div>`;
function draw(){
 $('o').textContent=eur(+c.value);
 const k={c:(a,b)=>(sum(a)??1e9)-(sum(b)??1e9),d:(a,b)=>a.d.localeCompare(b.d),h:(a,b)=>b.h-a.h}[$('z').value];
 const hl=bez($('q').value.trim());let r=Z.filter(z=>(!hl||bez(z.n+' '+z.s+' '+z.o).includes(hl))&&(!$('s').value||z.s===$('s').value)&&(!$('m').value||z.d.startsWith($('m').value))&&(!$('v0').value||z.v===$('v0').value)&&(!$('st').value||z.st===$('st').value)&&(+c.value===max||sum(z)!==null&&sum(z)<=+c.value)&&(!$('lm').checked||z.lm)).sort(k);
 // jedna karta na zájazd: prvý (najlacnejší alebo najskorší) vyhovujúci termín
 const pocet={};r.forEach(z=>pocet[z.i]=(pocet[z.i]||0)+1);const videne=new Set();r=r.filter(z=>!videne.has(z.i)&&videne.add(z.i));
 $('n').textContent=r.length+(r.length===1?' ponuka':r.length>1&&r.length<5?' ponuky':' ponúk');
 $('dalsie').hidden=r.length<=kolko;
 $('v').innerHTML=r.slice(0,kolko).map(z=>`<article><div class="p">${foto(z)}${z.lm?'<span class="tag">Last minute</span>':''}</div><div class="b"><h3>${e(z.n)}</h3><p>${kde(z)}${z.h?' · '+hv(z.h):''}</p><p><b>${dat(z.d)}</b> · ${dn(z.dni)}${pocet[z.i]>1?'<br>a ďalšie termíny: '+(pocet[z.i]-1):''}</p><p>${e([z.v,z.l,z.st===STRAVA[0]?'':z.st].filter(Boolean).join(' · '))}</p>${cena(z)}<button class="btn" data-i="${Z.indexOf(z)}">Zobraziť zájazd</button></div></article>`).join('')||'<div class="none">Takú ponuku tu nemáme. Uvoľnite výber alebo zavolajte na <b>0905 585 456</b> a zájazd vám nájdeme.</div>';
}
const od=()=>{kolko=30;draw()};$('dalsie').addEventListener('click',()=>{kolko+=30;draw()});$('f').addEventListener('input',od);$('z').addEventListener('change',draw);$('f').addEventListener('submit',x=>x.preventDefault());$('f').addEventListener('reset',()=>setTimeout(od));
$('v').addEventListener('click',x=>{const b=x.target.closest('button');if(!b)return;const z=Z[b.dataset.i],r=(a,t)=>t?`<dt>${a}</dt><dd>${t}</dd>`:'';
 $('g').innerHTML='<div class="p">'+foto(z)+'</div>'+`<div class="d"><h2>${e(z.n)}</h2><p class="txt">${e(z.txt)}</p><dl>${r('Miesto',kde(z))}${r('Termín',dat(z.d)+', '+dn(z.dni))}${r('Ďalšie termíny',Z.filter(x=>x.i===z.i&&x!==z).map(x=>dat(x.d)+', '+dn(x.dni)+(x.c===null?'':' – '+eur(sum(x)))).join('<br>'))}${r('Doprava',e([z.v,z.l].filter(Boolean).join(', ')))}${r('Strava',z.st===STRAVA[0]?'':e(z.st))}${r('Organizátor',e(z.ck))}${z.c===null?'':r('Základná cena',eur(z.c))+(z.a?'':r('Povinné príplatky',eur(z.p)))+r('Cena overená',dat(z.ov))}${r('V cene je',e(z.je))}${r('V cene nie je',e(z.nie))}</dl>${cena(z)}<p>Voľné miesta a cenu pred objednaním potvrdíme v cestovnej kancelárii.</p><div class="a"><a class="btn" href="tel:+421905585456">Zavolať 0905 585 456</a><a class="btn" href="mailto:agentura@zpolu.sk?subject=${encodeURIComponent('Dopyt: '+z.n+', '+dat(z.d))}">Napísať e-mail</a><button class="btn x" id="cl">Späť na zájazdy</button></div></div>`;
 $('g').showModal();$('cl').onclick=()=>$('g').close()});
draw();
}
