'use strict';
const CACHE='fp360-static-v0910';
const STATIC=['/offline.html','/assets/icon-192.svg','/assets/icon-512.svg','/assets/style.css','/assets/clock.css','/assets/corrections.css','/assets/shell.css','/assets/schedules.css','/assets/leave.css','/assets/time-bank.css','/assets/reports.css','/assets/portal.css','/assets/projects.css','/assets/interface.css','/assets/interface.js','/assets/profile.css','/assets/analytics.css','/assets/analytics.js','/assets/planning.css','/assets/planning.js','/assets/staff.css','/assets/staff.js','/assets/photos.css','/assets/mobile.css','/assets/vendor/jsQR.js','/assets/qr-camera.js','/assets/location.js','/assets/pwa.js','/assets/worker-icon.svg','/assets/tablet-icon.svg','/assets/tablet.css','/assets/tablet.js','/assets/install-apps.css','/assets/install-apps.js'];
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(STATIC)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('fp360-static-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{
 const r=e.request,u=new URL(r.url);
 if(r.method!=='GET'||u.origin!==self.location.origin)return;
 if(r.mode==='navigate'){e.respondWith(fetch(r,{cache:'no-store'}).catch(()=>caches.match('/offline.html')));return;}
 if(STATIC.includes(u.pathname)&&!u.search)e.respondWith(fetch(r).catch(()=>caches.match(r)));
});
