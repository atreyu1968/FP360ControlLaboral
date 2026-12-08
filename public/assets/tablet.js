'use strict';
(()=>{
 const img=document.getElementById('tablet-qr'),status=document.getElementById('tablet-countdown'),placeholder=document.getElementById('tablet-offline');
 let url=null,next=0,inflight=false,revoked=false,wake=null;
 function hide(message){img.hidden=true;placeholder.hidden=false;placeholder.textContent=message;status.textContent=message;}
 async function refresh(){
  if(inflight||revoked)return;inflight=true;
  const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),8000);
  try{
   const r=await fetch('/tablet/qr.php',{cache:'no-store',signal:controller.signal});
   if(r.status===403){revoked=true;hide('Terminal desactivado. Solicite una nueva vinculación.');return;}
   if(!r.ok||!r.headers.get('content-type')?.startsWith('image/png'))throw Error();
   const fresh=URL.createObjectURL(await r.blob()),preload=new Image();preload.src=fresh;
   try{await preload.decode();}catch(e){URL.revokeObjectURL(fresh);throw e;}
   if(url)URL.revokeObjectURL(url);url=fresh;img.src=url;img.hidden=false;placeholder.hidden=true;next=Date.now()+30000;
  }catch{hide('Sin conexión. No escanee hasta que aparezca un nuevo QR.');next=Date.now()+5000;}
  finally{clearTimeout(timeout);inflight=false;}
 }
 setInterval(()=>{if(revoked)return;if(Date.now()>=next){if(!inflight){hide('Actualizando código…');refresh();}}else if(!img.hidden)status.textContent='Nuevo QR en '+Math.ceil((next-Date.now())/1000)+' s';},1000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden){hide('Actualizando código…');next=0;refresh();}});
 const wakeBtn=document.getElementById('wake');
 wakeBtn.addEventListener('click',async()=>{try{if(wake&&!wake.released){await wake.release();wake=null;wakeBtn.textContent='Mantener pantalla encendida';}else{wake=await navigator.wakeLock.request('screen');wakeBtn.textContent='Pantalla activa · desactivar';wake.addEventListener('release',()=>wakeBtn.textContent='Mantener pantalla encendida');}}catch{wakeBtn.textContent='Ajuste el tiempo de pantalla en la tableta';}});
 document.getElementById('fullscreen').addEventListener('click',async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await document.documentElement.requestFullscreen();}catch{status.textContent='Instale la PWA para usar pantalla independiente.';}});
 window.addEventListener('pagehide',()=>{if(url)URL.revokeObjectURL(url);});refresh();
})();
