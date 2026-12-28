import { linkRecord } from './model.js';
const storageKey=full=>'vf.workspace.2.'+(full?'full':'public');
const initial=()=>({name:'Il mio spazio',dark:false,compact:false,layout:'grid',feedLayout:'grid',saved:[],folders:[],notes:{},links:[]});
export function loadWorkspace(byId,full){
  try{
    const raw=JSON.parse(localStorage.getItem(storageKey(full)));
    if(!raw||!Array.isArray(raw.saved))return initial();
    const links=[],linkIds=new Set();
    for(const seed of raw.links??[]){
      try{
        const post=linkRecord(seed,byId);
        if(!linkIds.has(post.id)){linkIds.add(post.id);links.push(post)}
      }catch{}
    }
    // Discovered posts outside the current page are restored from the server.
    const exists=id=>byId.has(id)||linkIds.has(id)||/^ig:[A-Za-z0-9_-]{5,32}$/.test(id);
    const saved=[...new Set(raw.saved.filter(exists))];
    const folders=raw.folders.filter(f=>typeof f.name==='string'&&/^f\d+$/.test(f.key)&&Array.isArray(f.ids))
      .map(f=>({key:f.key,name:f.name.slice(0,35),ids:[...new Set(f.ids.filter(n=>saved.includes(n)))]}));
    return {links,saved,folders,name:typeof raw.name==='string'&&raw.name.trim()?raw.name.slice(0,42):initial().name,
      dark:!!raw.dark,compact:!!raw.compact,layout:raw.layout==='list'?'list':'grid',feedLayout:['grid','grid6','list'].includes(raw.feedLayout)?raw.feedLayout:'grid',
      notes:Object.fromEntries(Object.entries(raw.notes||{}).filter(([id,v])=>exists(id)&&typeof v==='string').map(([id,v])=>[id,v.slice(0,1500)]))};
  }catch{return initial()}
}
export function persist(data,full){
  try{localStorage.setItem(storageKey(full),JSON.stringify(data));return true}catch{return false}
}
