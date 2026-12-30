import { fetchCatalog, forgetAccess } from './catalog.js';
import { icon } from './icons.js';
import { defaultFilters, feedDefaults, prepareCatalog, filterItems, toggleSave, assignFolders, clean, custom, esc, periods, sortNames, postSort, fmt, nation, langName, profileURL, linkRecord, combineLink, removeItem } from './model.js';
import { loadWorkspace, persist } from './store.js';
import { filterBar, card, collectionBar, empty, settings, detail, action, control, advanced, linkForm } from './views.js';

const $ = (sel, root=document) => root.querySelector(sel);
const $$ = (sel, root=document) => [...root.querySelectorAll(sel)];
const dialog = $('#dialog'), query = $('#query'), popup = $('#popup'), toast = $('#toast');
const names={account:'Account',salvati:'Account salvati',esplora:'Esplora',feed:'Il mio feed',collezione:'Collezione',impostazioni:'Impostazioni'};
const mobile=matchMedia('(max-width: 760px)');
const pageSize=24, applied={account:defaultFilters,salvati:defaultFilters,esplora:{...feedDefaults,type:'reel',sort:'recent'},feed:feedDefaults};
let page,current=[],folder='all',filters={...defaultFilters},draft={...filters},folded=mobile.matches;
let previewParent=null,profilePage=0,profileSort='recent',profileRequest;
let focusPost=null,noticeTimer,opener,popupButton,lastFocus,pageNo=0;
let index,data,full,denied,links,linkMap;
let accountScope='all',selectedAccounts=[],accountToken='',accountBusy=false;
let accountFolder='all',accountSelecting=false,accountSelection=new Set(),organizeHandles=[],folderBusy=false;
const accountFolders=()=>data.accountFolders??[];
const activeAccountFolder=()=>accountFolders().find(f=>f.key===accountFolder);
function accountFolderHandles(){
  return accountFolder==='all'?data.accountSaved:accountFolder==='none'?data.accountSaved.filter(h=>!accountFolders().some(f=>f.ids.includes(h))):activeAccountFolder()?.ids??[];
}
function acceptAccountFolders(result){
  data.accountFolders=Array.isArray(result.folders)?result.folders:[];
  if(!['all','none'].includes(accountFolder)&&!activeAccountFolder())accountFolder='all';
  accountSelection=new Set([...accountSelection].filter(h=>data.accountSaved.includes(h)));
}
function accountCollectionBar(){
  const groups=[{key:'all',name:'Tutti i salvati',ids:data.accountSaved},{key:'none',name:'Senza raccolta',ids:data.accountSaved.filter(h=>!accountFolders().some(f=>f.ids.includes(h)))},...accountFolders()];
  return `<div class="folders" role="group" aria-label="Raccolte account">${groups.map(f=>`<button class="folder-chip" data-action="account-folder" data-key="${esc(f.key)}" aria-pressed="${accountFolder===f.key}">${icon(f.key==='all'?'bookmark':'folder',17)} ${esc(f.name)} <b>${f.ids.length}</b></button>`).join('')}
    ${activeAccountFolder()?control('account-folder-edit','Modifica raccolta account','edit'):''}
    ${action('account-folder-new','Nuova raccolta','plus','','secondary')}</div>
    <div class="folders" role="group" aria-label="Organizza account">
      <button class="folder-chip" data-action="account-select-mode" aria-pressed="${accountSelecting}">${accountSelecting?'Annulla selezione':'Seleziona account'}</button>
      ${accountSelecting?`<button class="folder-chip" data-action="account-select-all">Seleziona tutti i risultati</button><button class="folder-chip" data-action="account-select-clear">Deseleziona tutti</button><button class="folder-chip" data-action="account-organize-bulk" ${accountSelection.size?'':'disabled'}>Organizza (${accountSelection.size})</button>`:''}
      <button class="folder-chip" data-action="view-saved-posts">Vedi tutti i post</button><button class="folder-chip" data-action="collect-saved">Raccogli tutti i post</button></div>`;
}
function editAccountFolder(edit=false){
  const f=edit?activeAccountFolder():null;
  show(f?'Modifica raccolta account':'Nuova raccolta account',`<form id="account-folder-form" class="fields" data-key="${esc(f?.key??'')}"><label>Nome della raccolta<input name="name" value="${esc(f?.name??'')}" maxlength="35" required autofocus></label><div class="btns">${f?action('account-folder-delete','Elimina','trash','','danger'):''}<button class="primary">${f?'Salva':'Crea raccolta'}</button></div></form>`);
}
function organizeAccounts(handles){
  organizeHandles=[...new Set(handles)].filter(h=>data.accountSaved.includes(h));
  if(!organizeHandles.length)return;
  if(!accountFolders().length){notify('Crea prima una raccolta.');editAccountFolder();return}
  show('Organizza account',`<form id="account-organize-form" class="fields"><p>${organizeHandles.length} account selezionati.</p>
    <label>Operazione<select name="op"><option value="move">Sposta (rimuovi dalle altre raccolte)</option><option value="add">Aggiungi anche a questa raccolta</option><option value="remove">Rimuovi dalla raccolta scelta</option></select></label>
    <label>Raccolta<select name="key" required>${accountFolders().map(f=>`<option value="${esc(f.key)}" ${f.key===accountFolder?'selected':''}>${esc(f.name)}</option>`).join('')}<option value="none">Senza raccolta (solo Sposta)</option></select></label>
    <button class="primary">Applica</button></form>`);
}
async function changeAccountFolder(change){
  if(folderBusy)return;folderBusy=true;
  try{
    if(!accountToken)await getSavedAccounts();
    await getSavedAccounts(change);
    if(change.folder_action==='create'){
      accountFolder=accountFolders().find(f=>f.name===change.name)?.key??'all';
      query.value='';pageNo=0;
    }
    if(['move','add','remove'].includes(change.folder_action)){accountSelection.clear();accountSelecting=false}
    if(dialog.open)dialog.close();
    render();notify('Raccolte account aggiornate');
  }catch(err){notify(err.message||'Raccolta non disponibile.')}
  finally{folderBusy=false}
}
function persistAccountScope(){
  try{localStorage.setItem('vf.accountScope',JSON.stringify({scope:accountScope,selected:selectedAccounts}))}catch{}
}
async function getSavedAccounts(change){
  const res=await fetch('?saved_accounts',change?{method:'POST',headers:{'Content-Type':'application/json','X-VF-CSRF':accountToken},body:JSON.stringify(change)}:{cache:'no-store'});
  if(res.status===403&&change){await getSavedAccounts();return getSavedAccountsRetry(change)}
  const result=await res.json();
  if(!res.ok||!Array.isArray(result.accounts)||typeof result.csrf!=='string')throw Error(result.error||'Salvataggi non disponibili.');
  data.accountSaved=result.accounts;accountToken=result.csrf;acceptAccountFolders(result);
  selectedAccounts=selectedAccounts.filter(h=>data.accountSaved.includes(h));
}
async function getSavedAccountsRetry(change){
  const res=await fetch('?saved_accounts',{method:'POST',headers:{'Content-Type':'application/json','X-VF-CSRF':accountToken},body:JSON.stringify(change)});
  const result=await res.json();
  if(!res.ok||!Array.isArray(result.accounts))throw Error(result.error||'Salvataggi non disponibili.');
  data.accountSaved=result.accounts;accountToken=result.csrf;acceptAccountFolders(result);
  selectedAccounts=selectedAccounts.filter(h=>data.accountSaved.includes(h));
}
async function saveAccount(handle){
  if(accountBusy)return;
  accountBusy=true;
  try{
    if(!accountToken)await getSavedAccounts();
    const saved=!data.accountSaved.includes(handle);
    await getSavedAccounts({handle,saved});
    // Saving must not reset the current page, scroll position or media player.
    shell();
    if(page==='salvati'||(page==='account'&&filters.hide)||(page==='esplora'&&accountScope!=='all')){
      renderBar();results();
    }else if(page==='esplora')renderBar();
    for(const btn of $$('[data-action="save-account"]')){
      if(btn.dataset.id!==handle)continue;
      const active=data.accountSaved.includes(handle);
      const label=active?'Rimuovi account salvato':'Salva account';
      btn.setAttribute('aria-pressed',String(active));btn.title=label;btn.setAttribute('aria-label',label);
    }
    notify(saved?'Account salvato':'Account rimosso');
  }catch(err){notify(err.message||'Salvataggio account non disponibile. Riprova.')}
  finally{accountBusy=false}
}
function setAccountScope(scope){
  accountScope=scope;persistAccountScope();pageNo=0;render();
}
function selectAccounts(){
  const accounts=(data.accountSaved??[]).map(h=>index.byId.get(h)).filter(Boolean);
  if(!accounts.length){notify('Salva prima almeno un account.');return}
  show('Seleziona account salvati',`<form id="account-select" class="fields"><div class="folder-checks">${accounts.map(p=>`<label class="check"><input type="checkbox" name="handles" value="${esc(p.handle)}" ${selectedAccounts.includes(p.handle)?'checked':''}>@${esc(p.handle)}</label>`).join('')}</div><button class="primary">Applica</button></form>`);
}
async function historyRequest(change){
  if(change&&!accountToken)await getSavedAccounts();
  const res=await fetch('?saved_history',change?{method:'POST',headers:{'Content-Type':'application/json','X-VF-CSRF':accountToken},body:JSON.stringify(change)}:{cache:'no-store'});
  const result=await res.json();
  if(!res.ok)throw Error(result.error||'Raccolta non disponibile.');
  return result;
}
async function openSavedHistory(){
  try{
    const s=await historyRequest();
    const accounts=(accountSelecting&&accountSelection.size?[...accountSelection]:accountFolderHandles()).map(h=>index.byId.get(h)).filter(Boolean);
    const status=s.status==='idle'?'Nessuna raccolta':s.status==='active'?'In corso':s.status==='paused'?'In pausa':'Terminata';
    show('Raccogli tutti i post',`<div class="fields"><p><strong>${status}</strong> · ${s.complete}/${s.total} profili completati · ${s.added} nuovi post · ${s.errors} non disponibili</p><p role="status">${esc(s.note)}</p>
      ${s.queued?`<div class="btns"><button class="secondary" data-action="history-refresh">Aggiorna stato</button>${s.status==='active'&&!s.stale?'<button class="secondary" data-action="history-pause">Pausa</button>':'<button class="primary" data-action="history-resume">Riprendi</button>'}</div>`:
      `<form id="saved-history-form" class="fields"><p>Seleziona i profili. La raccolta recupera tutte le pagine disponibili, anche a scheda chiusa; rispetta i limiti Meta.</p><button type="button" class="secondary" data-action="history-select-all">Seleziona tutti</button><div class="folder-checks">${accounts.map(p=>`<label class="check"><input type="checkbox" name="handles" value="${esc(p.handle)}">@${esc(p.handle)}</label>`).join('')}</div><button class="primary" ${accounts.length?'':'disabled'}>Avvia raccolta</button></form>`}
      </div>`);
  }catch(err){notify(err.message)}
}
let historyBusy=false;
async function savedHistoryCommand(doAction,handles=[]){
  if(historyBusy)return;
  if(doAction==='start'&&!handles.length){notify('Seleziona almeno un account.');return}
  historyBusy=true;
  try{await historyRequest({do:doAction,handles});await openSavedHistory()}catch(err){notify(err.message)}
  finally{historyBusy=false}
}
function accountScopeBar(){
  return `<div class="folders account-scope" role="group" aria-label="Filtra per account">
   <button type="button" class="folder-chip" data-action="all-accounts" aria-pressed="${accountScope==='all'}">Tutti gli account</button>
   <button type="button" class="folder-chip" data-action="saved-accounts" aria-pressed="${accountScope==='saved'}">Account salvati <b>${data.accountSaved?.length??0}</b></button>
   <button type="button" class="folder-chip" data-action="choose-accounts" aria-pressed="${accountScope==='selected'}">Seleziona account${accountScope==='selected'?' ('+selectedAccounts.length+')':''}</button>
   </div>`;
}

