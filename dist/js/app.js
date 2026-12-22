import { posts } from './demo.js';
import { icon } from './icons.js';
import { defaultFilters, filterPosts, toggleSave, assignFolders, clean, custom, esc, periods, sortNames } from './model.js';
import { loadWorkspace, persist } from './store.js';
import { filterBar, card, collectionBar, empty, settings, detail, action, control, advanced, avatar } from './views.js';

const $ = (sel, root=document) => root.querySelector(sel);
const $$ = (sel, root=document) => [...root.querySelectorAll(sel)];
const dialog = $('#dialog'), query = $('#query'), popup = $('#popup'), toast = $('#toast');
const names = {feed:'Feed', collezione:'Collezione', impostazioni:'Impostazioni'};
const data = loadWorkspace(posts.map(p=>p.id));
const mobile = matchMedia('(max-width: 760px)');
let page, current=[], folder='all', filters={...defaultFilters}, draft={...filters}, folded=mobile.matches;
let focusPost=null, noticeTimer, opener, popupButton, lastFocus, pageSize=12;
const findPost = id=>posts.find(p=>p.id===Number(id));
const findFolder = key=>data.folders.find(f=>f.key===key);
const activeFolder = ()=>findFolder(folder);
const store = () => {
  if (!persist(data)) notify('Salvataggio disponibile solo in questa scheda.');
};

function hidePopup(restore=false) {
  popup.hidden=true;
  popupButton?.setAttribute('aria-expanded','false');
  if (restore) popupButton?.focus();
  popupButton=null;
}
function notify(message, button='') {
  clearTimeout(noticeTimer);
  (dialog.open ? dialog : document.body).append(toast);
  toast.innerHTML = `${icon('check',18)}<span>${esc(message)}</span>${button}`;
  toast.hidden=false;
  noticeTimer=setTimeout(()=>{toast.hidden=true},3600);
}
function shell() {
  const html = document.documentElement;
  html.classList.toggle('compact',data.compact);
  html.dataset.theme=data.dark?'dark':'light';
  $('#my-name').textContent=data.name;
  $('#saved-count').textContent=data.saved.length;
  $('#sidebar [data-action="theme"]').setAttribute('aria-pressed',data.dark);
  const sidebarButton=$('[data-action="sidebar"]');
  const label=data.compact?'Espandi menu':'Riduci menu';
  sidebarButton.title=label;
  sidebarButton.setAttribute('aria-label',label);
  for(const n of $$('.sections a')){
    if (n.dataset.page===page) n.setAttribute('aria-current','page');
    else n.removeAttribute('aria-current');
  }
  for(const btn of $$('.view-toggle button')) btn.setAttribute('aria-pressed',btn.dataset.action===data.layout);
  $('.head-actions').hidden=page==='impostazioni';
  $('#title').textContent=names[page];
  $('#search kbd').hidden=!!query.value;
  $('[data-action="clear"]').hidden=!query.value;
}

