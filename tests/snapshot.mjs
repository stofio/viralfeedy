// Legacy offline fixtures only. Production reads the authenticated directory.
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