const discoveries=new Map();
let feedUnavailable=false, resultTotal=0, requestId=0, inFlight;
const findPost=id=>index.byId.get(id)??discoveries.get(id)??linkMap.get(id);
async function loadDiscovery(params,signal){
  const res=await fetch('?posts&browse=1',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(params),signal});
  if(!res.ok)throw Error();
  const result=await res.json(),items=[];
  for(const row of result.rows){
    try{
      const record=linkRecord(row,index.byId);
      const src=/^https:\/\/[a-z0-9.-]+\.(cdninstagram\.com|fbcdn\.net)\//i.test(row.thumbnail)?row.thumbnail:'';
      const post=combineLink(record,index.byId.get(record.handle));
      const item={...post,posted:Number(row.posted),format:row.format,score:row.score==null?null:Number(row.score),thumbnail:src,discovered:true};
      discoveries.set(post.id,item);items.push(item);
    }catch{}
  }
  return {...result,items};
}
async function restoreDiscovery(){
  const ids=[...new Set([...data.saved,...Object.keys(data.notes)])].filter(id=>id.startsWith('ig:')&&!linkMap.has(id));
  for(let i=0;i<ids.length;i+=250){
    try{await loadDiscovery({restore:true,saved:ids.slice(i,i+250)})}
    catch{notify('Alcuni post salvati non sono disponibili. Ricarica per riprovare.');break}
  }
}

