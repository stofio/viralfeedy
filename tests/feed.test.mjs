import { test } from 'node:test';
import { strict as assert } from 'node:assert';
import { readFileSync, statSync } from 'node:fs';
import { posts } from '../dist/js/demo.js';
import { defaultFilters, filterPosts, toggleSave, assignFolders, esc } from '../dist/js/model.js';
import { loadWorkspace, persist } from '../dist/js/store.js';
import { card, subs, detail } from '../dist/js/views.js';

const search=(opts={},term='')=>filterPosts(posts,{...defaultFilters,...opts},term,[2,7,16]);
test('default feed, date, format, sort and saved filter',()=>{
  assert.deepEqual(search().map(p=>p.id),Array.from({length:12},(_,i)=>i+1));
  assert.equal(search({hide:true}).length,10);
  assert.equal(search({type:'post'}).length,6);
  assert.equal(search({days:1,sort:'recent'})[0].id,9);
  assert.equal(search({days:0,type:''}).length,posts.length);
  assert.equal(search({sort:'likes'})[2].id,7);
  assert.equal(search({sort:'comments'})[2].id,7);
});
test('taxonomy and combined filters stay consistent',()=>{
  assert.deepEqual(Object.keys(subs(posts,{niche:'Viaggi'})),['','Città','Mare','Montagna']);
  assert.equal(search({niche:'Viaggi',sub:'Mare',days:30}).length,2);
  assert.deepEqual(search({language:'Inglese'}).map(p=>p.id),[9]);
  assert.equal(search({minViews:10000000,minLikes:500000}).length,1);
  assert.equal(search({type:'',days:0,account:'oltrelescale'}).length,2);
  assert.equal(search({},'@oltrelescale').length,1);
  assert.equal(search({},'PIÙ').length,0);
  assert.equal(search({},'citta')[0].id,12);
  assert.equal(search({},'Pasta pomodoro')[0].id,2);
});
test('saved ordering, duplicate prevention, folder cleanup and note independence',()=>{
  const data={saved:[2],folders:[{key:'a',ids:[]},{key:'b',ids:[]}],notes:{1:'Idea'}};
  assignFolders(data,1,['a','b']);assignFolders(data,1,['a','b']);
  assert.deepEqual(data.saved,[1,2]);
  assert.deepEqual(data.folders.map(f=>f.ids),[[1],[1]]);
  const result=filterPosts(posts,{...defaultFilters,hide:true},'',data.saved,[2,1]);
  assert.deepEqual(result.map(p=>p.id),[2,1]);
  assert.equal(toggleSave(data,1),false);
  assert.deepEqual(data.folders.map(f=>f.ids),[[],[]]);
  assert.equal(data.notes[1],'Idea');
  assert.equal(toggleSave(data,1),true);
});
test('browser storage and corrupt-data fallback',()=>{
  let value='{';
  globalThis.localStorage={getItem(){return value},setItem(_,v){value=v}};
  const state=loadWorkspace(posts.map(p=>p.id));
  assert.equal(state.layout,'grid');
  state.saved.push(1,1,98);
  state.dark=true;
  assert.equal(persist(state),true);
  const restored=loadWorkspace(posts.map(p=>p.id));
  assert.equal(restored.dark,true);
  assert.deepEqual(restored.saved,[2,7,16,1]);
  delete globalThis.localStorage;
  assert.equal(persist(state),false);
});
test('sample covers, avatars, IDs and accessible card actions',()=>{
  const state={saved:[2],notes:{1:'<svg onload="test">'}};
  assert.equal(new Set(posts.map(p=>p.id)).size,posts.length);
  for(const [index,p] of posts.entries()){
    assert.ok(p.hours>0 && p.likes<=p.views && p.comments>=0);
    const html=card(p,state,index);
    assert.match(html,/aria-label="Espandi contenuto"/);
    for(const [,src] of html.matchAll(/<img src="([^"]+)"/g)){
      const path='dist/'+src;
      assert.ok(statSync(path).size<80000);
      assert.equal(readFileSync(path).subarray(8,12).toString(),'WEBP');
    }
  }
  assert.equal(esc('<&>'),'&lt;&amp;&gt;');
  assert.ok(!detail(posts[0],state,0,posts.length).includes('<svg onload'));
});