function renderBar() {
  $('#toolbar').innerHTML=page==='feed'?filterBar(posts,draft,folded):
    page==='collezione'?collectionBar(data,folder):'';
}
function results() {
  const host=$('#results'), active=$('#active');
  const searching=query.value.trim()!=='';
  const collection=page==='collezione';
  const members=collection?(activeFolder()?.ids??data.saved):null;
  current=filterPosts(posts,filters,query.value,data.saved,members);
  const summary = [filters.type==='all'||!filters.type?'Tutti i formati':filters.type==='reel'?'Reels':'Post',
    filters.niche,filters.sub,filters.account?'@'+filters.account:'',periods[filters.days],sortNames[filters.sort],
    filters.language, filters.minViews?'≥ '+filters.minViews+' visualizzazioni':'',
    filters.minLikes?'≥ '+filters.minLikes+' Mi piace':'',filters.hide?'Salvati nascosti':''].filter(Boolean);
  const applied = page==='feed'&&(custom(filters)||folded);
  active.hidden=page==='impostazioni'||!(searching||applied);
  active.innerHTML=active.hidden?'':`<span><strong>${current.length} ${current.length===1?'risultato':'risultati'}</strong>${applied?' · '+esc(summary.join(' · ')):''}</span>${searching||custom(filters)?action('reset','Azzera','clear'):''}`;
  host.className=page==='impostazioni'?'':`posts ${data.layout}`;
  host.innerHTML=page==='impostazioni'?settings(data):current.length
    ?current.slice(0,pageSize).map((p,i)=>card(p,data,i)).join('')
    :empty(searching,collection,folder!=='all');
  $('#end').innerHTML=page==='impostazioni'||!current.length?'':(current.length>pageSize?
    action('load','Mostra altri','','','secondary'):'<small>Contenuti e statistiche di esempio</small>');
  $('#status').textContent=page==='impostazioni'?'':current.length+(current.length===1?' risultato':' risultati');
}
function render() {hidePopup();shell();renderBar();results()}
function openMenu(open) {
  const aside=$('#sidebar');
  document.body.classList.toggle('menu-open',open);
  $('#shade').hidden=!open;
  $('[data-action="menu"]').setAttribute('aria-expanded',open);
  aside.inert=mobile.matches&&!open;
  $('#main').inert=open;
  $('.mobile-top').inert=open;
  if(open) $('.close-mobile').focus();
  else if(mobile.matches&&aside.contains(document.activeElement)) $('[data-action="menu"]').focus();
}
function route() {
  const hash=location.hash.slice(1);
  if(hash==='main') return;
  if(dialog.open) dialog.close();
  page=Object.hasOwn(names,hash)?hash:'feed';
  query.value=''; folder='all'; pageSize=12;
  draft={...filters};
  openMenu(false); render(); window.scrollTo(0,0);
}
function go(name) {
  const target='#'+name;
  if(location.hash===target) route(); else location.hash=target;
}
function applyFilters() {
  filters={...draft}; pageSize=12;
  if(mobile.matches) folded=true;
  render();
}
function reset() {
  query.value='';
  if (page==='feed') filters={...defaultFilters};
  draft={...filters};
  render();
}
function readDraft() {
  const form=$('#filters');
  if (!form) return;
  const fields=new FormData(form);
  draft={...draft,...Object.fromEntries(fields),hide:fields.has('hide')};
}
function show(title, content, style='') {
  if(!dialog.open) opener=popupButton??document.activeElement;
  hidePopup();
  if (dialog.contains(toast)) {toast.hidden=true;document.body.append(toast)}
  dialog.className=style;
  dialog.innerHTML=`${control('close','Chiudi','x','','close-dialog')}${title?`<h2 id="dialog-title">${esc(title)}</h2>`:''}${content}`;
  if(!dialog.open) dialog.showModal();
  dialog.scrollTop=0;
  $('input[autofocus], textarea[autofocus]',dialog)?.focus();
}
dialog.addEventListener('close',()=>{
  if (dialog.open) return;
  if (dialog.contains(toast)) {document.body.append(toast);toast.hidden=true}
  (opener?.isConnected?opener:$('#main')).focus({preventScroll:true});
  focusPost=null;
});
dialog.addEventListener('click',e=>{
  if(e.target!==dialog)return;
  const r=dialog.getBoundingClientRect();
  if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom) dialog.close();
});
function showDetail(p) {
  if (!p) return;
  focusPost=p;
  const pos=current.indexOf(p);
  show('',detail(p,data,Math.max(0,pos),pos<0?1:current.length),'detail');
}
function step(direction) {
  const i=current.indexOf(focusPost);
  if (current.length>1 && i!==-1) showDetail(current[(i+direction+current.length)%current.length]);
}
function more(btn,id) {
  if (popupButton===btn) return hidePopup();
  hidePopup();
  popupButton=btn;
  btn.setAttribute('aria-expanded','true');
  popup.innerHTML=action('organize','Organizza in raccolte','folder',id)+action('note',data.notes[id]?'Modifica nota':'Aggiungi nota','edit',id)
    +action('copy','Copia didascalia','copy',id)+action('author','Vedi account','user',id);
  popup.hidden=false;
  const b=btn.getBoundingClientRect();
  const w=popup.offsetWidth, h=popup.offsetHeight;
  popup.style.left=Math.max(10,Math.min(b.left,window.innerWidth-w-12))+'px';
  popup.style.top=(b.bottom+h+10>window.innerHeight?b.top-h-4:b.bottom+4)+'px';
  $('button',popup).focus({preventScroll:true});
}
function save(id) {
  const saved=toggleSave(data,id);
  const node=lastFocus?.closest('.card');
  const detailOpen=dialog.open&&dialog.classList.contains('detail');
  store();shell();
  if(page==='collezione'||filters.hide) {
    renderBar();results();
  } else {
    const btn=$('[data-post="'+id+'"] .save');
    if (btn) {
      btn.setAttribute('aria-pressed',saved);
      btn.title=saved?'Rimuovi dai salvati':'Salva in Collezione';
      btn.setAttribute('aria-label',btn.title);
    }
  }
  if(detailOpen) {
    if(current.includes(findPost(id)))showDetail(findPost(id));
    else dialog.close();
  } else if (node&&!node.isConnected) $('#main').focus({preventScroll:true});
  notify(saved?'Salvato in Collezione':'Rimosso dalla Collezione',saved?action('organize','Organizza','',id):'');
}
function organize(id) {
  show('Organizza in raccolte',`<form id="organize" class="fields" data-id="${id}">
    <div class="folder-checks">${data.folders.map(f=>`<label class="check"><input type="checkbox" name="keys" value="${esc(f.key)}" ${f.ids.includes(id)?'checked':''}>${icon('folder',18)}${esc(f.name)}</label>`).join('')}</div>
    <label>Nuova raccolta<input name="name" placeholder="Nome della raccolta" maxlength="35"></label>
    <p class="muted">Il contenuto rimane anche in Tutti i salvati.</p>
    <button class="primary">Salva</button></form>`);
}
function editFolder(edit=false) {
  const f=edit?activeFolder():null;
  show(f?'Modifica raccolta':'Nuova raccolta',`<form class="fields" id="folder-form" data-key="${f?.key??''}">
    <label>Nome della raccolta<input name="name" value="${esc(f?.name??'')}" placeholder="Es. Idee per i reel" maxlength="35" autofocus required></label>
    <div class="btns">${f?action('delete-folder','Elimina','trash','','danger'):''}<button class="primary">${f?'Salva':'Crea raccolta'}</button></div></form>`);
}
function sources(id) {
  const people=[...new Map(posts.map(p=>[p.creator,p])).values()];
  const header=id?findPost(id):null;
  const items=header?[header]:people;
  show(header?'Account':'Account del feed',`<div class="sources">${items.map(p=>`<button class="row" data-action="filter-account" data-id="${p.id}">${avatar(p.creator)}<span>@${esc(p.handle)}<small>${esc(p.niche)} · ${esc(p.sub)}</small></span>${icon('next',19)}</button>`).join('')}</div>
  ${header?action('filter-account','Vedi tutti i contenuti','grid',id,'primary'):''}`);
}
function editNote(id) {
  show('Nota personale',`<form class="fields" id="note" data-id="${id}"><label>Appunti sul contenuto<textarea name="note" rows="5" maxlength="1500" placeholder="Cosa vuoi ricordare?" autofocus>${esc(data.notes[id]??'')}</textarea></label><button class="primary">Salva nota</button></form>`);
}
function account() {
  show('Il mio account',`<form class="fields" id="account"><label>Nome visualizzato<input name="name" required maxlength="42" value="${esc(data.name)}"></label><p class="muted">Profilo demo. Il nome, le raccolte e le note restano in questo browser.</p><button class="primary">Salva</button></form>`);
}
function help() {
  show('Supporto',`<div class="help">
    <details open><summary>Come funziona il feed?</summary><p>Scegli Reels o Post. Imposta nicchia, periodo e ordine, poi premi Applica. Il pulsante con i cursori apre i filtri per account, lingua e interazioni.</p></details>
    <details><summary>Come salvo un contenuto?</summary><p>Usa il segnalibro sotto la foto. Dal menu con i tre puntini puoi aggiungere una nota o assegnare il contenuto a più raccolte.</p></details>
    <details><summary>Da dove arrivano i dati?</summary><p>Questa anteprima usa copertine, profili e statistiche di esempio. Non è collegata a Instagram. I reel mostrano solo la copertina.</p></details>
    <details><summary>Quali scorciatoie posso usare?</summary><p>Premi / per cercare, Esc per chiudere e i tasti freccia per scorrere le anteprime.</p></details>
  </div>`);
}
async function copyCaption(id) {
  const text=findPost(id).caption;
  hidePopup(true);
  try {await navigator.clipboard.writeText(text);notify('Didascalia copiata')}
  catch {show('Copia didascalia',`<textarea rows="4" readonly>${esc(text)}</textarea>`);$('textarea',dialog).select()}
}