function refreshLinks(){
  links=data.links.map(post=>combineLink(post,index.byId.get(post.handle)));
  linkMap=new Map(links.map(post=>[post.id,post]));
}
const findFolder = key=>data.folders.find(f=>f.key===key);
const activeFolder = ()=>findFolder(folder);
const store = () => {
  if (!persist(data,full)) notify('Salvataggio disponibile solo in questa scheda.');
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
  $('#workspace-mode').textContent=full?'Catalogo riservato':'In questo browser';
  $('#account-count').textContent=data.accountSaved?.length??0;
  $('#saved-count').textContent=data.saved.length;
  $('#saved-count').hidden=!data.saved.length;
  $('#subtitle').textContent=page==='esplora'?'Reel, video e caroselli · '+index.niches.length+' nicchie':page==='salvati'?'I tuoi profili salvati':page==='account'?fmt(index.items.length)+' profili Instagram · '+index.niches.length+' nicchie':
    page==='feed'?'Reel e post aggiunti su questo dispositivo':page==='collezione'?'Profili e contenuti salvati':'';
  query.placeholder=(page==='feed'||page==='esplora')?'Cerca account o descrizione':'Cerca @account, nome o nicchia';
  query.setAttribute('aria-label',query.placeholder);
  $('#sidebar [data-action="theme"]').setAttribute('aria-pressed',data.dark);
  const sidebarButton=$('[data-action="sidebar"]');
  const label=data.compact?'Espandi menu':'Riduci menu';
  sidebarButton.title=label;
  sidebarButton.setAttribute('aria-label',label);
  for(const n of $$('.sections a')){
    if (n.dataset.page===page) n.setAttribute('aria-current','page');
    else n.removeAttribute('aria-current');
  }
  for(const btn of $$('.view-toggle button')){
    if(btn.dataset.action==='grid6')btn.hidden=page!=='esplora';
    if(btn.dataset.action==='grid'){btn.title=page==='esplora'?'Griglia 4 colonne':'Griglia';btn.setAttribute('aria-label',btn.title);btn.innerHTML=page==='esplora'?'4':icon('grid');btn.classList.toggle('feed-density',page==='esplora');}
    btn.setAttribute('aria-pressed',btn.dataset.action===activeLayout());
  }
  $('.head-actions').hidden=page==='impostazioni';
  $('#title').textContent=names[page];
  $('#search kbd').hidden=!!query.value;
  $('[data-action="clear"]').hidden=!query.value;
}

