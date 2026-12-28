import { test } from 'node:test';
import { strict as assert } from 'node:assert';
import { readFileSync } from 'node:fs';
import { gunzipSync } from 'node:zlib';
import { createHash } from 'node:crypto';
import { Script } from 'node:vm';
const release=readFileSync('public/index.php','utf8');
const [php,page]=release.split('?>');
const files=new Map();
for(const [,name,mime,zipped,content] of php.matchAll(/'([\w.-]+)' => \['([^']+)', (true|false), '([^']+)'\]/g)){
  const b=Buffer.from(content,'base64');
  files.set(name,{mime,body:zipped==='true'?gunzipSync(b):b});
}
const bySuffix=suffix=>[...files].find(([k])=>k.endsWith(suffix))[1].body.toString();
test('deployment checks and static asset allowlist',()=>{
  assert.ok(php.includes("header('X-Viralfeedy: ready')"));
  assert.ok(page.includes('<title>Viralfeedy</title>'));
  assert.ok(page.includes('fastsocial.co/most-followed-instagram-accounts'));
  assert.ok(!/<(?:img|script|link) [^>]*(?:href|src)="https?:/.test(page));
  const init=page.match(/<script>(.*?)<\/script>/s)[1];
  assert.ok(php.includes('sha256-'+createHash('sha256').update(init).digest('base64')));
  // Only bounded JSON request bodies are read; static assets use the fixed map.
  for(const call of php.split('file_get_contents(').slice(1))
    assert.ok(call.startsWith("'php://input',false,null,"));
  assert.ok(Buffer.byteLength(page)<8000);
  assert.equal(files.size,7);
  for(const [name,file] of files) {
    assert.ok(name.startsWith(createHash('sha256').update(file.body).digest('hex').slice(0,16)));
  }
});
test('production bundle parses and resolves every static reference',()=>{
  const script=bySuffix('-app.js');
  const css=bySuffix('-site.css');
  new Script('"use strict";\n'+script);
  const used=new Set([...([page,script,css].join(' ').matchAll(/\?asset=([\w.-]+)/g))].map(m=>m[1]));
  for(const key of used) assert.ok(files.has(key),key);
  assert.equal(used.size,files.size);
  assert.match(css,/url\('\?asset=[\w.-]+\.woff2'\)/);
  assert.ok(!/demo\.js|Marco Rossi|Account demo|oltrelescale|vf\.workspace\.1|\.webp/.test(script+page+css));
  assert.ok(![...files.keys()].some(name=>name.endsWith('.webp')));
  assert.ok(!script.includes('https://viralfeedy.com/#catalogo='));
  assert.ok(!/\bfetch\(['"]http/.test(script));
  // The authenticated database directory replaces both static profile files.
  assert.match(script,/fetch\('\?directory&taxonomy'/);
  assert.ok(![...files.keys()].some(k=>/accounts\.json|supplement\.bin/.test(k)));
});
