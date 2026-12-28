export const defaultFilters=Object.freeze({
  type:'', niche:'', sub:'', country:'', language:'', kind:'', minFollowers:'', measured:false, hide:false,
  sample:false, round:'', source:'', sort:'featured', days:'0', minLikes:'', minViews:''
});
export const feedDefaults=Object.freeze({...defaultFilters,sort:'added'});
export const periods={0:'Sempre',1:'Ultime 24 ore',7:'Ultimi 7 giorni',30:'Ultimi 30 giorni',90:'Ultimi 90 giorni'};
export const sortNames={featured:'In evidenza',followers:'Più follower',name:'Nome A–Z',date:'Ultime rilevazioni'};
export const postSort={score:'Viralità',added:'Ultimi aggiunti',recent:'Più recenti',views:'Visualizzazioni',likes:'Mi piace',comments:'Commenti'};
export const fmt=new Intl.NumberFormat('it-IT',{useGrouping:'always'}).format;
const dateFormat=new Intl.DateTimeFormat('it-IT',{day:'numeric',month:'short',year:'numeric'});
export const showDate=stamp=>stamp?dateFormat.format(new Date(stamp+'T12:00:00')):'';
const countries=new Intl.DisplayNames('it',{type:'region'});
const languages=new Intl.DisplayNames('it',{type:'language'});
const memo=(names)=>{
  const labels=new Map([['','']]);
  return code=>{if(!labels.has(code))labels.set(code,names.of(code));return labels.get(code)};
};
export const nation=memo(countries);
export const langName=memo(languages);
export const short=n=>n<1000?fmt(n):((n>=1e6?n/1e6:n/1000).toLocaleString('it-IT',{maximumFractionDigits:1})+(n>=1e6?' Mln':' mila'));
export const clean=v=>v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim();
export const esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export const extraCount=f=>['minFollowers','measured','language','sample','minLikes','minViews'].filter(k=>f[k]!=='0'&&f[k]).length;
export const custom=(f,defaults=defaultFilters)=>Object.keys(defaults).some(k=>f[k]!==defaults[k]);
export const profileURL=p=>'https://www.instagram.com/'+p.handle+'/';
const compareIt=new Intl.Collator('it',{sensitivity:'base'}).compare;
export function prepareCatalog(items,taxonomy={}){
  const byId=new Map(),topics=new Map(),regions=new Set(),languagesUsed=new Set();
  const niches=new Set(Object.keys(taxonomy)),rounds=new Set([1]);
  function addTopic(sub,niche){
    if(!topics.has(sub))topics.set(sub,new Set());
    topics.get(sub).add(niche);
  }
  for(const [niche,subs] of Object.entries(taxonomy)){
    for(const sub of subs)addTopic(sub,niche);
  }
  for(const p of items){
    byId.set(p.id,p);
    rounds.add(Number(p.round)||1);
    niches.add(p.niche);
    if(p.sub)addTopic(p.sub,p.niche);
    if(p.country)regions.add(p.country);
    if(p.language)languagesUsed.add(p.language);
    p.search=clean([p.handle,p.name,p.niche,p.sub,nation(p.country),langName(p.language)].join(' '));
    p.priority=p.sample?100+p.sample:p.country==='IT'?800:1000;
  }
  items.sort((a,b)=>a.priority-b.priority||(b.followers??-1)-(a.followers??-1)||compareIt(a.handle,b.handle));
  return {byId,items,topics,rounds:[...rounds].sort((a,b)=>a-b),regions:[...regions].sort((a,b)=>compareIt(nation(a),nation(b))),
    languages:[...languagesUsed].sort(),niches:[...niches].sort(compareIt)};
}
export function filterItems(items,f,term,saved,collection=null,now=Date.now()){
  const text=clean(term).replace(/^@/,'');
  const words=text.split(/\s+/).filter(Boolean);
  const hidden=f.hide?new Set(saved):null;
  const order=collection&&new Map(collection.map((k,i)=>[k,i]));
  const result=items.filter(p=>{
    if(order){
      if(!order.has(p.id))return false;
    } else if((f.type&&f.type!==p.type)||(f.niche&&f.niche!==p.niche)||(f.sub&&f.sub!==p.sub)
      ||(f.country&&f.country!==p.country)||(f.language&&p.language!==f.language)
      ||(f.kind==='people'&&p.kind==='o')||(f.kind==='org'&&p.kind!=='o')||(f.sample&&!p.sample)
      ||(f.round&&Number(f.round)!==(Number(p.round)||1))||(f.source==='manual'&&!p.manual)||(f.source==='research'&&p.manual)
      ||(f.measured&&p.followers==null)||hidden?.has(p.id)
      ||(+f.days&&(!p.published||now-new Date(p.published+'T23:59:59').getTime()>+f.days*86400000))
      ||(f.minFollowers!==''&&(p.followers==null||p.followers<+f.minFollowers))
      ||(f.minViews!==''&&(p.views==null||p.views<+f.minViews))
      ||(f.minLikes!==''&&(p.likes==null||p.likes<+f.minLikes)))return false;
    return !text||words.every(w=>p.search.includes(w));
  });
  if(order)return result.sort((a,b)=>order.get(a.id)-order.get(b.id));
  if(f.sort==='name')result.sort((a,b)=>compareIt(a.name||a.handle,b.name||b.handle));
  else if(f.sort==='date'||f.sort==='recent'){
    const key=f.sort==='date'?'date':'published';
    result.sort((a,b)=>(b[key]||'').localeCompare(a[key]||''));
  }else if(['followers','views','likes','comments','score'].includes(f.sort))result.sort((a,b)=>(b[f.sort]??-1)-(a[f.sort]??-1));
  else if(f.sample)result.sort((a,b)=>a.sample-b.sample);
  else if(text&&f.sort==='featured'){
    const rank=p=>p.handle===text?0:p.handle.startsWith(text)?1:2;
    result.sort((a,b)=>rank(a)-rank(b));
  }
  return result;
}
// Only canonical Instagram links are emitted. Discard query parameters and tracking fragments.
export function linkRecord(values,byId){
  const handle=String(values.handle??'').trim().replace(/^@/,'').toLowerCase();
  const creator=byId.get(handle);
  if(!creator)throw new Error('Scegli un account del catalogo.');
  let url;
  try{url=new URL(String(values.url))}catch{}
  const parts=url?.pathname.match(/^\/(?:([\w.]{1,30})\/)?(reels?|p)\/([A-Za-z0-9_-]{5,32})\/?$/);
  if(!parts||url.protocol!=='https:'||url.port||url.username||url.password||!['instagram.com','www.instagram.com','m.instagram.com'].includes(url.hostname))
    throw new Error('Inserisci il link diretto di un reel o post di Instagram.');
  if(parts[1]&&parts[1].toLowerCase()!==handle)throw new Error('Il profilo nel link è diverso da quello selezionato.');
  const type=parts[2]==='p'?'post':'reel',id='ig:'+parts[3];
  const published=String(values.published||'');
  if(published&&(!/^\d{4}-\d{2}-\d{2}$/.test(published)||!Number.isFinite(Date.parse(published))||new Date(published).toISOString().slice(0,10)!==published||new Date(published+'T00:00:00').getTime()>Date.now()))throw new Error('Controlla la data di pubblicazione.');
  const metric=v=>{
    if(v==null||v==='')return null;
    if(!/^\d{1,12}$/.test(String(v)))throw new Error('Usa numeri interi per le statistiche.');
    return Number(v);
  };
  return {id,type,handle,url:'https://www.instagram.com/'+(type==='post'?'p':'reel')+'/'+parts[3]+'/',
    caption:String(values.caption??'').trim().slice(0,500),published,views:metric(values.views),likes:metric(values.likes),comments:metric(values.comments)};
}
export function combineLink(post,creator){
  return {...creator,...post,search:creator.search+' '+clean(post.caption)+' '+post.url.toLowerCase()};
}
export function removeItem(data,id){
  data.saved=data.saved.filter(n=>n!==id);
  for(const folder of data.folders)folder.ids=folder.ids.filter(n=>n!==id);
}
export function toggleSave(data,id){
  if(!data.saved.includes(id)){data.saved.unshift(id);return true}
  removeItem(data,id);return false;
}
export function assignFolders(data,id,keys){
  if(!data.saved.includes(id))data.saved.unshift(id);
  for(const f of data.folders){
    if(keys.includes(f.key)){if(!f.ids.includes(id))f.ids.unshift(id)}
    else f.ids=f.ids.filter(n=>n!==id);
  }
}