function renderBar(){
  $('#toolbar').innerHTML=page==='impostazioni'?'':page==='collezione'?collectionBar(data,folder):filterBar(index,draft,folded,page==='feed'||page==='esplora',page==='esplora')+(page==='esplora'?accountScopeBar():page==='salvati'?accountCollectionBar():'');
}
async function results(){
  const ticket=++requestId;
  inFlight?.abort();
  const host=$('#results'),active=$('#active'),end=$('#end');
  if(page==='impostazioni'){
    active.hidden=true;
    host.className='';host.innerHTML=settings(data,index,full);
    end.innerHTML='';$('#status').textContent='';return;
  }
  const collection=page==='collezione',discover=page==='esplora',feed=page==='feed'||discover;
  const members=collection?(activeFolder()?.ids??data.saved):null;
  if(discover){
    const controller=inFlight=new AbortController();
    host.textContent='Caricamento…';end.innerHTML='';active.hidden=true;
    if(query.value.trim())await new Promise(resolve=>setTimeout(resolve,220));
    if(ticket!==requestId)return;
    try{
      const remote=await loadDiscovery({filters,accountScope,accounts:selectedAccounts,page:pageNo,query:query.value,saved:filters.hide?data.saved.filter(id=>id.startsWith('ig:')):[]},controller.signal);
      if(ticket!==requestId)return;
      current=remote.items;resultTotal=remote.count;pageNo=remote.page;feedUnavailable=false;
    }catch{
      if(ticket!==requestId)return;
      current=[];resultTotal=0;feedUnavailable=true;
    }
  }else{
    const pool=collection?members.map(findPost).filter(Boolean):feed?links:page==='salvati'?index.items.filter(p=>accountFolderHandles().includes(p.handle)):index.items;
    current=filterItems(pool,filters,query.value,["account","salvati"].includes(page)?data.accountSaved:data.saved,members);
    resultTotal=current.length;
  }
  const searching=!!query.value.trim(),changed=!collection&&custom(filters,discover?{...feedDefaults,type:applied.esplora.type,sort:'recent'}:feed?feedDefaults:defaultFilters);
  const f=filters;
  const summary=collection?[]:[f.niche,f.sub,nation(f.country),langName(f.language),
    f.type==='reel'?(discover?'Reel e video':'Reel'):f.type==='post'?'Post':f.type==='carousel'?'Caroselli':f.type==='image'?'Immagini':'',f.round?'Round '+f.round:'',f.source==='manual'?'Aggiunti manualmente':f.source==='research'?'Ricerca e catalogo':'',f.days!=='0'?periods[f.days]:'',
    f.kind==='org'?'Organizzazioni':f.kind==='people'?'Persone e creator':'',
    f.minFollowers!==''?'≥ '+fmt(f.minFollowers)+' follower':f.measured?'Follower rilevati':'',
    f.minViews!==''?'≥ '+fmt(f.minViews)+' visualizzazioni':'',
    f.minLikes!==''?'≥ '+fmt(f.minLikes)+' Mi piace':'',f.hide?'Salvati nascosti':'',
    folded&&changed?(feed?postSort:sortNames)[f.sort]:''].filter(Boolean);
  if(discover&&accountScope!=='all')summary.unshift(accountScope==='saved'?'Account salvati':'Account selezionati');
  const count=fmt(resultTotal)+(resultTotal===1?' risultato':' risultati');
  const pages=Math.ceil(resultTotal/pageSize);
  pageNo=Math.min(pageNo,Math.max(0,pages-1));
  active.hidden=false;
  active.innerHTML=`<div class="summary"><strong>${count}</strong>${summary.length?' · '+esc(summary.join(' · ')):''}</div>
    ${searching||changed||(discover&&accountScope!=='all')?action('reset','Azzera','clear'):''}
    ${page==='feed'&&links.length?action('add','Aggiungi link','plus','','add-link'):''}
    ${page==='account'&&full?`<button data-action="sample" aria-pressed="${f.sample}" class="sample">${icon('lock',15)}Selezione 50</button>`:''}
    ${page==='esplora'?action('sources','Fonti e date','help','','credit-link'):''}`;
  const renderData={...data,layout:activeLayout(),accountSelecting:page==='salvati'&&accountSelecting,accountSelection};
  host.className='posts '+renderData.layout;
  host.innerHTML=current.length?(discover?current:current.slice(pageNo*pageSize,(pageNo+1)*pageSize)).map(p=>card(p,renderData)).join(''):discover&&(feedUnavailable||(!searching&&!changed&&!discoveries.size&&accountScope==='all'))?'<div class="empty"><h2>'+(feedUnavailable?'Feed non disponibile':'Ancora nessun post')+'</h2><p>'+(feedUnavailable?'Ricarica per riprovare.':'Prova un altro formato o torna dopo la prossima raccolta.')+'</p><a class="primary" href="#account">Esplora gli account</a></div>':discover&&accountScope!=='all'&&!searching?'<div class="empty"><h2>Nessun post per questi account</h2><p>Salva altri account o modifica la selezione e i filtri.</p><a class="primary" href="#salvati">Account salvati</a></div>':page==='salvati'&&!data.accountSaved?.length?'<div class="empty"><h2>Nessun account salvato</h2><p>Salva un account dal catalogo o da un post.</p><a class="primary" href="#account">Esplora gli account</a></div>':empty(searching,page,folder!=='all',links.length);
  end.innerHTML=pages>1?`<form id="page-form">
    <button type="button" class="icon-btn secondary" data-action="page-prev" aria-label="Pagina precedente" ${pageNo?'':'disabled'}>${icon('prev')}</button>
    <label>Pagina <input type="number" name="page" min="1" max="${pages}" inputmode="numeric" value="${pageNo+1}" required> di ${fmt(pages)}</label>
    <button type="submit" class="sr-only">Vai alla pagina</button>
    <button type="button" class="icon-btn secondary" data-action="page-next" aria-label="Pagina successiva" ${pageNo+1<pages?'':'disabled'}>${icon('next')}</button>
  </form>`:'';
  $('#status').textContent=count+(pages?' · Pagina '+(pageNo+1)+' di '+pages:'');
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
  if(hash.startsWith('catalogo=')){location.reload();return}
  page=Object.hasOwn(names,hash)?hash:'esplora';
  filters={...(applied[page]??defaultFilters)};
  query.value=''; folder='all'; pageNo=0; accountFolder='all';accountSelecting=false;accountSelection.clear();
  draft={...filters};
  openMenu(false); render(); window.scrollTo(0,0);
}
function go(name) {
  const target='#'+name;
  if(location.hash===target) route(); else location.hash=target;
}
function applyFilters() {
  filters=applied[page]={...draft}; pageNo=0;
  if(mobile.matches) folded=true;
  render();
}
function reset() {
  if(page==='esplora'){accountScope='all';persistAccountScope()}
  query.value='';
  pageNo=0;
  if (applied[page]) filters=applied[page]={...(page==='esplora'?{...feedDefaults,type:applied.esplora.type,sort:'recent'}:page==='feed'?feedDefaults:defaultFilters)};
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
  focusPost=null;previewParent=null;profileRequest?.abort();
  dialog.querySelector('iframe')?.remove();
});
dialog.addEventListener('click',e=>{
  if(e.target!==dialog)return;
  const r=dialog.getBoundingClientRect();
  if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom) dialog.close();
});
function showDetail(p, parent=null, preserveProfile=false) {
  if (!p) return;
  profileRequest?.abort();
  previewParent=parent;
  focusPost=p;
  const pos=current.indexOf(p);
  show('',detail(p,data,Math.max(0,pos),pos<0?1:current.length,parent),'detail '+(p.type==='account'?'profile-detail':'post-detail'));
  if(p.type==='account'){
    if(!preserveProfile){profilePage=0;profileSort='recent'}
    for(const b of $$('[data-action="profile-sort"]',dialog))b.setAttribute('aria-pressed',String(b.dataset.value===profileSort));
    loadProfilePreview();
  }
}
async function loadProfilePreview(){
  const host=$('#profile-results',dialog),p=focusPost;
  if(!host||p?.type!=='account')return;
  profileRequest?.abort();
  const controller=profileRequest=new AbortController();
  host.innerHTML='<p class="muted" role="status">Caricamento dei post…</p>';
  try{
    const result=await loadDiscovery({profile:p.handle,filters:{type:'all',sort:profileSort},page:profilePage},controller.signal);
    if(controller.signal.aborted||!host.isConnected||!dialog.open)return;
    profilePage=result.page;
    const pages=Math.ceil(result.count/pageSize);
    host.innerHTML=result.items.length?'<div class="profile-preview-grid">'+result.items.map(item=>`<button type="button" class="profile-preview-post" data-action="preview-post" data-id="${esc(item.id)}" aria-label="Apri ${item.format==='carousel'?'carosello':'post'} di @${esc(item.handle)}"><span class="profile-preview-cover">${item.thumbnail?`<img loading="lazy" decoding="async" referrerpolicy="no-referrer" src="${esc(item.thumbnail)}" alt="">`:icon('instagram',28)}<span class="profile-preview-format">${icon(item.format==='carousel'?'layers':item.format==='image'?'photo':'reel',20)}</span></span><span class="profile-preview-metrics">${item.views!=null?icon('play',14)+' '+fmt(item.views):item.likes!=null?icon('heart',14)+' '+fmt(item.likes):esc(item.published||'')}</span></button>`).join('')+'</div>':'<p class="muted">Nessun post importato per questo account.</p>';
    if(pages>1)host.innerHTML+=`<div class="steps"><button class="secondary" type="button" data-action="profile-prev" ${profilePage===0?'disabled':''}>Precedente</button><small>Pagina ${profilePage+1} di ${pages}</small><button class="secondary" type="button" data-action="profile-next" ${profilePage+1>=pages?'disabled':''}>Successiva</button></div>`;
  }catch{
    if(controller.signal.aborted||!host.isConnected||!dialog.open)return;
    host.innerHTML='<p class="muted">Impossibile caricare i post. <button type="button" class="secondary" data-action="profile-retry">Riprova</button></p>';
  }
}
function step(direction) {
  if(previewParent)return;
  const i=current.indexOf(focusPost);
  if (current.length>1 && i!==-1) showDetail(current[(i+direction+current.length)%current.length]);
}
function more(btn,id) {
  if (popupButton===btn) return hidePopup();
  hidePopup();
  popupButton=btn;
  btn.setAttribute('aria-expanded','true');
  popup.innerHTML=(findPost(id).type==='account'&&data.accountSaved.includes(findPost(id).handle)?action('account-organize-one','Organizza account in raccolte','folder',findPost(id).handle):action('organize','Organizza in raccolte','folder',id))+action('note',data.notes[id]?'Modifica nota':'Aggiungi nota','edit',id)
    +action('copy','Copia link','copy',id)+(findPost(id).discovered?'':findPost(id).type==='account'?action('add','Aggiungi al feed','plus',id):action('edit-link','Modifica link','edit',id)+action('delete-link','Elimina dal feed','trash',id));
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
    const btn=$('[data-item="'+id+'"] .save');
    if (btn) {
      btn.setAttribute('aria-pressed',saved);
      btn.title=saved?'Rimuovi dai salvati':'Salva in Collezione';
      btn.setAttribute('aria-label',btn.title);
    }
  }
  if(detailOpen) {
    if(focusPost?.id===id)showDetail(findPost(id),previewParent,true);
    else dialog.close();
  } else if (node&&!node.isConnected) $('#main').focus({preventScroll:true});
  notify(saved?'Salvato in Collezione':'Rimosso dalla Collezione',saved?action('organize','Organizza','',id):'');
}
function organize(id) {
  show('Organizza in raccolte',`<form id="organize" class="fields" data-id="${id}">
    <div class="folder-checks">${data.folders.map(f=>`<label class="check"><input type="checkbox" name="keys" value="${esc(f.key)}" ${f.ids.includes(id)?'checked':''}>${icon('folder',18)}${esc(f.name)}</label>`).join('')}</div>
    <label>Nuova raccolta<input name="name" placeholder="Nome della raccolta" maxlength="35"></label>
    <p class="muted">Il salvataggio rimane anche in Tutti i salvati.</p>
    <button class="primary">Salva</button></form>`);
}
function editFolder(edit=false) {
  const f=edit?activeFolder():null;
  show(f?'Modifica raccolta':'Nuova raccolta',`<form class="fields" id="folder-form" data-key="${f?.key??''}">
    <label>Nome della raccolta<input name="name" value="${esc(f?.name??'')}" placeholder="Es. Idee per i reel" maxlength="35" autofocus required></label>
    <div class="btns">${f?action('delete-folder','Elimina','trash','','danger'):''}<button class="primary">${f?'Salva':'Crea raccolta'}</button></div></form>`);
}
function editNote(id) {
  show('Nota personale',`<form class="fields" id="note" data-id="${id}"><label>Appunti<textarea name="note" rows="5" maxlength="1500" placeholder="Cosa vuoi ricordare?" autofocus>${esc(data.notes[id]??'')}</textarea></label><button class="primary">Salva nota</button></form>`);
}
function account() {
  show('Il mio spazio',`<form class="fields" id="account"><label>Nome visualizzato<input name="name" required maxlength="42" value="${esc(data.name)}"></label><p class="muted">Nome, raccolte, link e note restano in questo browser.</p><button class="primary">Salva</button></form>`);
}
function help(){
  show('Supporto',`<div class="help">
    <details open><summary>Come trovo un profilo?</summary><p>Cerca il nome, @account o un argomento. Scegli nicchia e paese, poi premi Applica. Il pulsante con i cursori apre i filtri per lingua, profilo e follower.</p></details>
    <details><summary>Come vedo i reel?</summary><p>Il pulsante Reel apre la sezione del profilo su Instagram. Per salvare un singolo contenuto, copia il link da Instagram e usa “Aggiungi al feed” dal menu del profilo. Le statistiche sono facoltative.</p></details>
    <details><summary>Dove ritrovo i miei contenuti?</summary><p>Usa il segnalibro per aggiungere un profilo o un link alla Collezione. Dal menu puoi scrivere una nota o assegnare più raccolte. I dati rimangono solo in questo browser e si perdono se ne cancelli i dati.</p></details>
    <details><summary>Quali scorciatoie posso usare?</summary><p>Premi / per cercare, Esc per chiudere e le frecce per scorrere le schede. Scrivi un numero di pagina e premi Invio per spostarti direttamente.</p></details>
    ${action('sources','Fonti e date','layers','','secondary')}
  </div>`);
}
function sources(){
  const ref=(url,name)=>`<a href="${url}" target="_blank" rel="noopener noreferrer">${name}</a>`;
  show('Fonti e date',`<div class="help credits">
    <p>I profili possono cambiare nome o diventare privati. La disponibilità su Instagram non è verificata in tempo reale.</p>
    <p>Le nicchie sono classificazioni editoriali. Paese e lingua sono indicativi e non descrivono il pubblico.</p>
    <p>Follower da ${ref('https://fastsocial.co/most-followed-instagram-accounts','FastSocial Top Charts')}, rilevati dal 29 settembre al 22 dicembre 2026. Apri una scheda per vedere il valore preciso e la data. Le misure mancanti vengono omesse.</p>
    <p>Dati selezionati, uniti e riclassificati da FastSocial e ${ref('https://www.openhistorymap.org/creators/','Open History Map')} con licenza ${ref('https://creativecommons.org/licenses/by/4.0/','CC BY 4.0')}. Altri profili da Wikidata tramite ${ref('https://github.com/siddheshpanditt/InfluenceHub','InfluenceHub')} di Siddhesh Pandit (${ref('assets/catalog/InfluenceHub-LICENSE.txt','MIT')}) e da segnalazioni editoriali.</p>
    ${full?'<p><b>Catalogo riservato</b> · Per la valutazione interna include anche riferimenti da KarpelesLab, Creatodex, Feedspot, StarNgage e altre directory. La selezione pilota comprende 50 profili. Conserva il link riservato per rientrare.</p>':''}
    <p>Il mio feed contiene i link e le statistiche che inserisci in questo browser. Viralfeedy non è affiliato a Instagram.</p>
  </div>`);
}
async function copyLink(id){
  const p=findPost(id),text=p.url||profileURL(p);
  hidePopup(true);
  try{await navigator.clipboard.writeText(text);notify('Link copiato')}
  catch{show('Copia link',`<textarea rows="3" readonly>${esc(text)}</textarea>`);$('textarea',dialog).select()}
}

