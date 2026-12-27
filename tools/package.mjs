// Produce the one atomic release file expected by the existing vfdeploy receiver.
// No npm dependencies. Run at the repository root with Node 22 or later.
import { readFileSync, writeFileSync, readdirSync, mkdirSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { gzipSync } from 'node:zlib';
import { extname } from 'node:path';
import { Script } from 'node:vm';
import { strict as assert } from 'node:assert';

const types = {'.bin':'application/octet-stream','.json':'application/json; charset=utf-8','.woff2':'font/woff2','.svg':'image/svg+xml','.txt':'text/plain; charset=utf-8',
  '.css':'text/css; charset=utf-8','.js':'text/javascript; charset=utf-8'};
const read = path => readFileSync('dist/'+path,'utf8');
const urls = new Map(), entries = [];
function add(path,raw) {
  const mime = types[extname(path)];
  assert.ok(mime && /^[\w./-]+$/.test(path), 'Unknown asset '+path);
  const name = path.replaceAll('/','-').replace(/^assets-/,'');
  const hash = createHash('sha256').update(raw).digest('hex').slice(0,16);
  const key = hash+'-'+name;
  const zip = /\.(js|css|txt|svg|json)$/.test(path);
  const encoded = (zip ? gzipSync(raw,{level:9}) : raw).toString('base64');
  entries.push(`        '${key}' => ['${mime}', ${zip?'true':'false'}, '${encoded}'],`);
  urls.set(path,'?asset='+key);
  return urls.get(path);
}

for(const file of readdirSync('dist/assets',{recursive:true,withFileTypes:true})){
  if (!file.isFile())continue;
  const path=file.parentPath.replaceAll('\\','/').replace(/^dist\//,'')+'/'+file.name;
  if(path.startsWith('assets/catalog/') && !path.endsWith('.txt'))continue;
  add(path,readFileSync('dist/'+path));
}
function asset(path) {
  assert.ok(urls.has(path),'Missing local file '+path);
  return urls.get(path);
}
const base = read('index.html');
const stylePaths = [...base.matchAll(/<link rel="stylesheet" href="([^"]+)">/g)].map(m=>m[1]);
const css = stylePaths.map(read).join('\n').replaceAll('../assets/fonts/inter.woff2',asset('assets/fonts/inter.woff2'));
assert.ok(!css.includes('../assets/'));
const styleUrl = add('site.css',Buffer.from(css));

// Link the six ES modules in dependency order. New imports must be listed here.
const order = ['catalog','icons','model','store','views','app'];
const files = order.map((name,index) => {
  const source = read('js/'+name+'.js');
  for(const match of source.matchAll(/^import .* from '\.\/(\w+)\.js';$/gm)){
    assert.ok(order.slice(0,index).includes(match[1]), 'Missing dependency '+match[1]);
  }
  return source.replace(/^import .*;$/gm,'').replace(/^export (?=const |function |async function )/gm,'');
});
const js = files.join('\n').replace(/'(assets\/[\w.\/-]+)'/g,(_,path)=>"'"+asset(path)+"'");
assert.ok(!js.includes('assets/'));
new Script('"use strict";\n'+js);
const scriptUrl=add('app.js',Buffer.from(js));
const html=base
  .replace(/\s*<link rel="(modulepreload|stylesheet)" [^>]+>/g,'')
  .replace('<script type="module" src="js/app.js"></script>',`<link rel="stylesheet" href="${styleUrl}">\n  <script type="module" src="${scriptUrl}"></script>`)
  .replace(/(src|href)="(assets\/[^"]+)"/g,(_,attr,path)=>attr+'="'+asset(path)+'"');
assert.ok(html.includes('<title>Viralfeedy</title>') && !html.includes('assets/'));
const init=html.match(/<script>(.*?)<\/script>/s)[1];
const template = readFileSync('tools/entry.php.in','utf8').replace('HTML_INIT_HASH',createHash('sha256').update(init).digest('base64'));
const backend=['backend','meta','manual','worker','security','api_testing','backfill','routes'].map(n=>readFileSync('server/'+n+'.php','utf8').replace('<?php','').replace('declare(strict_types=1);','')).join('\n');
const php = template.replace('// BACKEND',()=>backend).replace('    // ASSETS',()=>entries.sort().join('\n')).replace('<!-- HTML -->',()=>html);
mkdirSync('public',{recursive:true});
writeFileSync('public/index.php',php.trimEnd()+'\n');
console.log(`${urls.size} assets · ${Buffer.byteLength(html)} bytes HTML · ${gzipSync(css).length} bytes CSS · ${gzipSync(js).length} bytes JS (gzip)`);

