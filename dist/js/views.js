import { icon } from './icons.js';
import { short, fmt, showDate, esc, extraCount, sortNames, postSort, periods, nation, langName, profileURL } from './model.js';

export const action=(name,label,pic='',id='',cls='')=>`<button type="button" class="${cls}" data-action="${name}" data-id="${esc(id)}">${pic?icon(pic,18):''}${esc(label)}</button>`;
export const control=(name,label,pic,id='',cls='')=>`<button type="button" data-action="${name}" data-id="${esc(id)}" class="icon-btn ${cls}" title="${esc(label)}" aria-label="${esc(label)}">${icon(pic)}</button>`;
const external=(href,label,pic='',cls='')=>`<a class="${cls}" href="${esc(href)}" target="_blank" rel="noopener noreferrer">${pic?icon(pic,17):''}${esc(label)}${icon('arrow',14)}</a>`;
const options=(list,selected)=>Object.entries(list).map(([value,label])=>
  `<option value="${esc(value)}"${selected===value?' selected':''}>${esc(label)}</option>`).join('');
const pairs=(values,format=v=>v)=>Object.fromEntries(values.map(v=>[v,format(v)]));
function field(name,label,choices,value,pic=''){
  return `<label class="pick">${pic?icon(pic,17):''}<select name="${name}" aria-label="${label}">${options(choices,value)}</select>${icon('down',16)}</label>`;
}
function check(name,label,on){
  return `<label class="check"><input type="checkbox" name="${name}" ${on?'checked':''}><span>${esc(label)}</span></label>`;
}
export const subs=(index,f)=>({'':'Sottonicchia',...pairs([...index.topics.keys()].filter(x=>!f.niche||index.topics.get(x).has(f.niche)).sort((a,b)=>a.localeCompare(b,'it')))});
export function filterBar(index,f,folded,feed,discover=false){
  const formats=discover?[['reel','reel','Reel e video'],['carousel','layers','Caroselli'],['image','photo','Immagini'],['all','grid','Tutti']]:feed?[['','grid','Tutti'],['reel','reel','Reel'],['post','photo','Post']]:[['','globe','Tutti'],['IT','flag','Italia']];
  const value=feed?f.type:f.country;
  const countries={'':'Tutti i paesi',...pairs(index.regions,nation)};
  return `<form id="filters" class="filters${folded?' folded':''}${feed?' feed-filter':''}">
    <button type="button" class="fold" data-action="fold" aria-label="${folded?'Mostra':'Riduci'} filtri" aria-expanded="${!folded}">
      ${icon('funnel',22)}<span>Filtri</span>${icon('down',16)}</button>
    <div class="formats" role="group" aria-label="${feed?'Formato':'Paese'}">${formats.map(([val,pic,label])=>
      `<button type="button" data-action="format" data-value="${val}" aria-pressed="${value===val}">${icon(pic,21)}${label}</button>`).join('')}</div>
    <div class="choices">
      ${field('niche','Nicchia',{'':'Nicchia',...pairs(index.niches)},f.niche,'layers')}
      ${feed?field('days','Periodo',periods,f.days,'calendar'):field('country','Paese associato',countries,f.country,'pin')}
      ${field('sub','Sottonicchia',subs(index,f),f.sub,'branch')}
       ${!feed?field('round','Round',{'':'Tutti i round',...pairs((index.rounds??[1]).map(String),v=>'Round '+v)},f.round,'layers')+field('source','Origine',{'':'Tutte le origini',manual:'Aggiunti manualmente',research:'Ricerca e catalogo'},f.source,'user'):''}
      ${field('sort','Ordina per',discover?{recent:'Più recenti',score:'Viralità',views:'Visualizzazioni',likes:'Mi piace',comments:'Commenti'}:feed?postSort:sortNames,f.sort,'sort')}
    </div>
    <div class="filter-end">
      ${check('hide','Nascondi salvati',f.hide)}
      <div class="apply-row">
        <button type="button" class="more-filters" data-action="advanced" title="Altri filtri" aria-label="Altri filtri">${icon('tune',20)}${extraCount(f)||f.kind?`<b>${extraCount(f)+(f.kind?1:0)}</b>`:''}</button>
        <button class="primary" type="submit">Applica</button>
      </div>
    </div></form>`;
}
const numberField=(key,label,value,placeholder='Facoltativo')=>`<label>${label}<input type="number" inputmode="numeric" name="${key}" min="0" max="999999999999" value="${esc(value??'')}" placeholder="${placeholder}"></label>`;
export function advanced(index,f,feed,full){
  return `<form id="advanced" class="fields">
    ${feed?numberField('minViews','Visualizzazioni minime',f.minViews)+numberField('minLikes','Mi piace minimi',f.minLikes):
    `<label>Tipo di profilo${field('kind','Tipo di profilo',{'':'Tutti i profili',people:'Persone e creator',org:'Organizzazioni'},f.kind)}</label>
      <label>Lingua indicativa${field('language','Lingua indicativa',{'':'Tutte le lingue',...pairs(index.languages,langName)},f.language)}</label>
      ${numberField('minFollowers','Follower minimi',f.minFollowers)}
      ${check('measured','Solo profili con follower rilevati',f.measured)}
      ${full?check('sample','Solo la selezione di 50 profili',f.sample):''}
      <p class="muted">Il paese e la lingua sono indicativi. I follower si riferiscono alla data riportata in ogni scheda.</p>`}
    <div class="btns"><button type="button" class="secondary" data-action="clear-extra">Azzera</button><button class="primary">Applica filtri</button></div></form>`;
}
export function saveButton(id,saved){
  const label=saved?'Rimuovi dai salvati':'Salva in Collezione';
  return `<button type="button" data-action="save" data-id="${esc(id)}" class="save icon-btn" aria-pressed="${saved}" aria-label="${label}" title="${label}">${icon('bookmark',20)}</button>`;
}
export function accountSaveButton(handle,data,profile=false){
  const saved=(data.accountSaved??[]).includes(handle),label=saved?'Rimuovi account salvato':'Salva account';
  return `<button type="button" class="icon-btn account-save${profile?' save':''}" data-action="save-account" data-id="${esc(handle)}" aria-pressed="${saved}" title="${label}" aria-label="${label}">${icon('user',19)}</button>`;
}
export function monogram(p){
  const parts=(p.name||p.handle).match(/[\p{L}\p{N}]+/gu)||[p.handle];
  const initials=(parts.length>1?Array.from(parts[0])[0]+Array.from(parts.at(-1))[0]:Array.from(parts[0]).slice(0,2).join('')).toLocaleUpperCase('it');
  const tone=Array.from(p.handle).reduce((n,c)=>n+c.charCodeAt(0),0)%8;
  const photo=/^https:\/\/[a-z0-9.-]+\.(cdninstagram\.com|fbcdn\.net)\//i.test(p.avatar)?`<img class="avatar account-photo" referrerpolicy="no-referrer" src="${esc(p.avatar)}" alt="">`:'';
  return `<span aria-hidden="true" class="mono tone-${tone}">${esc(initials)}${photo}</span>`;
}
function identity(p){
  return `${monogram(p)}<span class="who"><strong dir="auto">${esc(p.name||'@'+p.handle)}</strong><small>${p.name?'@'+esc(p.handle):'Instagram'}</small></span>`;
}
const postLabel=p=>p.format==='carousel'?'Carosello':p.format==='image'?'Immagine':p.format==='video'?'Video':p.type==='reel'?'Reel':'Post';
function formatStats(p){
  return [['play','Visualizzazioni',p.views],['heart','Mi piace',p.likes],['comment','Commenti',p.comments]].filter(a=>a[2]!=null);
}
export function card(p,data){
  const account=p.type==='account',id=esc(p.id);
  if(p.discovered && data.layout!=='list'){
    const compact=n=>n<1000?String(n):n>=1e6?+(n/1e6).toFixed(1)+'M':+(n/1000).toFixed(1)+'K';
    const hours=Math.max(0,Math.floor((Date.now()/1000-p.posted)/3600));
    const age=p.posted?(hours<24?hours+'h':Math.floor(hours/24)+'g'):showDate(p.published);
    const stats=formatStats(p).map(([pic,n,v])=>`<span title="${fmt(v)} ${n}">${icon(pic,16)}${compact(v)}</span>`).join('');
    return `<article class="card original" data-item="${id}" aria-label="${postLabel(p)} di @${esc(p.handle)}">
      <div class="metrics">${stats||postLabel(p)}</div>
      <div class="visual">
        <button type="button" class="preview" data-action="detail" data-id="${id}" aria-label="Apri ${postLabel(p)} di @${esc(p.handle)}">
          ${p.thumbnail?`<img loading="lazy" decoding="async" referrerpolicy="no-referrer" src="${esc(p.thumbnail)}" alt="">`:icon('instagram',30)}
        </button>
        <button type="button" class="byline" data-action="detail" data-id="${id}">
          ${monogram(p)}<strong>@${esc(p.handle)}</strong>${p.published?`<span>·</span><time title="${showDate(p.published)}">${age}</time>`:''}
        </button>
        <div class="caption"><p>${esc(p.caption||'')}</p></div>
      </div>
      <div class="card-foot">${control('more','Altre azioni','more',p.id,data.notes[p.id]?'with-note':'')}
        ${accountSaveButton(p.handle,data)}${saveButton(p.id,data.saved.includes(p.id))}${control('detail','Espandi','expand',p.id)}</div>
    </article>`;
  }
  const tag=account?p.niche:postLabel(p)+' · '+p.niche;
  const secondary=account?p.sub:p.caption||p.sub;
  return `<article class="card" data-item="${id}" aria-label="${account?'Profilo':postLabel(p)} di @${p.handle}">
    ${p.discovered?`<button class="vf-cover" type="button" data-action="detail" data-id="${id}" aria-label="Apri ${postLabel(p)} di @${p.handle}"><span>${icon('instagram',28)} @${esc(p.handle)}</span>${p.thumbnail?`<img loading="lazy" decoding="async" referrerpolicy="no-referrer" src="${esc(p.thumbnail)}" alt="">`:''}<b>${postLabel(p)}</b>${p.score!=null?`<em title="Rispetto alla mediana dei post precedenti dello stesso formato">${p.score.toLocaleString('it-IT',{maximumFractionDigits:2})}×</em>`:''}</button>`:''}
    <button type="button" class="profile" data-action="detail" data-id="${id}" aria-label="Apri scheda di @${p.handle}">${identity(p)}</button>
    ${account&&data.accountSelecting?`<button type="button" class="save icon-btn" data-action="account-select-toggle" data-id="${esc(p.handle)}" aria-pressed="${data.accountSelection.has(p.handle)}" aria-label="Seleziona @${esc(p.handle)}" title="Seleziona account">${data.accountSelection.has(p.handle)?icon('check',20):'<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><rect x="2" y="2" width="16" height="16" rx="3" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>'}</button>`:account?accountSaveButton(p.handle,data,true):saveButton(p.id,data.saved.includes(p.id))}
    <button type="button" class="topic" data-action="${account?'related':'detail'}" data-id="${id}" title="${esc(tag+' · '+secondary)}">
      <strong>${esc(tag)}</strong><span>${esc(secondary)}</span></button>
    <div class="stats">${account?`${p.followers!=null?`<span title="${fmt(p.followers)} follower · ${showDate(p.date)}"><b>${short(p.followers)}</b> follower</span>`:''}
      ${p.country?`<span title="Paese associato · ${esc(nation(p.country))}">${icon('pin',14)}${esc(nation(p.country))}</span>`:''}`:
      formatStats(p).map(([pic,n,v])=>`<span title="${fmt(v)} ${n}">${icon(pic,15)}${short(v)}</span>`).join('')}
      ${!account&&p.published?`<span>${showDate(p.published)}</span>`:''}</div>
    <div class="card-foot">
      ${account?external(profileURL(p),'Profilo','instagram')+external(profileURL(p)+'reels/','Reel','reel'):external(p.url,'Apri su Instagram','instagram')}
      ${account?action('account-posts','Post','reel',p.handle):accountSaveButton(p.handle,data)}
      ${control('more','Altre azioni','more',p.id,data.notes[p.id]?'with-note':'')}
    </div>
  </article>`;
}
export function collectionBar(data,selected){
  const tabs=[{key:'all',name:'Tutti i salvati',ids:data.saved},...data.folders];
  return `<div class="folders">${tabs.map(f=>`<button class="folder-chip" data-action="folder" data-key="${esc(f.key)}" aria-pressed="${selected===f.key}">${icon(f.key==='all'?'bookmark':'folder',17)}${esc(f.name)}<b>${f.ids.length}</b></button>`).join('')}
    ${selected!=='all'?control('edit-folder','Modifica raccolta','edit'):''}
    ${action('new-folder','Nuova raccolta','plus','','secondary')}</div>`;
}
export function empty(searching,page,folder,hasLinks){
  let title='Nessun risultato',hint='Prova una ricerca diversa o modifica i filtri.',btn=action('reset','Azzera ricerca e filtri','','','primary'),pic='search';
  if(!searching&&page==='collezione'){
    title=folder?'Raccolta vuota':'Nessun contenuto salvato';
    hint=folder?'Usa il menu di un profilo o di un link per aggiungerlo alla raccolta.':'Usa il segnalibro per ritrovare qui profili, reel e post.';
    pic='bookmark';btn=action('home','Esplora i profili','','','primary');
  }
  if(page==='feed'&&!hasLinks){
    title='Crea il tuo feed';pic='reel';
    hint='Apri un profilo, copia il link di un reel o di un post da Instagram e aggiungilo qui. Potrai confrontare le statistiche che inserisci e organizzare i link in raccolte.';
    btn=action('add','Aggiungi un link','plus','','primary')+action('home','Esplora i profili','','','secondary');
  }
  return `<div class="empty">${icon(pic,36)}<h2>${title}</h2><p>${hint}</p>${btn}</div>`;
}
export function embedURL(p){
  const match=String(p.url??'').match(/^https:\/\/www\.instagram\.com\/(p|reel)\/([A-Za-z0-9_-]{5,32})\/$/);
  return match?'https://www.instagram.com/'+match[1]+'/'+match[2]+'/embed/':'';
}
export function detail(p,data,position,total,parent=null){
  const account=p.type==='account',saved=data.saved.includes(p.id),embed=account?'':embedURL(p);
  const rows=[['layers','Nicchia',p.niche],['branch','Sottonicchia',p.sub]];
  if(account){
    if(p.country)rows.push(['pin','Paese associato',nation(p.country)]);
    if(p.language)rows.push(['globe','Lingua indicativa',langName(p.language)]);
    if(p.followers!=null)rows.push(['user','Follower',fmt(p.followers)],['calendar','Rilevazione',showDate(p.date)]);
    if(p.follows_count!=null&&/^\d+$/.test(p.follows_count))rows.push(['user','Seguiti',fmt(Number(p.follows_count))]);
    if(p.media_count!=null&&/^\d+$/.test(p.media_count))rows.push(['photo','Contenuti Instagram',fmt(Number(p.media_count))]);
    if(p.website)rows.push(['globe','Sito web',p.website]);
    if(p.round)rows.push(['layers','Round',String(p.round)]);
    if(p.manual)rows.push(['user','Origine','Aggiunto manualmente']);
    if(p.kind!=='c')rows.push(['user','Tipo',p.kind==='o'?'Organizzazione':'Persona']);
  }else{
    if(p.published)rows.push(['calendar','Pubblicazione',showDate(p.published)]);
    if(p.score!=null)rows.push(['layers','Viralità',p.score.toFixed(2)+'×']);
    rows.push(...formatStats(p).map(([pic,name,v])=>[pic,name,fmt(v)]));
  }
  return `<div class="detail-body">
    ${parent?action('profile-back','Torna al profilo','prev',parent,'secondary profile-back'):''}
    <h2 id="dialog-title">${identity(p)}</h2>
    ${embed?`<div class="post-embed"><p class="muted">Se l'anteprima non si carica, ${external(p.url,"apri su Instagram","instagram")}.</p><iframe src="${esc(embed)}" title="Post Instagram di @${esc(p.handle)}" loading="eager" referrerpolicy="no-referrer" allow="fullscreen; encrypted-media" allowfullscreen></iframe></div>`:''}
    ${account?(p.biography?`<p class="post-text">${esc(p.biography)}</p>`:''):`<p class="post-text"><b>${postLabel(p)}</b> ${esc(p.caption)}</p>`}
    <dl class="numbers">${rows.map(([pic,name,v])=>`<div><dt>${icon(pic,17)}${name}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>
    <div class="outlinks">${account?external(profileURL(p),'Profilo Instagram','instagram','primary')+external(profileURL(p)+'reels/','Reel','reel','secondary'):external(p.url,'Apri su Instagram','instagram','primary')+(p.discovered?'':action('edit-link','Modifica','edit',p.id,'secondary'))}</div>
    <div class="detail-actions">
    ${accountSaveButton(p.handle,data)}
    ${action('save',saved?'Salvato in Collezione':'Salva in Collezione','bookmark',p.id,saved?'secondary marked':'secondary')}
    ${control('organize','Organizza in raccolte','folder',p.id,'secondary')}
    ${control('copy','Copia link','copy',p.id,'secondary')}
    ${control('note','Scrivi una nota','edit',p.id,'secondary')}
    ${account?control('add','Aggiungi post o reel al feed','plus',p.id,'secondary'):control('delete-link','Elimina dal feed','trash',p.id,'secondary')}</div>
    ${data.notes[p.id]?`<p class="note">${esc(data.notes[p.id])}</p>`:''}
    <p class="muted">${account?(p.followers!=null?'Follower alla data indicata. ':'')+'Nicchia e paese sono indicativi.':'Link e statistiche inseriti su questo dispositivo.'}</p>
    ${account?`<section class="profile-preview"><div class="profile-preview-head"><h3>Post importati</h3><div class="folders" role="group" aria-label="Ordina post"><button type="button" class="folder-chip" data-action="profile-sort" data-value="recent" aria-pressed="true">Recenti</button><button type="button" class="folder-chip" data-action="profile-sort" data-value="views" aria-pressed="false">Più visti</button><button type="button" class="folder-chip" data-action="profile-sort" data-value="likes" aria-pressed="false">Più apprezzati</button></div></div><div id="profile-results"></div></section>`:''}
    ${!parent&&total>1?`<div class="steps">${control('prev','Precedente','prev')}<small class="muted">${fmt(position+1)} di ${fmt(total)}</small>${control('next','Successivo','next')}</div>`:''}
  </div>`;
}
export function linkForm(creator,post){
  return `<form class="fields" id="link-form" data-id="${esc(post?.id??'')}">
    <label>Account del catalogo<input name="handle" autocapitalize="off" autocomplete="off" placeholder="@account" required maxlength="31" value="${esc(creator?.handle??'')}" ${!creator?'autofocus':''}></label>
    <label>Link Instagram<input name="url" type="url" required placeholder="https://www.instagram.com/reel/…" value="${esc(post?.url??'')}" ${creator?'autofocus':''}></label>
    <label>Descrizione<textarea name="caption" rows="3" maxlength="500" placeholder="Facoltativa">${esc(post?.caption??'')}</textarea></label>
    <details ${post?'open':''}><summary>Data e statistiche facoltative</summary><div class="fields">
      <label>Data di pubblicazione<input name="published" type="date" value="${esc(post?.published??'')}"></label>
      ${numberField('views','Visualizzazioni',post?.views)}${numberField('likes','Mi piace',post?.likes)}${numberField('comments','Commenti',post?.comments)}
    </div></details>
    <p class="muted">Il link e le statistiche restano in questo browser. I dati si inseriscono a mano.</p>
    <p id="link-error" role="alert" hidden></p><button class="primary">${post?'Salva modifiche':'Aggiungi al feed'}</button></form>`;
}
export function settings(data,index,full){
  return `<div class="settings">
    <section class="group"><h2>Il mio spazio</h2>
    <button class="row" data-action="account">${icon('user')}<span>${esc(data.name)}<small>Raccolte e note in questo browser</small></span>${icon('edit',18)}</button></section>
    <section class="group"><h2>Aspetto</h2>
      <button class="row" data-action="theme" aria-pressed="${data.dark}">${icon('moon')}<span>Tema scuro</span><span class="toggle"></span></button>
      <button class="row" data-action="change-layout">${icon(data.layout)}<span>Visualizzazione</span><b>${data.layout==='list'?'Elenco':data.layout==='grid6'?'Griglia 6':'Griglia'}</b>${icon('chevrons',17)}</button>
    </section>
    <section class="group"><h2>Catalogo${full?' riservato':''}</h2>
      <button class="row" data-action="home">${icon('grid')}<span>Esplora i profili<small>${fmt(index.items.length)} account · ${index.niches.length} nicchie · ${index.topics.size} sottonicchie</small></span>${icon('next',18)}</button>
      <button class="row" data-action="sources">${icon('layers')}<span>Fonti e date</span>${icon('next',18)}</button>
      <button class="row" data-action="help">${icon('help')}<span>Supporto e guida</span>${icon('next',18)}</button>
      ${full?`<button class="row" data-action="leave">${icon('lock')}<span>Torna al catalogo pubblico<small>Per rientrare usa il link riservato. Le raccolte restano separate.</small></span>${icon('next',18)}</button>`:''}
    </section></div>`;
}