function setLayout(layout) {
  data.layout=layout;store();shell();results();
}
function setFormat(type) {
  const wasFolded=folded;
  draft={...draft,type};
  applyFilters();
  if(!wasFolded&&mobile.matches) {folded=false;renderBar()}
}
const actions={
  menu:()=>openMenu(true), 'close-menu':()=>openMenu(false),
  sidebar:()=>{data.compact=!data.compact;store();shell()},
  theme:()=>{data.dark=!data.dark;store();shell();if(page==='impostazioni') results()},
  grid:()=>setLayout('grid'), list:()=>setLayout('list'),
  'change-layout':()=>setLayout(data.layout==='list'?'grid':'list'),
  fold:()=>{folded=!folded;draft={...filters};renderBar();results()},
  format:(_,btn)=>setFormat(btn.dataset.value),
  advanced:()=>{readDraft();show('Altri filtri',advanced(posts,draft))},
  'clear-extra':()=>{for(const field of $$('#advanced input, #advanced select'))field.value=''},
  reset,clear:()=>{query.value='';shell();results();query.focus()},
  save,organize,account,help,copy:copyCaption, note:editNote,
  close:()=>dialog.close(), more:(id,btn)=>more(btn,id), detail:id=>showDetail(findPost(id)),
  next:()=>step(1), prev:()=>step(-1), author:sources,sources:()=>sources(),
  'filter-account':id=>{
    filters={...defaultFilters,type:'',account:findPost(id).handle,days:'0'};
    if(dialog.open)dialog.close();
    go('feed');
  },
  home:()=>{filters={...defaultFilters};go('feed')},
  folder:(_,btn)=>{folder=btn.dataset.key;query.value='';render()},
  'new-folder':()=>editFolder(), 'edit-folder':()=>editFolder(true),
  'delete-folder':()=>show('Elimina raccolta',`<p>Vuoi eliminare “${esc(activeFolder().name)}”? I contenuti rimarranno in Tutti i salvati.</p><div class="btns">${action('close','Annulla','','','secondary')}${action('confirm-delete','Elimina','trash','','danger')}</div>`),
  'confirm-delete':()=>{data.folders=data.folders.filter(f=>f.key!==folder);folder='all';store();dialog.close();render();notify('Raccolta eliminata')},
  load:()=>{pageSize+=12;results()}
};
document.addEventListener('click',e=>{
  const btn=e.target.closest('[data-action]');
  if (!popup.hidden&&!popup.contains(e.target)&&popupButton!==btn) hidePopup();
  if(e.target.closest('a[href^="#"]')) {
    openMenu(false);
    if(e.target.closest('a').hash===location.hash) route();
  }
  if(!btn)return;
  lastFocus=btn;
  if(toast.contains(btn))toast.hidden=true;
  actions[btn.dataset.action]?.(Number(btn.dataset.id),btn);
});

