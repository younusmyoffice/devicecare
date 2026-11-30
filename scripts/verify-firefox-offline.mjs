import { firefox } from 'playwright';
import { spawn } from 'node:child_process';
const server=spawn(process.env.QA_PHP ?? new URL('../bin/php', import.meta.url).pathname,['-S','127.0.0.1:8896','-t','.','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],{cwd:new URL('../public', import.meta.url).pathname,env:{...process.env,DB_DATABASE:process.env.QA_DATABASE ?? 'devicecare_e2e'},stdio:'ignore'});
let browser;
try {
for(let i=0;i<40;i++){try{await fetch('http://127.0.0.1:8896/up');break;}catch{await new Promise(r=>setTimeout(r,250));}}
browser=await firefox.launch();const page=await browser.newPage();await page.goto('http://127.0.0.1:8896/');
await page.evaluate(async()=>{await navigator.serviceWorker.register('/sw.js');await navigator.serviceWorker.ready;});await page.reload();await page.waitForFunction(()=>!!navigator.serviceWorker.controller);
server.kill('SIGTERM');await new Promise(r=>server.once('exit',r));
await page.goto('http://127.0.0.1:8896/network-unavailable');const heading=await page.locator('h1').innerText(); if (heading !== "You're offline") throw new Error('Offline fallback failed: '+heading); console.log('PASS: Firefox actual server-loss offline fallback');
} finally {server.kill('SIGTERM');await browser?.close();}
