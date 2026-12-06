'use strict';
const qr=document.getElementById('terminal-qr'),counter=document.getElementById('terminal-countdown');
if(qr){const base=new URL(qr.src);let remaining=30;qr.addEventListener('error',()=>{counter.textContent='QR no disponible. Comprueba la sesión y la conexión.';});setInterval(()=>{remaining--;if(remaining<=0){base.searchParams.set('refresh',String(Date.now()));qr.src=base.toString();remaining=30;}counter.textContent='Nuevo código en '+remaining+' s';},1000);}