function activeLayout(){return page==='esplora'?(data.feedLayout??'grid'):data.layout}
function setLayout(layout) {
  if(page==='esplora')data.feedLayout=layout;else data.layout=layout;store();shell();results();
}
function setFormat(value) {
  readDraft();
  if(page==='feed'||page==='esplora')draft.type=value;
  else draft.country=value;
  applyFilters();
}
async function selectPage(n){
  pageNo=n;
  await results();
  $('#active').scrollIntoView({block:'start'});
  $('#results .profile, #results .preview')?.focus({preventScroll:true});
}
const actions={
  menu:()=>openMenu(true), 'close-menu':()=>openMenu(false),
  sidebar:()=>{data.compact=!data.compact;store();shell()},
  theme:()=>{data.dark=!data.dark;store();shell();if(page==='impostazioni') results()},
  grid:()=>setLayout('grid'), grid6:()=>setLayout('grid6'), list:()=>setLayout('list'),
  'change-layout':()=>setLayout(data.layout==='list'?'grid':'list'),
  fold:()=>{folded=!folded;draft={...filters};renderBar();results()},
  format:(_,btn)=>setFormat(btn.dataset.value),
  advanced:()=>{readDraft();show('Altri filtri',advanced(index,draft,page==='feed'||page==='esplora',full))},
  'clear-extra':()=>{for(const field of $$('#advanced input, #advanced select')){if(field.type==='checkbox')field.checked=false;else field.value=''}},
  reset,clear:()=>{query.value='';pageNo=0;shell();results();query.focus()},
  'save-account':saveAccount,'all-accounts':()=>setAccountScope('all'),'saved-accounts':()=>setAccountScope('saved'),'choose-accounts':selectAccounts,
  'collect-saved':()=>openSavedHistory(),
  'history-pause':()=>savedHistoryCommand('pause'),'history-resume':()=>savedHistoryCommand('resume'),'history-refresh':()=>openSavedHistory(),
  'history-select-all':()=>{for(const c of $$('#saved-history-form input[type=checkbox]'))c.checked=true},
  'view-saved-posts':()=>{if(accountSelecting&&accountSelection.size){selectedAccounts=[...accountSelection];accountScope='selected'}else if(accountFolder!=='all'){selectedAccounts=accountFolderHandles();if(!selectedAccounts.length){notify('Nessun account nella raccolta.');return}accountScope='selected'}else accountScope='saved';persistAccountScope();go('esplora')},
  'account-folder':(_,btn)=>{accountFolder=btn.dataset.key;pageNo=0;accountSelection.clear();query.value='';render()},
  'account-folder-new':()=>editAccountFolder(),'account-folder-edit':()=>editAccountFolder(true),
  'account-folder-delete':()=>show('Elimina raccolta account',`<p>Gli account rimarranno in Tutti i salvati. Eliminare “${esc(activeAccountFolder().name)}”?</p><div class="btns">${action('close','Annulla','','','secondary')}${action('account-folder-confirm-delete','Elimina','trash','','danger')}</div>`),
  'account-folder-confirm-delete':()=>changeAccountFolder({folder_action:'delete',key:accountFolder}),
  'account-select-mode':()=>{accountSelecting=!accountSelecting;accountSelection.clear();render()},
  'account-select-toggle':h=>{if(accountSelection.has(h))accountSelection.delete(h);else accountSelection.add(h);renderBar();results()},
  'account-select-all':()=>{current.forEach(p=>accountSelection.add(p.handle));renderBar();results()},
  'account-select-clear':()=>{accountSelection.clear();renderBar();results()},
  'account-organize-one':h=>organizeAccounts([h]),
  'account-organize-bulk':()=>organizeAccounts([...accountSelection]),
  'account-posts':handle=>{showDetail(index.byId.get(handle))},
  save,organize,account,help,sources,copy:copyLink, note:editNote,
  close:()=>dialog.close(),
  'preview-post':id=>showDetail(findPost(id),focusPost?.handle),
  'profile-back':handle=>showDetail(index.byId.get(handle),null,true),
  'profile-prev':()=>{profilePage=Math.max(0,profilePage-1);loadProfilePreview()},
  'profile-next':()=>{profilePage++;loadProfilePreview()},
  'profile-retry':()=>loadProfilePreview(),
  'profile-sort':(_,btn)=>{profileSort=btn.dataset.value;profilePage=0;for(const b of $$('[data-action="profile-sort"]',dialog))b.setAttribute('aria-pressed',String(b===btn));loadProfilePreview()},
  more:(id,btn)=>more(btn,id), detail:id=>showDetail(findPost(id)),
  next:()=>step(1), prev:()=>step(-1),
  'page-prev':()=>selectPage(Math.max(0,pageNo-1)), 'page-next':()=>selectPage(pageNo+1),
  related:id=>{
    const p=findPost(id);
    applied.esplora={...feedDefaults,type:applied.esplora.type,sort:'recent',niche:p.niche,sub:p.sub};
    go('esplora');
  },
  add:id=>show('Aggiungi al feed',linkForm(findPost(id))),
  'edit-link':id=>show('Modifica link',linkForm(findPost(id),findPost(id))),
  'delete-link':id=>show('Elimina link','<p>Rimuovere il link dal feed, dalle raccolte e dalle note su questo dispositivo?</p><div class="btns">'+action('close','Annulla','','','secondary')+action('confirm-link','Elimina','trash',id,'danger')+'</div>'),
  'confirm-link':id=>{
    data.links=data.links.filter(p=>p.id!==id);
    removeItem(data,id);delete data.notes[id];refreshLinks();store();dialog.close();render();notify('Link eliminato');
  },
  leave:()=>{forgetAccess();location.replace(location.pathname+location.search+'#esplora');location.reload()},
  home:()=>{applied.account=defaultFilters;go('account')},
  sample:()=>{draft={...filters,sample:!filters.sample};applyFilters()},
  folder:(_,btn)=>{folder=btn.dataset.key;pageNo=0;query.value='';render()},
  'new-folder':()=>editFolder(), 'edit-folder':()=>editFolder(true),
  'delete-folder':()=>show('Elimina raccolta',`<p>Vuoi eliminare “${esc(activeFolder().name)}”? I contenuti rimarranno in Tutti i salvati.</p><div class="btns">${action('close','Annulla','','','secondary')}${action('confirm-delete','Elimina','trash','','danger')}</div>`),
  'confirm-delete':()=>{data.folders=data.folders.filter(f=>f.key!==folder);folder='all';store();dialog.close();render();notify('Raccolta eliminata')},
  retry:()=>location.reload()
};
document.addEventListener('click',e=>{
  const btn=e.target.closest('[data-action]');
  if(!data){if(btn?.dataset.action==='retry')location.reload();return}
  if (!popup.hidden&&!popup.contains(e.target)&&popupButton!==btn) hidePopup();
  if(e.target.closest('a[href^="#"]')) {
    openMenu(false);
    if(e.target.closest('a').hash===location.hash) route();
  }
  if(!btn)return;
  lastFocus=btn;
  if(toast.contains(btn))toast.hidden=true;
  actions[btn.dataset.action]?.(btn.dataset.id,btn);
});

