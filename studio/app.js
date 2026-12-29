'use strict'
const $=s=>document.querySelector(s), app=$('#app')
const esc=x=>String(x??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))
const brand='<div class="brand"><span class="mark"></span>Video Studio</div>'
const styles={B1:'B1 · Line art', B9:'B9 · Whiteboard',B2:'B2 · Color'}
const shots={coffee:'Invitation',read:'Read receipt',rewind:'Memory',doubt:'Question',fact:'Evidence',reply:'Train reply'}
const ratios=['16:9','9:16','1:1']
const nav={
 Dashboard:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
 Projects:'M3 5h7l3 3h8v12H3zM3 10h18',
 Channels:'M3 5h18v13H3zM10 9l5 3-5 3zM8 21h8',
 Assets:'M3 4h18v16H3zM3 17l6-6 5 5 3-3 4 4M15 9h2',
 'Render queue':'M4 5h16M4 12h16M4 19h10M18 16l4 3-4 3z',
 Settings:'M3 6h7m4 0h7M3 18h10m4 0h4M10 4h4v4h-4zM13 16h4v4h-4z'}
let state, page='Dashboard', model, sel=0, tab='Script', quality='draft', scope='all', timer, saveTask, dirty=false, toastTimer, poll, busy=false
const data=()=>model.data, current=()=>data().scenes[sel]
const day=t=>new Date(t*1000).toLocaleString('en-GB',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'})
const opt=(choices,v)=>Object.entries(Array.isArray(choices)?Object.fromEntries(choices.map(x=>[x,x])):choices).map(([k,t])=>`<option value="${esc(k)}" ${String(v)===k?'selected':''}>${esc(t)}</option>`).join('')
const btn=(action,label,cls='')=>`<button type="button" data-act="${action}" class="${cls}">${label}</button>`
const active=j=>['processing','queued'].includes(j.state)
const projectName=j=>state.projects.find(p=>p.id===j.project)?.name||'Project'
const recent=(id,side)=>state.jobs.find(j=>j.project===id&&j.scope===side&&j.result)
const downloads=j=>['video.mp4','captions.srt','captions.vtt','project.json'].map(file=>`<a download="${esc(projectName(j))}-${j.id}.${file.split('.')[1]}" href="out/${j.id}/${file}" class="tight">${file.split('.')[1].toUpperCase()}</a>`).join('')
const setTheme=()=>document.documentElement.classList.toggle('light',localStorage.theme==='light')
setTheme()
function warn(e){
 clearTimeout(toastTimer)
 $('#toast').hidden=false
 $('#toast').textContent=e.message||e
 toastTimer=setTimeout(()=>$('#toast').hidden=true,6500)
}
async function api(url,body){
 const raw=body instanceof File
 const r=await fetch(url,body===undefined?{}:{method:'POST',headers:{'X-CSRF':state?.csrf||'','Content-Type':raw?'application/octet-stream':'application/json'},body:raw?body:JSON.stringify(body)})
 if(!r.ok){
   if(r.status===401&&url!=='login'&&!dirty)login()
   throw Error((await r.json().catch(()=>({}))).detail||({401:'Sign in to continue',413:'Upload limit is 12 MB'}[r.status]||'Request failed ('+r.status+')'))
 }
 return r.json()
}
function login(){
 clearTimeout(poll)
 app.innerHTML=`<form class="box stack login" id="login">${brand}<div class="stack short"><h1>Sign in</h1><p>Your private production workspace</p></div><label>Studio password<input type="password" name="password" required autocomplete="current-password" autofocus></label><button class="primary">Open workspace →</button></form>`
}
async function refresh(){state=await api('state')}
function watch(){
 clearTimeout(poll)
 if(!state.jobs.some(active))return
 poll=setTimeout(async()=>{
  try{
   await refresh()
   if(page==='Editor'){
    if($('#jobs'))$('#jobs').innerHTML=projectJobs()
    if($('#stage')&&(!$('video')||$('video').paused))preview()
   }else if(['Render queue','Dashboard','Projects'].includes(page))draw()
   watch()
  }catch(e){warn(e)}
 },1600)
}
function jobRow(j,compact=false){
 const r=j.result
 return `<div class="job"><div class="stack short"><strong>${compact?'#'+j.id:esc(projectName(j))} · ${j.scope==='all'?'Full video':'Scene'} · ${j.quality}</strong><small>${day(j.created)} · v${j.revision} · <span class="${r?'good':j.error?'warn':''}">${j.state}</span> ${r?' · '+r.seconds.toFixed(1)+'s · '+j.hits+'/'+j.total+' reused':''}</small>
 ${active(j)?`<progress max="${j.total||1}" value="${j.done}"></progress>`:''}
 ${j.error?`<span class="warn">${esc(j.error)}</span>`:''}
 ${r&&!compact?`<small>Rendered in ${r.wall}s · peak ${r.peak} MiB · ${(r.bytes/1e6).toFixed(2)} MB</small>`:''}</div>
 <div class="row wrap">${r?btn('view:'+j.id,'Play','tight')+downloads(j):active(j)?btn('cancel:'+j.id,'Cancel','tight'):btn('retry:'+j.id,'Retry','tight')}</div></div>`
}
function projectJobs(){
 return state.jobs.filter(j=>j.project===model.id).slice(0,3).map(j=>jobRow(j,true)).join('')||'<p>No renders yet.</p>'
}
function cards(){
 const rows=localStorage.view==='list'
 return `<div class="row spread"><h2>${page==='Dashboard'?'Recent projects':'All projects'}</h2>${btn('layout',rows?'Grid view':'List view','tight')}</div>
 <div class="${rows?'stack':'cards'}">${state.projects.slice(0,page==='Dashboard'?6:undefined).map(p=>{
  let j=recent(p.id,'all'), status=state.jobs.find(x=>x.project===p.id&&x.revision===p.revision&&x.scope==='all')?.state||'draft'
  return `<button class="card" data-act="open:${p.id}">${rows?'':`<div class="thumb">${j?`<img alt="" src="out/${j.id}/poster.jpg">`:`<b>${p.style}</b>`}</div>`}
   <div><span class="name ellipsis">${esc(p.name)}</span><small>${esc(state.channels.find(x=>x.id===p.channel)?.name||'Independent')} · ${p.ratio} · ${p.count} scenes</small>
   <span class="row spread"><small>${day(p.modified)}</small><small class="good">${status}${j?' · '+j.result.seconds.toFixed(1)+'s':''}</small></span></div></button>`
 }).join('')}</div>${state.projects.length?'':`<div class="box empty stack"><h2>Start your first cut</h2><p>Paste a script, arrange scenes and render a draft.</p>${btn('new','Create project','primary')}</div>`}`
}
function setup(isChannel){
 return `<form id="create" class="stack box editorform">
  <label>${isChannel?'Channel':'Project'} name<input name="name" required maxlength="90" placeholder="${isChannel?'Channel name':'Untitled video'}"></label>
  ${isChannel?'':`<label>Channel<select name="channel"><option value="0">Independent</option>${opt(Object.fromEntries(state.channels.map(c=>[c.id,c.name])))}</select></label>`}
  <div class="pair"><label>Language code<input name="lang" value="it" required pattern="[a-z]{2,3}"></label><label>Format<select name="ratio">${opt(ratios)}</select></label></div>
  <label>Starting style<select name="style">${opt(styles)}</select></label>
  <small>Italian can use the installed draft voice. Other languages require recorded audio.</small>
  <button class="primary">${isChannel?'Save channel':'Open editor'}</button></form>`
}
function mediaView(){
 return `<div class="stack"><div class="row wrap">${upload('asset','Add media')}<p>PNG or JPEG up to 5 MP, or mono PCM WAV, 16 bit, 48 kHz, 0.5–60 s.</p></div>
 <div class="cards">${state.media.map(m=>`<div class="box stack"><div class="ellipsis">${esc(m.name)}</div>${m.seconds?`<audio controls src="media/${m.id}"></audio>`:`<div class="thumb"><img alt="" src="media/${m.id}"></div>`}<small>${(m.bytes/1024).toFixed()} KB · ${m.seconds?m.seconds.toFixed(2)+' s':'Image'}</small></div>`).join('')}</div></div>`
}
function upload(id,title){return `<label class="upload tight">${title}<input hidden type="file" data-upload="${id}" accept="${id==='audio'?'.wav':id==='image'?'.png,.jpg,.jpeg':'.png,.jpg,.jpeg,.wav'}"></label>`}
function contents(){
 const jobs=state.jobs
 switch(page){
 case 'Dashboard':return `<div class="stats">${[['Projects',state.projects.length],['Active jobs',jobs.filter(active).length],['Failed jobs',jobs.filter(j=>j.error).length],['Free disk',(state.free/2**30).toFixed(1)+' GB']].map(([k,v])=>`<div class="box"><small>${k}</small><b class="num">${v}</b></div>`).join('')}</div><div class="spacer"></div>`+cards()+(jobs.length?`<h2>Latest renders</h2><div class="box">${jobs.slice(0,4).map(j=>jobRow(j)).join('')}</div>`:'')
 case 'Projects':return cards()
 case 'New project':return setup(false)
 case 'Channels':return setup(true)+state.channels.map(c=>`<div class="box">${esc(c.name)} · ${esc(c.lang)} · ${c.ratio} · ${styles[c.style]}</div>`).join('')
 case 'Assets':return mediaView()
 case 'Render queue':return `<p>Last 100 jobs. Each render uses the saved revision shown.</p><div class="box">${jobs.map(j=>jobRow(j)).join('')||'No jobs yet.'}</div>`
 case 'Settings':return `<div class="box stack editorform"><h2>Appearance</h2>${btn('theme','Switch to '+(localStorage.theme==='light'?'dark':'light')+' mode')}<h2>Voiceover</h2><p>Italian draft speech · ${state.voice?'Installed':'Unavailable'}<br>Recorded audio · WAV per scene</p><h2>Rendering</h2><p>One local worker · H.264 / AAC · no paid providers configured</p></div>`
 }
}
function draw(){
 if(page==='Editor'){editor();return}
 app.innerHTML=`<div class="shell"><nav>${brand}${Object.entries(nav).map(([k,d],i)=>(i===0?'<small>Workspace</small>':i===3?'<small>Production</small>':'')+btn('go:'+k,`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="${d}"/></svg>${k}`,k===page?'active':'')).join('')}<footer>${btn('logout','Sign out')}</footer></nav>
 <main><header><h1>${page}</h1>${page==='New project'?'':btn('new','＋ New project','primary')}</header><div class="stack">${contents()}</div></main></div>`
}

function editor(){
 const d=data(), s=current()
 const scenes=d.scenes.map((x,i)=>btn('scene:'+i,`<b>${String(i+1).padStart(2,'0')}</b><span class="ellipsis">${esc(x.label||x.text||'Untitled')}<small>${x.style} · ${x.audio?'WAV':'Draft voice'}</small></span>`,'scene '+(sel===i?'active':''))).join('')
 const script=`<div class="stack box"><div class="row spread"><h2>Script</h2><small id="count"></small></div><p>Paste one spoken phrase per line. Long lines split at sentence boundaries.</p>
 <textarea class="script" data-key="script" placeholder="Paste narration here…">${esc(d.script)}</textarea>
 <div class="row wrap">${btn('split',d.scenes.length?'Append as scenes':'Create scenes','primary')}${btn('import','Import .txt')}<input id="txt" hidden type="file" accept=".txt"></div><small>Script is a scratchpad. The storyboard holds the narration used for rendering.</small></div>`
 const timeline=d.scenes.map((x,i)=>btn('scene:'+i,`<span class="ellipsis">${i+1} · ${esc(x.label||x.shot)}</span><small>${x.style} · ${x.audio?(state.media.find(m=>m.id===x.audio)?.seconds||0).toFixed(1)+'s':'auto'}</small>`,'clip '+(sel===i?'active':''))).join('')
 const board=s?`<div class="row spread"><h2>Scene ${sel+1}</h2><div class="row">${btn('prev','←','tight')+btn('next','→','tight')+btn('dup','Duplicate','tight')+btn('remove','Remove','tight plain')}</div></div>
 <div id="stage" class="stack short"></div><div class="row wrap spread"><div class="row">${btn('render:scene','Render scene','primary')+btn('playall','Full preview')}</div><select class="control" id="quality">${opt({draft:'Draft · 360',hd:'HD · 720',full:'Full HD · 1080'},quality)}</select></div>
 <div class="timeline">${timeline}</div>`:`<div class="box empty stack"><p>Add a scene or paste a script to begin.</p>${btn('tab:Script','Go to script')}</div>`
 const inspector=`<h2>Project settings</h2><label>Name<input data-key="name" value="${esc(d.name)}" maxlength="90"></label><div class="pair">
 <label>Format<select data-key="ratio">${opt(ratios,d.ratio)}</select></label><label>Frame rate<select data-key="fps">${opt([24,25,30],d.fps)}</select></label></div>
 <label>Style for new scenes<select data-key="style">${opt(styles,d.style)}</select></label>
 <label class="row"><span class="row"><input type="checkbox" data-key="burn" ${d.burn?'checked':''}> Burn in subtitles</span></label>
 <p>Spoken language · ${esc(d.lang)}<br>${state.voice&&d.lang==='it'?'Missing recordings use the local Italian draft voice.':'Attach one WAV per scene.'}</p>
 <div class="hr"></div><h3>Version history</h3><label>Revision<input id="revision" type="number" min="1" max="${model.revision}" value="${model.revision}"></label>${btn('restore','Restore as a new revision')+btn('copy','Save project as copy')}`
 const mediaSelect=(key,name)=>`<div class="stack short"><label>${name}<select data-field="${key}"><option value="">${key==='audio'?'Default voice':'Draw from preset'}</option>${opt(Object.fromEntries(state.media.filter(m=>!!m.seconds===(key==='audio')).map(m=>[m.id,m.name])),s[key])}</select></label>${upload(key,key==='audio'?'Upload WAV':'Upload PNG / JPEG')}</div>`
 const props=s&&tab==='Storyboard'?`<h2>Scene properties</h2>
 <label>Narration & caption<textarea rows="3" maxlength="180" data-field="text">${esc(s.text)}</textarea></label>
 <small id="cueinfo">${s.cues?.length?s.cues.length+' timed captions. Changing text or audio resets the scene to a single caption.':''}</small>
 <label>Visual notes · never spoken<textarea rows="2" data-field="note" maxlength="500">${esc(s.note)}</textarea></label>
 <label>Screen title<input maxlength="18" data-field="label" value="${esc(s.label)}"></label>
 <label>Style<select data-field="style">${opt(styles,s.style)}</select></label>
 ${s.image?'':`<label>Drawing<select data-field="shot">${opt(shots,s.shot)}</select></label>`}
 ${s.style==='B9'?'<small>Whiteboard uses pen paths. Choose line art or color for an uploaded image.</small>':mediaSelect('image','Visual source')}
 ${mediaSelect('audio','Narration source')}
 ${s.audio?`<audio controls src="media/${s.audio}"></audio><small>Check your recording if the caption changes.</small>`:`<small>${state.voice&&d.lang==='it'?'Local Italian speech on render':'Upload a recording to render'} · One caption per recording</small>`}
 <div class="row">${btn('up','Move earlier','tight')+btn('down','Move later','tight')}</div>`:inspector
 app.innerHTML=`<div class="edit"><header><div class="row">${btn('go:Projects','‹ Projects','plain')}<h2 class="ellipsis">${esc(d.name)}</h2><small>${d.ratio} · ${d.fps} fps</small></div>
 <div class="row wrap"><small id="saved">${dirty?'Saving…':'Saved · v'+model.revision}</small>${btn('tab:Script','Script',tab==='Script'?'active':'plain')+btn('tab:Storyboard','Storyboard',tab==='Storyboard'?'active':'plain')+btn('render:all','Render video ↗','primary')}</div></header>
 <div class="bench"><aside class="stack"><div class="row spread"><h3>Scenes · ${d.scenes.length}</h3>${btn('add','＋ Add','tight')}</div><div class="list">${scenes}</div>${tab==='Storyboard'?btn('tab:Script','Project settings','plain'):''}</aside>
 <section>${tab==='Script'?script:board}<div class="box stack short"><div class="row spread"><h3>Recent jobs</h3>${btn('go:Render queue','All jobs →','tight plain')}</div><div id="jobs">${projectJobs()}</div></div></section>
 <aside class="stack">${props}</aside></div></div>`
 count()
 if($('#stage'))preview()
 $('.timeline .active')?.scrollIntoView({block:'nearest',inline:'nearest'})
}
function preview(job){
 const s=current(), j=job||recent(model.id,scope)
 if(j){
  if(!job&&$('#stage video')?.dataset.job===String(j.id))return
  $('#stage').innerHTML=`<div class="monitor"><video controls preload="metadata" data-job="${j.id}" src="out/${j.id}/video.mp4"></video></div>
  <div class="row spread wrap"><small>${j.scope==='all'?'Full video':'Scene'} · #${j.id} · v${j.revision} · ${j.quality} · ${j.result.seconds.toFixed(2)}s</small><div class="row wrap">${downloads(j)}</div></div>`
 }else $('#stage').innerHTML=`<div class="monitor">${s?.image?`<img src="media/${s.image}" alt="Source image">`:`<div class="empty stack"><span class="mark"></span><h2>${scope==='all'?'Full video':esc(s?.label||shots[s?.shot])}</h2><small>Render to preview with audio</small></div>`}</div>`
}
function count(){
 if(!$('#count'))return
 const n=data().script.trim().split(/\s+/).filter(Boolean).length
 $('#count').textContent=n+' words · ~'+Math.ceil(n*.4)+'s'
}
async function save(){
 clearTimeout(timer)
 if(saveTask)await saveTask
 if(!dirty||!model)return
 dirty=false
 const body=structuredClone(data())
 saveTask=api('save?pid='+model.id+'&rev='+model.revision,body).then(r=>{
   model.revision=r.revision
   if($('#saved'))$('#saved').textContent=dirty?'Saving…':'Saved · v'+r.revision
   if($('#revision'))$('#revision').max=r.revision
   const title=$('.edit header h2')
   if(title)title.textContent=data().name
 }).catch(e=>{dirty=true;if($('#saved'))$('#saved').textContent='Unsaved';throw e}).finally(()=>saveTask=null)
 await saveTask
}
function change(){
 dirty=true
 if($('#saved'))$('#saved').textContent='Saving…'
 clearTimeout(timer)
 timer=setTimeout(()=>save().catch(warn),600)
}
function newScene(text,i){
 return {id:crypto.randomUUID(),label:'',note:'',text,style:data().style,shot:Object.keys(shots)[i%6],audio:'',image:''}
}
async function openProject(id){
 await refresh()
 model=await api('project/'+id)
 page='Editor';dirty=false;sel=0;quality='draft';tab=data().scenes.length?'Storyboard':'Script'
 scope=current()?.id||'all'
 draw();watch()
}
async function go(where){
 await save()
 await refresh()
 page=where;model=null;draw();watch()
}
function select(i){
 tab='Storyboard';sel=Math.max(0,Math.min(i,data().scenes.length-1));scope=current()?.id||'all';draw()
}
async function act(key){
 const [action,arg]=key.split(':')
 const d=model?.data,arr=d?.scenes,s=arr?.[sel]
 switch(action){
 case 'logout':await api('logout',{});login();return
 case 'theme':localStorage.theme=localStorage.theme==='light'?'dark':'light';setTheme();break
 case 'layout':localStorage.view=localStorage.view==='list'?'grid':'list';break
 case 'go':return go(arg)
 case 'new':return go('New project')
 case 'open':return openProject(arg)
 case 'tab':tab=arg;break
 case 'scene':return select(+arg)
 case 'prev':case 'next':return select(sel+(action==='prev'?-1:1))
 case 'up':case 'down':{
   const i=sel+(action==='up'?-1:1)
   if(!arr[i])return
   arr.splice(i,0,...arr.splice(sel,1));change();return select(i)}
 case 'import':$('#txt').click();return
 case 'add':case 'dup':
   if(arr.length>=120)throw Error('Maximum 120 scenes')
   if(action==='dup')arr.splice(sel+1,0,{...s,id:crypto.randomUUID()})
   else arr.push(newScene('',arr.length))
   change();return select(action==='dup'?sel+1:arr.length-1)
 case 'split':{
   const lines=d.script.split(/\n+/).flatMap(line=>line.length>85?line.split(/(?<=[.!?])\s+/):[line]).map(x=>x.trim()).filter(Boolean)
   if(!lines.length||lines.length+arr.length>120||lines.some(x=>x.length>180))throw Error('Use up to 120 scenes with at most 180 characters per line.')
   const i=arr.length
   lines.forEach(x=>arr.push(newScene(x,arr.length)))
   change();return select(i)}
 case 'remove':
   if(confirm('Remove this scene? Previous revisions keep the original.')){arr.splice(sel,1);change();select(sel)}
   return
 case 'copy':{
   clearTimeout(timer)
   if(saveTask)await saveTask
   const r=await api('save',{...d,name:d.name.slice(0,80)+' (copy)'})
   return openProject(r.id)}
 case 'restore':{
   const v=+$('#revision').value
   if(!v||v>model.revision)return
   await save();model.data=(await api('project/'+model.id+'?version='+v)).data;change();await save();return select(0)}
 case 'render':{
   await save()
   scope=arg==='all'?'all':s.id
   await api(`render/${model.id}?rev=${model.revision}&scope=${scope}&quality=${quality}`,{})
   await refresh();tab='Storyboard';draw();watch();return}
 case 'playall':scope='all';preview();return
 case 'view':{
   const j=state.jobs.find(x=>x.id===+arg)
   if(!model||tab!=='Storyboard'||!current()){window.open('out/'+j.id+'/video.mp4','_blank','noopener');return}
   scope=j.scope;preview(j);$('#stage video').play().catch(warn);return}
 case 'cancel':case 'retry':await api('jobs/'+arg+'/'+action,{});await refresh();watch();break
 }
 draw()
}
app.onclick=async e=>{
 const b=e.target.closest('[data-act]')
 if(!b||busy)return
 try{busy=true;await act(b.dataset.act)}catch(err){warn(err)}finally{busy=false}
}
app.oninput=e=>{
 const x=e.target
 if(x.dataset.key){
   data()[x.dataset.key]=x.type==='checkbox'?x.checked:x.dataset.key==='fps'?+x.value:x.value
   change();count()
 }
 if(x.dataset.field){
   if(x.dataset.field==='text')x.value=x.value.replace(/[\r\n]+/g,' ')

   if(x.dataset.field==='style'&&x.value==='B9'&&current().image){x.value=current().style;warn('Select Draw from preset before switching to whiteboard.');return}
   if(['audio','text'].includes(x.dataset.field)&&current().cues?.length){
     current().cues=[]
     if($('#cueinfo'))$('#cueinfo').textContent='One caption for this scene. The previous revision retains timing.'
   }
   current()[x.dataset.field]=x.value;change()
   if(x.tagName==='SELECT')draw()
 }
 if(x.id==='quality')quality=x.value
}
app.onchange=async e=>{
 const x=e.target
 try{
  if(x.name==='channel'&&x.value!=='0'){
   const c=state.channels.find(c=>c.id===+x.value)
   for(const k of ['style','ratio','lang'])x.form.elements[k].value=c[k]
  }
  if(x.id==='txt'){data().script=await x.files[0].text();change();draw()}
  if(x.dataset.upload&&x.files[0]){
    const file=x.files[0],dest=x.dataset.upload,scene=model&&current()
    const id=await api('media?name='+encodeURIComponent(file.name),file)
    await refresh()
    if(dest!=='asset'&&scene&&model&&data().scenes.includes(scene)){
      if(!id.endsWith(dest==='audio'?'.wav':'.png'))throw Error('Wrong media type for this field')
      if(dest==='audio')scene.cues=[]
      scene[dest]=id;change()
    }
    draw()
  }
 }catch(err){warn(err)}
}
app.onsubmit=async e=>{
 e.preventDefault()
 const form=e.target, f=Object.fromEntries(new FormData(form))
 try{
   form.querySelector('button').disabled=true
   if(form.id==='login'){await api('login',f);return await go('Dashboard')}
   if(page==='Channels'){await api('channels',f);return await go('Channels')}
   const r=await api('save',{...f,channel:+f.channel})
   await openProject(r.id)
 }catch(err){warn(err)}finally{form.querySelector('button').disabled=false}
}
window.onbeforeunload=e=>{if(dirty||saveTask){e.preventDefault();e.returnValue=''}}
window.onkeydown=e=>{if((e.ctrlKey||e.metaKey)&&e.key==='s'&&model){e.preventDefault();save().catch(warn)}}
go('Dashboard').catch(e=>{if(!$('#login'))warn(e)})