document.addEventListener('change',e=>{
  if(!e.target.closest('#filters'))return;
  readDraft();
  if(e.target.name==='niche')draft.sub='';
  if(e.target.name==='sub' && draft.sub)draft.niche=posts.find(p=>p.sub===draft.sub).niche;
  const name=e.target.name;
  renderBar();
  $('#filters').elements.namedItem(name)?.focus({preventScroll:true});
});
document.addEventListener('submit',e=>{
  e.preventDefault();
  const form=e.target, fields=new FormData(form);
  const values=Object.fromEntries(fields);
  if(form.id==='filters'){readDraft();applyFilters();return}
  if(form.id==='advanced'){
    draft={...draft,...values};dialog.close();applyFilters();return;
  }
  const name=values.name?.trim();
  if(values.name!==undefined) {
    const invalid=(!name&&(form.id!=='organize'||values.name.length>0));
    const existing=form.id!=='account'&&data.folders.some(f=>clean(f.name)===clean(name)&&f.key!==form.dataset.key);
    if(invalid||existing){
      const input=form.elements.namedItem('name');
      input.setCustomValidity(existing?'Esiste già una raccolta con questo nome.':'Inserisci un nome.');
      input.reportValidity();input.oninput=()=>input.setCustomValidity('');return;
    }
  }
  const id=Number(form.dataset.id);
  if(form.id==='note'){
    if(values.note.trim())data.notes[id]=values.note.trim();else delete data.notes[id];
  }
  if(form.id==='account')data.name=name;
  if(form.id==='organize'||form.id==='folder-form'){
    const keys=fields.getAll('keys');
    if(name){
      const old=findFolder(form.dataset.key);
      if(old)old.name=name;
      else{
        const key='f'+Date.now();
        data.folders.push({key,name,ids:[]});
        if(form.id==='folder-form') {folder=key;query.value=''}
        else keys.push(key);
      }
    }
    if(form.id==='organize')assignFolders(data,id,keys);
  }
  store();render();
  if(focusPost&&current.includes(focusPost))showDetail(focusPost);
  else dialog.close();
  notify(form.id==='note'?'Nota aggiornata':form.id==='account'?'Profilo aggiornato':'Collezione aggiornata');
});

