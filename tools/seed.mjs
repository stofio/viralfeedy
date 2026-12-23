import fs from 'node:fs';
import {curate,groups} from '../dist/js/selection.js';
import {expandRows} from '../dist/js/catalog.js';
const base=JSON.parse(fs.readFileSync('dist/assets/catalog/accounts.json'));
const items=expandRows(base), seen=new Set(items.map(p=>p.handle));
if(process.argv[2]){
 const extra=JSON.parse(fs.readFileSync(process.argv[2]));
 for(const p of extra){
  if(seen.has(p.handle))continue;
  if(!/^[a-z0-9._]{1,30}$/.test(p.handle))throw Error('Invalid handle');
  seen.add(p.handle);
  items.push({...p,private:true});
 }
}
const hex=s=>"CONVERT(0x"+Buffer.from(s).toString('hex')+" USING utf8mb4)";
const val=v=>v==null?'NULL':v===''?"''":hex(String(v));
console.log('START TRANSACTION;');
groups.forEach(([name],i)=>console.log('INSERT INTO vf_niche VALUES ('+(i+1)+','+val(name)+') ON DUPLICATE KEY UPDATE label=VALUES(label);'));
const rows=curate(items).map(p=>[p.handle,p.name,p.source,p.sub,p.country,p.language,p.kind,+!p.private,groups.findIndex(g=>g[0]===p.niche)+1||null,p.state,
 {active:'Selezione editoriale',review:'Da verificare',archive:'Fuori dalle nicchie di lancio'}[p.state],p.sample||null,p.followers,p.date||null]);
for(let i=0;i<rows.length;i+=250)console.log('INSERT INTO vf_account(handle,name,source_topic,subtopic,country,lang,kind,is_public,niche,state,reason,pilot,followers,measured) VALUES '+rows.slice(i,i+250).map(r=>'('+r.map(val)+')').join(',')+' ON DUPLICATE KEY UPDATE handle=handle;');
console.log('COMMIT;');
