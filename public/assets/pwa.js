'use strict';
if('serviceWorker' in navigator&&window.isSecureContext)navigator.serviceWorker.register('/sw.js').catch(()=>{});
const installs=[...document.querySelectorAll('#install-app,[data-install]')];let promptEvent;
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();promptEvent=e;installs.forEach(i=>i.hidden=false);});
installs.forEach(install=>install.addEventListener('click',async()=>{if(promptEvent){await promptEvent.prompt();promptEvent=null;installs.forEach(i=>i.hidden=true);}}));
