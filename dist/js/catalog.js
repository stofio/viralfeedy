import { curate } from './selection.js';
// Each public data file is also the authenticated context for its supplement.
const KEY_SLOT='vf.catalog.session';
const publicPath='assets/catalog/accounts.json';
const privatePath='assets/catalog/supplement.bin';
export function forgetAccess(){
  try {sessionStorage.removeItem(KEY_SLOT)} catch {}
}
export async function unlockCatalog(publicBytes, payload, code){
  if (!/^[\w-]{43}$/.test(code)) throw new Error('Invalid access code');
  const raw=Uint8Array.from(atob(code.replaceAll('-','+').replaceAll('_','/')+'='),c=>c.charCodeAt(0));
  const key=await crypto.subtle.importKey('raw',raw,'AES-GCM',false,['decrypt']);
  const opened=await crypto.subtle.decrypt({name:'AES-GCM',iv:payload.slice(0,12),additionalData:publicBytes},key,payload.slice(12));
  const stream=new Blob([opened]).stream().pipeThrough(new DecompressionStream('gzip'));
  return new Response(stream).json();
}
export function expandRows(base,extra){
  const edits=new Map(extra?.patch.map(([h,n,l])=>[h,[n,l]])??[]);
  function profile(record,local){
    const [handle,name,topic,kind,country,language]=record;
    const [niche,sub]=base.topics[topic], edit=edits.get(handle);
    return {id:handle,handle,name,niche,sub,kind,country,language:edit?.[1]??language,
      followers:local?null:record[6],date:local?'':record[7],sample:local?record[6]:edit?.[0]??0,type:'account'};
  }
  const items=base.rows.map(r=>profile(r,false));
  if(extra)for(const r of extra.rows) items.push(profile(r,true));
  return items;
}
export async function fetchCatalog(){
  const take=async path=>{
    const response=await fetch(path);
    if(!response.ok)throw new Error('Catalog unavailable');
    return new Uint8Array(await response.arrayBuffer());
  };
  let code;
  if(location.hash.startsWith('#catalogo=')){
    code=location.hash.slice('#catalogo='.length);
    history.replaceState(null,'',location.pathname+location.search+'#esplora');
    forgetAccess();
  }else try{ code=sessionStorage.getItem(KEY_SLOT) }catch{}
  const bytes=await take(publicPath);
  const base=JSON.parse(new TextDecoder().decode(bytes));
  let extra=null, denied=false;
  if (code){
    try{
      extra=await unlockCatalog(bytes,await take(privatePath),code);
      try{sessionStorage.setItem(KEY_SLOT,code)}catch{}
    }catch{forgetAccess();denied=true}
  }
  const rows=curate(expandRows(base,extra));
  let items=rows.filter(p=>p.state==='active');
  if(publicPath.startsWith('?asset=')){
    const response=await fetch('?directory');
    if(!response.ok)throw Error('Directory unavailable');
    const directory=await response.json();
    if(directory){
      // The live directory may include accounts absent from the original snapshot.
      const seed=new Map(rows.map(p=>[p.handle,p]));
      items=directory.map(entry=>{
        const handle=entry.handle, row=seed.get(handle);
        const profile={name:'',country:'',language:'',kind:'c',sub:'',followers:null,date:'',...row,...entry};
        return {...profile,id:handle,type:'account',state:'active',sample:Number(profile.sample)||0,
          followers:profile.followers==null?null:Number(profile.followers),date:profile.date||''};
      });
    }
  }
  return {items,original:expandRows(base,extra),full:!!extra,denied};
}
