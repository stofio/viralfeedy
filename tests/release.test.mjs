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
  assert.ok(!page.includes('http://')&&!page.includes('https://'));
  assert.ok(!php.includes('file_get_contents('));
  assert.ok(Buffer.byteLength(page)<8000);
  assert.equal(files.size,43);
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
  assert.ok(script.includes('mediaURL['));
  assert.ok(!script.includes('fetch('));
});

