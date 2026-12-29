// Controller tests with stubbed element targets. Does not test layout or media playback.
const {readFileSync}=require('node:fs')
const vm=require('node:vm')
const assert=require('node:assert/strict')
const code=readFileSync(__dirname+'/../app.js','utf8')
const elements={'#app':{},'#count':{},'#stage':{},'#saved':{},'#jobs':{}}
const document={querySelector:key=>elements[key]||null,documentElement:{classList:{toggle(){}}}}
const workspace={jobs:[],free:1024**3,projects:[],media:[],channels:[],voice:true}
let saved={name:'Caffè',lang:'it',script:'Una prova.\nUna domanda?',ratio:'16:9',fps:24,burn:true,channel:0,style:'B1',scenes:[]}
const fetch=async(url,params)=>({ok:true,json:async()=>{
 if(url==='state')return workspace
 if(url.startsWith('save?')){saved=JSON.parse(params.body);return {id:1,revision:2}}
 if(url==='project/1')return {id:1,revision:1,data:structuredClone(saved)}
 throw Error(url)
}})
const context={document,window:{},crypto,localStorage:{},fetch,File,clearTimeout,setTimeout,structuredClone,assert,elements,confirm:()=>true}
vm.runInNewContext(code+'\n'+String.raw`
;(async()=>{
 await go('Dashboard')
 assert(app.innerHTML.includes('first cut'))
 for(const name of [...Object.keys(nav),'New project']){await go(name);assert(app.innerHTML.includes(name))}
 await openProject(1)
 assert(app.innerHTML.includes('Una domanda?'))
 await act('split')
 assert.equal(data().scenes.length,2)
 await act('dup')
 await act('down')
 assert.equal(sel,2)
 await act('remove')
 assert.equal(data().scenes.length,2)
 app.oninput({target:{dataset:{field:'label'},value:'<prova>'}})
 await save()
 assert.equal(model.revision,2)
 await openProject(1)
 assert(app.innerHTML.includes('&lt;prova&gt;'))
 assert.equal(data().scenes[1].label,'<prova>')
 await act('scene:1')
 assert(elements['#stage'].innerHTML.includes('Render to preview'))
 await act('tab:Script')
 assert(app.innerHTML.includes('Version history'))
})()`,context).then(()=>console.log('PASS editor navigation, script, order, editing, escaping and save')).catch(e=>{console.error(e);process.exitCode=1})
