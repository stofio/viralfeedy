export function forgetAccess(){
  try {sessionStorage.removeItem('vf.catalog.session')} catch {}
}
export async function fetchCatalog(){
  forgetAccess();
  if(location.hash.startsWith('#catalogo='))history.replaceState(null,'',location.pathname+location.search+'#esplora');
  const response=await fetch('?directory&taxonomy',{cache:'no-store'});
  if(!response.ok)throw Error('Directory unavailable');
  const {items:directory,taxonomy}=await response.json();
  const items=directory.map(p=>({...p,id:p.handle,type:'account',state:'active',sub:p.sub||'',name:p.name||'',
    round:Number(p.round)||1,manual:!!Number(p.manual),sample:Number(p.sample)||0,followers:p.followers==null?null:Number(p.followers),date:p.date||''}));
  return {items,taxonomy,full:false,denied:false};
}
