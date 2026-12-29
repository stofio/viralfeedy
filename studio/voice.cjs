// Optional local GPL meSpeak runtime installed separately outside the web root.
const dir=process.argv[2]
const me=require(dir+'/index.js')
me.loadConfig(require(dir+'/config.json'))
me.loadVoice(require(dir+'/it.json'))
process.stdout.write(me.speak(require('node:fs').readFileSync(0,'utf8'),{rawdata:'buffer',speed:151,pitch:44,amplitude:105}))