document.addEventListener('change',e=>{
  if(!e.target.closest('#filters'))return;
  readDraft();
  if(e.target.name==='niche')draft.sub='';
  if(e.target.name==='sub' && draft.sub && !draft.niche){
    const parents=index.topics.get(draft.sub);
    if(parents.size===1)draft.niche=[...parents][0];
  }
  const name=e.target.name;
  renderBar();
  $('#filters').elements.namedItem(name)?.focus({preventScroll:true});
});
document.addEventListener('submit',e=>{
  e.preventDefault();
  const form=e.target, fields=new FormData(form);
  const values=Object.fromEntries(fields);
  if(form.id==='account-folder-form'){changeAccountFolder({folder_action:form.dataset.key?'rename':'create',key:form.dataset.key,name:values.name.trim()});return}
  if(form.id==='account-organize-form'){changeAccountFolder({folder_action:values.op,key:values.key,handles:organizeHandles});return}
  if(form.id==='saved-history-form'){savedHistoryCommand('start',fields.getAll('handles'));return}
  if(form.id==='account-select'){selectedAccounts=fields.getAll('handles');dialog.close();setAccountScope('selected');return}
  if(form.id==='filters'){readDraft();applyFilters();return}
  if(form.id==='page-form'){
    selectPage(Math.max(0,Math.min(Math.ceil(resultTotal/pageSize)-1,+values.page-1)));return;
  }
  if(form.id==='link-form'){
    const msg=$('#link-error');
    try{
      const post=linkRecord(values,index.byId);
      const previous=form.dataset.id;
      if(previous&&previous!==post.id)throw new Error('Per cambiare contenuto aggiungi un nuovo link.');
      if(!previous&&linkMap.has(post.id))throw new Error('Questo link è già nel tuo feed.');
      if(previous)data.links=data.links.map(p=>p.id===post.id?post:p);
      else data.links.unshift(post);
      refreshLinks();store();dialog.close();
      if(previous){render();notify('Link aggiornato')}
      else{applied.feed=feedDefaults;go('feed');notify('Link aggiunto al feed')}
    }catch(err){msg.hidden=false;msg.textContent=err.message}
    return;
  }
  if(form.id==='advanced'){
    draft={...draft,...values,measured:fields.has('measured'),sample:fields.has('sample')};dialog.close();applyFilters();return;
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
  const id=form.dataset.id;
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
        if(form.id==='folder-form') {folder=key;pageNo=0;query.value=''}
        else keys.push(key);
      }
    }
    if(form.id==='organize')assignFolders(data,id,keys);
  }
  store();render();
  if(focusPost&&(current.includes(focusPost)||previewParent))showDetail(focusPost,previewParent,true);
  else dialog.close();
  notify(form.id==='note'?'Nota aggiornata':form.id==='account'?'Profilo aggiornato':'Collezione aggiornata');
});

