import { test } from 'node:test';
import { strict as assert } from 'node:assert';
import { readFileSync } from 'node:fs';
import { expandRows, unlockCatalog } from './snapshot.mjs';
import {fetchCatalog} from '../dist/js/catalog.js';
import { defaultFilters, feedDefaults, prepareCatalog, filterItems, linkRecord, combineLink, toggleSave, assignFolders, esc } from '../dist/js/model.js';
import { loadWorkspace, persist } from '../dist/js/store.js';
import { card, subs, detail, filterBar, advanced } from '../dist/js/views.js';

const bytes=readFileSync('dist/assets/catalog/accounts.json'), base=JSON.parse(bytes);
const payload=readFileSync('dist/assets/catalog/supplement.bin');
const data=prepareCatalog(expandRows(base));
const lookup=(opts={},q='')=>filterItems(data.items,{...defaultFilters,...opts},q,[]);
const state={saved:[],notes:{}};
test('public profiles, unique handles and per-account measurements',()=>{
  assert.equal(data.items.length,9911);
  assert.equal(data.items.length,data.byId.size);
  assert.equal(data.niches.length,25);
  assert.equal(data.topics.size,102);
  assert.equal(lookup({measured:true}).length,9750);
  assert.equal(lookup({country:'IT'}).length,266);
  assert.equal(lookup({sample:true}).length,0);
  for(const p of data.items){
    assert.match(p.handle,/^[a-z0-9_.]{1,30}$/);
    assert.equal(p.followers==null,!p.date);
    assert.ok(data.topics.get(p.sub).has(p.niche));
  }
});
test('search, niche, subniche and ranking',()=>{
  assert.equal(lookup({},'@KHABY00')[0].handle,'khaby00');
  assert.equal(lookup({},'Bottura chef')[0].handle,'massimobottura');
  assert.equal(lookup({},'educazione curiosita').length,411);
  assert.ok(lookup({country:'IT',niche:'Cucina'}).some(p=>p.handle==='massimobottura'));
  assert.ok(Object.keys(subs(data,{niche:'Cucina'})).includes('Chef'));
  assert.equal(lookup({minFollowers:'0'}).length,9750);
  const ranked=lookup({sort:'followers'});
  assert.ok(ranked[0].followers>100000000);
  assert.equal(ranked.at(-1).followers,null);
  assert.equal(lookup({kind:'people'}).length+lookup({kind:'org'}).length,data.items.length);
  assert.equal(lookup({minFollowers:'1000000',niche:'Immobiliare'}).length,0);
  assert.match(filterBar(data,defaultFilters,false,false),/Italia/);
  assert.doesNotMatch(advanced(data,defaultFilters,false,false),/500 profili/);
});
test('no invented content, valid links, safe card and detail text',()=>{
  const p=data.byId.get('khaby00'), first=card(p,state);
  assert.match(first,/instagram.com\/khaby00\/reels\//);
  assert.doesNotMatch(first,/<img|demo|undefined/);
  const info=detail(p,state,0,1);
  assert.match(info,/77\.337\.682/);
  assert.match(info,/22 dic 2026/);
  const unknown=data.items.find(p=>p.followers===null);
  assert.doesNotMatch(card(unknown,state),/ follower/);
  const malicious='<svg onload="test">';
  assert.ok(!detail({...p,name:malicious},{...state,notes:{[p.id]:malicious}},0,2).includes(malicious));
  assert.equal(esc('<&>'),'&lt;&amp;&gt;');
});
test('Instagram link types, missing counters, canonical links and filtering',()=>{
  const byId=data.byId, input={handle:'@KHABY00',url:'https://www.instagram.com/reels/abc_DEFghij/?igsh=example',views:0};
  const added=linkRecord(input,byId);
  assert.equal(added.url,'https://www.instagram.com/reel/abc_DEFghij/');
  assert.equal(added.likes,null);assert.equal(added.views,0);
  const link=combineLink(added,byId.get(added.handle));
  assert.equal(filterItems([link],{...feedDefaults,type:'reel',minViews:'0'},'khaby',[]).length,1);
  assert.equal(filterItems([link],{...feedDefaults,minLikes:'0'},'',[]).length,0);
  assert.equal(filterItems([link],{...feedDefaults,days:'7'},'',[]).length,0);
  assert.equal(linkRecord({...input,url:'https://instagram.com/p/abc_DEFghij/'},byId).type,'post');
  for(const change of [{url:'https://www.instagram.com.fake.test/p/abc_DEFghij/'},{url:'javascript:void(0)'},{views:-1},{handle:'@missing.creator.000'},{url:'https://www.instagram.com/someoneelse/reel/a_b_23/'},{published:'2026-02-30'}]){
    assert.throws(()=>linkRecord({...input,...change},byId));
  }
});
test('empty start, independent stores, folders, notes and reload',()=>{
  const saved=new Map([['vf.workspace.1','{"saved":[1,2,3]}']]);
  globalThis.localStorage={getItem:k=>saved.get(k),setItem:(k,v)=>saved.set(k,v)};
  const a=loadWorkspace(data.byId,false);
  assert.deepEqual(a.saved,[]);
  a.folders=[{key:'f1',name:'A',ids:[]},{key:'f2',name:'B',ids:[]}];
  const id='khaby00';
  a.notes[id]='Idea';
  for(let i=0;i<2;i++)assignFolders(a,id,['f1','f2']);
  assert.deepEqual(a.saved,[id]);
  assert.deepEqual(a.folders.map(f=>f.ids),[[id],[id]]);
  assert.ok(persist(a,false));
  assert.deepEqual(loadWorkspace(data.byId,true).saved,[]);
  assert.deepEqual(loadWorkspace(data.byId,false),a);
  assert.equal(toggleSave(a,id),false);
  assert.deepEqual(a.folders.map(f=>f.ids),[[],[]]);
  assert.equal(a.notes[id],'Idea');
  delete globalThis.localStorage;
  assert.equal(persist(a,false),false);
});
test('preview rejects an invalid link',async()=>{
  await assert.rejects(unlockCatalog(bytes,payload,'a'.repeat(43)));
});
test('full private catalog and balanced sample',{skip:!process.env.VF_LINK_FILE},async()=>{
  const key=readFileSync(process.env.VF_LINK_FILE,'utf8').trim().split('#catalogo=')[1];
  const extra=await unlockCatalog(bytes,payload,key);
  const catalog=prepareCatalog(expandRows(base,extra));
  assert.equal(catalog.items.length,30756);
  assert.equal(catalog.byId.size,30756);
  assert.equal(catalog.topics.size,153);
  assert.equal(catalog.items.filter(p=>p.country==='IT').length,974);
  assert.equal(catalog.items.filter(p=>p.language==='it').length,111);
  const sample=filterItems(catalog.items,{...defaultFilters,sample:true},'',[]);
  assert.equal(sample.length,500);
  for(const n of catalog.niches)assert.equal(sample.filter(p=>p.niche===n).length,20);
  assert.equal(sample.filter(p=>p.country==='IT').length,119);
  assert.equal(sample[0].sample,1);
  for(const p of extra.rows)assert.ok(!data.byId.has(p[0]));
  for(const path of ['public/index.php','dist/js/catalog.js','dist/js/app.js','dist/index.html']){
    assert.ok(!readFileSync(path,'utf8').includes(key),'Link leaked into '+path);
  }
});

import {curate} from '../dist/js/selection.js';
test('launch selection keeps a reversible archive and a 50-profile cohort',()=>{
  const all=curate(expandRows(base));
  const active=all.filter(x=>x.state==='active');
  assert.equal(active.length,72);
  assert.equal(new Set(active.map(p=>p.niche)).size,8);
  assert.equal(active.filter(p=>p.sample).length,50);
  assert.equal(all.find(p=>p.handle==='cristiano').state,'archive');
  assert.equal(all.length,base.rows.length);
});

test('directory shows empty niches, scopes shared topics and filters profiles and posts',async t=>{
  const tarot='Tarocchi e divinazione',astro='Astrologia e zodiaco',spirit='Spiritualità ed esoterismo';
  const taxonomy={[tarot]:['Tarocchi in amore'],[astro]:['Segni zodiacali'],[spirit]:['Rituali e magia']};
  const items=[
    {handle:'cards',niche:tarot,sub:'Tarocchi in amore'},
    {handle:'stars',niche:astro,sub:'Segni zodiacali'},
    {handle:'other',niche:'Altro',sub:'Segni zodiacali'}
  ].map(p=>({...p,country:'',language:'it'}));
  globalThis.location={hash:''};
  t.after(()=>{delete globalThis.location});
  t.mock.method(globalThis,'fetch',async url=>{
    assert.equal(url,'?directory&taxonomy');
    return Response.json({taxonomy,items});
  });
  const directory=await fetchCatalog(), index=prepareCatalog(directory.items,directory.taxonomy);
  assert.deepEqual(index.topics.get('Segni zodiacali'),new Set([astro,'Altro']));
  assert.ok(index.niches.includes(spirit));
  assert.deepEqual(Object.keys(subs(index,{niche:spirit})),['','Rituali e magia']);
  assert.deepEqual(Object.keys(subs(index,{niche:astro})),['','Segni zodiacali']);
  assert.match(filterBar(index,{...feedDefaults,niche:tarot},false,true,true),/Tarocchi in amore/);
  const f={...defaultFilters,niche:tarot,sub:'Tarocchi in amore'};
  assert.deepEqual(filterItems(index.items,f,'',[]).map(x=>x.handle),['cards']);
  const posts=index.items.map(p=>combineLink({type:'reel',caption:'',url:'',id:'reel-'+p.id},p));
  assert.deepEqual(filterItems(posts,{...f,type:'reel'},'',[]).map(x=>x.handle),['cards']);
});

test('saved creator bookmark is separate from the post bookmark',()=>{
  const creator=data.byId.get('khaby00');
  const saved={saved:[],accountSaved:['khaby00'],notes:{},layout:'grid'};
  assert.match(card(creator,saved),/data-action="save-account" data-id="khaby00" aria-pressed="true"/);
  const post={...combineLink(linkRecord({handle:'khaby00',url:'https://instagram.com/reel/abc_DEFghij/'},data.byId),creator),discovered:true,posted:0};
  const rendered=card(post,saved);
  assert.match(rendered,/data-action="save-account" data-id="khaby00" aria-pressed="true"/);
  assert.match(rendered,/data-action="save" data-id="ig:abc_DEFghij" class="save icon-btn" aria-pressed="false"/);
});

test('account popup contains bounded profile preview and post popup embeds only canonical Instagram links',async()=>{
  const {embedURL}=await import('../dist/js/views.js');
  const creator=data.byId.get('khaby00');
  const workspace={saved:[],accountSaved:[],notes:{},layout:'grid'};
  assert.match(detail(creator,workspace,0,1),/id="profile-results"/);
  const post=combineLink(linkRecord({handle:'khaby00',url:'https://instagram.com/reel/abc_DEFghij/'},data.byId),creator);
  assert.equal(embedURL(post),'https://www.instagram.com/reel/abc_DEFghij/embed/');
  assert.equal(embedURL({url:'https://www.instagram.com.evil.example/p/abc_DEFghij/'}),'');
  const html=detail(post,workspace,0,1,'khaby00');
  assert.match(html,/src="https:\/\/www.instagram.com\/reel\/abc_DEFghij\/embed\/"/);
  assert.match(html,/data-action="profile-back" data-id="khaby00"/);
  assert.match(html,/href="https:\/\/www.instagram.com\/reel\/abc_DEFghij\/"/);
});
test('saving an account does not reset the current page and profile request uses exact handle',()=>{
  const app=readFileSync('dist/js/app.js','utf8');
  const fn=app.slice(app.indexOf('async function saveAccount('),app.indexOf('function setAccountScope('));
  assert.doesNotMatch(fn,/pageNo\s*=/);
  assert.match(fn,/btn\.dataset\.id!==handle/);
  const route=readFileSync('server/routes.php','utf8');
  assert.match(route,/a\.handle=\?/);
  assert.match(route,/\$args\[\]=\$profile/);
});

test('Italian astrology import uses unique handles and the existing Italy filter',()=>{
  const php=readFileSync('server/routes.php','utf8');
  const data=php.match(/<<<'ITALIAN_ASTRO'\n([\s\S]+?)\nITALIAN_ASTRO;/)[1];
  const handles=data.split('\n').flatMap(line=>{
    const [index,...items]=line.split(' ');
    assert.ok(Number(index)>=0&&Number(index)<=9);
    return items;
  });
  assert.ok(handles.length>=70);
  assert.equal(new Set(handles).size,handles.length);
  for(const handle of handles)assert.match(handle,/^[a-z0-9_.]{1,30}$/);
  assert.match(php,/VALUES\(\?,\?,\?,\?,'IT','it','c',1,9,'active',\?\)/);
  assert.match(php,/UPDATE vf_account SET country='IT',lang='it' WHERE id=\? AND niche=9 AND state='active' AND is_public=1/);
  assert.match(php,/vfSeedItalianAstro\(vfDb\(\)\)/);
});

test('manual and round filters are independent and current accounts default to round 1',()=>{
  const rows=[{handle:'baseline',id:'baseline',niche:'Astrologia',sub:'Oroscopo'},
    {handle:'manual',id:'manual',round:2,manual:true,niche:'Astrologia',sub:'Oroscopo'},
    {handle:'research',id:'research',round:2,manual:false,niche:'Astrologia',sub:'Oroscopo'}].map(p=>({...p,country:'',language:'it'}));
  const catalog=prepareCatalog(rows);
  assert.deepEqual(catalog.rounds,[1,2]);
  assert.deepEqual(filterItems(rows,{...defaultFilters,round:'1'},'',[]).map(p=>p.handle),['baseline']);
  assert.deepEqual(filterItems(rows,{...defaultFilters,round:'2',source:'manual'},'',[]).map(p=>p.handle),['manual']);
  assert.deepEqual(filterItems(rows,{...defaultFilters,round:'2',source:'research'},'',[]).map(p=>p.handle),['research']);
  const bar=filterBar(catalog,{...defaultFilters,round:'2'},false,false);
  assert.match(bar,/name="round"/);assert.match(bar,/name="source"/);
});
test('saved history and profile enrichment have separate queues and bookmarks do not require table writes',()=>{
  const routes=readFileSync('server/routes.php','utf8'), batch=readFileSync('server/backfill.php','utf8');
  assert.match(routes,/vfVault\(\$state,'bookmarks'\)/);
  assert.match(routes,/vfSavedAccounts\(\$db\)/);
  assert.match(batch,/\$slot='saved-history'/);
  assert.match(batch,/\$slot='profiles'/);
  assert.match(batch,/\$profileOnly\?vfProfileFields\(\$handle\)/);
  assert.match(readFileSync('dist/css/feed.css','utf8'),/\.posts\.grid6\{grid-template-columns:repeat\(6/);
});
