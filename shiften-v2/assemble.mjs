// Rebuild the mock locally with Node. No dependencies. Never writes into King.
import {readFileSync,writeFileSync,readdirSync} from 'node:fs';
const file = p => new URL(p,import.meta.url);
const read = n => readFileSync(file('parts/'+n+'.html'),'utf8');
const blocks = readdirSync(file('parts/')).filter(n=>/^\d\d-.+\.html$/.test(n)).sort();
if(blocks.length!==12) throw Error('Expected all 12 Shiften V2 sections');
writeFileSync(file('preview.html'),`<!doctype html>
<html dir="rtl" lang="fa"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>پیش‌نمایش آزمایشی شیفتن | V2</title>
<link rel="stylesheet" href="assets/editorial.css">
<link rel="stylesheet" href="assets/layout-fixes.css">
</head><body>
${read('header')}
<main id="top">
${blocks.map(n=>read(n.slice(0,-5))).join('\n')}
</main>
${read('footer')}
${read('mobile-and-dialogs')}
<script src="assets/demo-data.js"></script>
<script src="assets/demo-ui.js"></script></body></html>`);