$('#search').addEventListener('click', e=>{if(!e.target.closest('button'))query.focus()});
query.addEventListener('input',()=>{if(!data)return;pageNo=0;shell();results()});
query.addEventListener('keydown',e=>{if(e.key==='Enter')query.blur()});
window.addEventListener('hashchange',()=>{if(data)route()});
window.addEventListener('resize',()=>hidePopup());
window.addEventListener('scroll',()=>hidePopup(),{passive:true});
mobile.addEventListener('change',()=>{if(!data)return;openMenu(false);folded=mobile.matches;renderBar();results()});
document.addEventListener('keydown',e=>{
  if(!data)return;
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
async function boot(){
  const catalog=await fetchCatalog();
  full=catalog.full;denied=catalog.denied;
  index=prepareCatalog(catalog.items,catalog.taxonomy);
  data=loadWorkspace(index.byId,full);
  data.accountSaved=[];
  try{await getSavedAccounts()}catch{notify('Account salvati non disponibili.')}
  try{const pref=JSON.parse(localStorage.getItem('vf.accountScope'));if(['all','saved','selected'].includes(pref?.scope))accountScope=pref.scope;if(Array.isArray(pref?.selected))selectedAccounts=pref.selected.filter(h=>data.accountSaved.includes(h))}catch{}
  refreshLinks();
  await restoreDiscovery();
  const zodiac=new URLSearchParams(location.search).get('zodiac');
  if(['top','1m'].includes(zodiac)&&index.niches.includes('Astrologia e zodiaco')){
    applied.esplora={...feedDefaults,type:'reel',niche:'Astrologia e zodiaco',sort:'views',minViews:zodiac==='1m'?'1000000':''};
  }
  if(location.hash==='#main')history.replaceState(null,'',location.pathname+location.search);
  route();
  if(denied)show('Accesso al catalogo','<p>Il catalogo pubblico è disponibile. Riapri il link riservato originale in un browser aggiornato per accedere alla selezione completa.</p>');
}
boot().catch(()=>{
  data=null;
  $('#results').innerHTML='<div class="empty"><h2>Impossibile caricare i profili</h2><p>Controlla la connessione e riprova.</p>'+action('retry','Ricarica','','','primary')+'</div>';
});

document.addEventListener('error',e=>{if(e.target.matches?.('.vf-cover img, img.account-photo, .profile-preview-cover img'))e.target.remove()},true);
