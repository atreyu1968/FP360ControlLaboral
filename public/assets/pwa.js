'use strict';
if('serviceWorker' in navigator&&window.isSecureContext)navigator.serviceWorker.register('/sw.js').catch(()=>{});
const install=document.getElementById('install-app');let promptEvent;
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();promptEvent=e;if(install)install.hidden=false;});
if(install)install.addEventListener('click',async()=>{if(promptEvent){await promptEvent.prompt();promptEvent=null;install.hidden=true;}});
