import { icon } from './icons.js';
import { short, fmt, age, esc, uniq, extraCount, sortNames, sorts, periods } from './model.js';

export const profile = id => `assets/profiles/${id}.webp`;
export const cover = id => `assets/posts/${id}.webp`;
export const avatar = id => `<img class="avatar" src="${profile(id)}" alt="" width="28" height="28" loading="lazy">`;
const options = (list, selected) => Object.entries(list).map(([value,label])=>
  `<option value="${esc(value)}"${selected===value?' selected':''}>${esc(label)}</option>`).join('');
const pairs = values => Object.fromEntries(values.map(v=>[v,v]));
function field(name, label, choices, value, pic='') {
  return `<label class="pick ${value ? 'chosen':''}">${pic ? icon(pic,17):''}
    <select name="${name}" aria-label="${label}">${options(choices,value)}</select>${icon('down',16)}</label>`;
}
export const subs = (items,f) => ({
  '':'Sottonicchia', ...pairs(uniq(items.filter(p=>!f.niche||p.niche===f.niche),'sub'))
});
export function filterBar(items, f, folded) {
  const formats=[['reel','reel','Reels'],['post','photo','Post']];
  return `<form id="filters" class="filters${folded?' folded':''}">
    <button type="button" class="fold" data-action="fold" aria-label="${folded?'Mostra':'Riduci'} filtri" aria-expanded="${!folded}">
      ${icon('funnel',22)}<span>Filtri</span>${icon('down',16)}
    </button>
    <div class="formats" role="group" aria-label="Formato">${formats.map(([val,pic,label])=>
      `<button type="button" data-action="format" data-value="${val}" aria-pressed="${f.type===val}">${icon(pic,22)}${label}</button>`).join('')}</div>
    <div class="choices">
      ${field('niche','Nicchia',{'':'Nicchia',...pairs(uniq(items,'niche'))},f.niche,'layers')}
      ${field('days','Periodo',Object.fromEntries(['1','7','30','90','0'].map(k=>[k,periods[k]])),f.days,'calendar')}
      ${field('sub','Sottonicchia',subs(items,f),f.sub,'branch')}
      ${field('sort','Ordina per',sortNames,f.sort,sorts[f.sort])}
    </div>
    <div class="filter-end">
      <label class="check"><input type="checkbox" name="hide" ${f.hide?'checked':''}><span>Nascondi salvati</span></label>
      <div class="apply-row">
        <button type="button" class="more-filters" data-action="advanced" title="Altri filtri" aria-label="Altri filtri">${icon('tune',20)}${extraCount(f)?`<b>${extraCount(f)}</b>`:''}</button>
        <button class="primary" type="submit">Applica</button>
      </div>
    </div>
  </form>`;
}
export function advanced(items,f) {
  return `<form id="advanced" class="fields">
    <label>Account${field('account','Account',{'':'Tutti gli account',...Object.fromEntries(uniq(items,'handle').map(h=>[h,'@'+h]))},f.account)}</label>
    <label>Lingua${field('language','Lingua',{'':'Tutte le lingue',...pairs(uniq(items,'language'))},f.language)}</label>
    <label>Visualizzazioni minime<input type="number" min="0" max="9999999999" inputmode="numeric" name="minViews" placeholder="0" value="${esc(f.minViews)}"></label>
    <label>Mi piace minimi<input type="number" min="0" max="9999999999" inputmode="numeric" name="minLikes" placeholder="0" value="${esc(f.minLikes)}"></label>
    <div class="btns"><button type="button" class="secondary" data-action="clear-extra">Azzera</button><button class="primary">Applica filtri</button></div></form>`;
}
export const action = (name, label, pic, id='', cls='') => `<button type="button" class="${cls}" data-action="${name}" data-id="${id}">${pic?icon(pic,18):''}${label}</button>`;
export const control = (name,label,pic,id='',cls='') => `<button type="button" data-action="${name}" data-id="${id}" class="icon-btn ${cls}" title="${label}" aria-label="${label}">${icon(pic)}</button>`;
export function saveButton(id, saved) {
  const label=saved?'Rimuovi dai salvati':'Salva in Collezione';
  return `<button type="button" data-action="save" data-id="${id}" class="save icon-btn" aria-pressed="${saved}" aria-label="${label}" title="${label}">${icon('bookmark',22)}</button>`;
}
export function metrics(p) {
  return `<div class="metrics">
    <span title="${fmt(p.views)} visualizzazioni" aria-label="${fmt(p.views)} visualizzazioni">${icon(p.type==='reel'?'play':'photo',17)}${short(p.views)}</span>
    <span title="${fmt(p.likes)} Mi piace" aria-label="${fmt(p.likes)} Mi piace">${icon('heart',16)}${short(p.likes)}</span>
    <span title="${fmt(p.comments)} commenti" aria-label="${fmt(p.comments)} commenti">${icon('comment',16)}${short(p.comments)}</span>
  </div>`;
}
export function card(p, data, i) {
  return `<article class="card" data-post="${p.id}" aria-label="${p.type==='reel'?'Reel':'Post'} di ${esc(p.handle)}">
    ${metrics(p)}
    <div class="visual">
      <button type="button" class="preview" data-action="detail" data-id="${p.id}" aria-label="Apri · ${esc(p.caption)}">
        <img src="${cover(p.id)}" alt="${esc(p.alt)}" width="450" height="548" ${i<2?'loading="eager"':'loading="lazy"'} ${!i?'fetchpriority="high"':''}>
      </button>
      <button type="button" class="byline" data-action="author" data-id="${p.id}">
        ${avatar(p.creator)}<strong>@${esc(p.handle)}</strong><span>·</span><time>${age(p.hours)}</time>
      </button>
      <div class="caption"><p>${esc(p.caption)}</p><small>${esc(p.niche)} · ${esc(p.sub)}</small></div>
    </div>
    <div class="card-foot">
      ${control('more','Altre azioni','more',p.id,data.notes[p.id]?'with-note':'')}
      ${saveButton(p.id,data.saved.includes(p.id))}
      ${control('detail','Espandi contenuto','expand',p.id)}
    </div>
  </article>`;
}
export function collectionBar(data, selected) {
  const tabs = [{key:'all',name:'Tutti i salvati',ids:data.saved},...data.folders];
  return `<div class="folders">${tabs.map(f=>`<button class="folder-chip" data-action="folder" data-key="${esc(f.key)}" aria-pressed="${selected===f.key}">${icon(f.key==='all'?'bookmark':'folder',17)}${esc(f.name)}<b>${f.ids.length}</b></button>`).join('')}
    ${selected!=='all'?control('edit-folder','Modifica raccolta','edit'):''}
    ${action('new-folder','Nuova raccolta','plus','','secondary')}</div>`;
}
export function empty(searching, collection,folder) {
  const filtered=searching||!collection;
  return `<div class="empty">${icon(filtered?'search':'bookmark',36)}
  <h2>${filtered?'Nessun risultato':(folder?'Raccolta vuota':'Nessun contenuto salvato')}</h2>
  <p>${filtered?'Prova una ricerca diversa o modifica i filtri.':(folder?'Usa il menu dei post per aggiungerli alla raccolta.':'Tocca il segnalibro su un contenuto del feed per ritrovarlo qui.')}</p>
  ${action(filtered?'reset':'home',filtered?'Azzera ricerca e filtri':'Esplora il feed','','','primary')}</div>`;
}
export function detail(p, data, position, total) {
  const saved = data.saved.includes(p.id);
  return `<div class="detail-photo">
    <img src="${cover(p.id)}" alt="${esc(p.alt)}">
    ${total>1?control('prev','Precedente','prev')+control('next','Successivo','next'):''}
  </div><div class="detail-body">
    <button type="button" data-action="author" data-id="${p.id}" class="byline">${avatar(p.creator)}<strong>@${esc(p.handle)}</strong><span>·</span>${age(p.hours)}</button>
    <h2 id="dialog-title">${esc(p.caption)}</h2>
    <div class="tags"><span>${p.type==='reel'?'Reel':'Post'}</span><span>${esc(p.niche)}</span><span>${esc(p.sub)}</span></div>
    <dl class="numbers">${[['play','Visualizzazioni',p.views],['heart','Mi piace',p.likes],['comment','Commenti',p.comments]].map(([pic,name,v])=>`<div><dt>${icon(pic,17)}${name}</dt><dd>${fmt(v)}</dd></div>`).join('')}</dl>
    <div class="detail-actions">
    ${action('save',saved?'Salvato':'Salva','bookmark',p.id,saved?'primary marked':'primary')}
    ${control('organize','Organizza in raccolte','folder',p.id,'secondary')}
    ${control('copy','Copia didascalia','copy',p.id,'secondary')}
    ${control('note','Scrivi una nota','edit',p.id,'secondary')}</div>
    ${data.notes[p.id]?`<p class="note">${esc(data.notes[p.id])}</p>`:''}
    <small class="muted">Anteprima con dati di esempio · ${position+1} di ${total}</small>
  </div>`;
}
export function settings(data) {
  return `<div class="settings">
    <section class="group"><h2>Il mio account</h2>
    <button class="row" data-action="account">${avatar(16)}<span>${esc(data.name)}<small>Profilo demo su questo dispositivo</small></span>${icon('edit',18)}</button></section>
    <section class="group"><h2>Aspetto</h2>
      <button class="row" data-action="theme" aria-pressed="${data.dark}">${icon('moon')}<span>Tema scuro</span><span class="toggle"></span></button>
      <button class="row" data-action="change-layout">${icon(data.layout)}<span>Visualizzazione</span><b>${data.layout==='grid'?'Griglia':'Elenco'}</b>${icon('chevrons',17)}</button>
    </section>
    <section class="group"><h2>Contenuti</h2>
      <button class="row" data-action="sources">${icon('user')}<span>Account del feed<small>Esplora i profili di esempio</small></span>${icon('next',18)}</button>
      <button class="row" data-action="help">${icon('help')}<span>Supporto e guida</span>${icon('next',18)}</button>
    </section></div>`;
}