$('#search').addEventListener('click', e=>{if(!e.target.closest('button'))query.focus()});
query.addEventListener('input',()=>{pageSize=12;shell();results()});
query.addEventListener('keydown',e=>{if(e.key==='Enter')query.blur()});
window.addEventListener('hashchange',route);
window.addEventListener('resize',()=>hidePopup());
window.addEventListener('scroll',()=>hidePopup(),{passive:true});
mobile.addEventListener('change',()=>{openMenu(false);folded=mobile.matches;renderBar();results()});
document.addEventListener('keydown',e=>{
  if(e.key==='Escape'){
    if(!popup.hidden){hidePopup(true);return}
    if(document.body.classList.contains('menu-open'))openMenu(false);
    return;
  }
  if(e.key==='Tab'&&document.body.classList.contains('menu-open')&&!dialog.open){
    const items=$$('#sidebar a, #sidebar button').filter(b=>b.offsetWidth);
    const ends=e.shiftKey?[items[0],items.at(-1)]:[items.at(-1),items[0]];
    if(document.activeElement===ends[0]){e.preventDefault();ends[1].focus()}
  }
  if(e.target.matches('input, textarea, select')||e.ctrlKey||e.metaKey||e.altKey)return;
  if(dialog.open&&dialog.classList.contains('detail')){
    if(e.key==='ArrowLeft')step(-1);
    if(e.key==='ArrowRight')step(1);
  } else if(!dialog.open&&e.key==='/'&&page!=='impostazioni'){
    e.preventDefault();openMenu(false);query.focus();
  }
});
document.addEventListener('focusin',e=>{if(!popup.hidden&&!popup.contains(e.target)&&!popupButton?.contains(e.target))hidePopup()});
for(const node of $$('[data-icon]')) node.innerHTML=icon(node.dataset.icon);
if(location.hash==='#main')history.replaceState(null,'',location.pathname+location.search);
route();
