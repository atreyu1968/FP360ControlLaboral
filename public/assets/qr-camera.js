'use strict';
(()=>{
 const dialog=document.getElementById('qr-dialog'),open=document.getElementById('qr-open'),video=document.getElementById('qr-video'),status=document.getElementById('qr-status'),form=document.getElementById('qr-capture-form'),file=document.getElementById('qr-file'),start=document.getElementById('qr-start');
 if(!dialog||!open||!video||!status||!form||!file||!start)return;
 const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
 let stream=null,frame=0,last=0,epoch=0,done=false;
 function stop(){epoch++;if(frame)cancelAnimationFrame(frame);frame=0;stream?.getTracks().forEach(t=>t.stop());stream=null;video.srcObject=null;video.hidden=true;start.hidden=false;}
 function close(){stop();if(dialog.open)dialog.close();open.focus();}
 function decode(source,w,h){
  if(!w||!h||!ctx||typeof window.jsQR!=='function')return null;
  const scale=Math.min(1,1000/Math.max(w,h));canvas.width=Math.max(1,Math.round(w*scale));canvas.height=Math.max(1,Math.round(h*scale));
  ctx.drawImage(source,0,0,canvas.width,canvas.height);const pixels=ctx.getImageData(0,0,canvas.width,canvas.height);
  return window.jsQR(pixels.data,pixels.width,pixels.height,{inversionAttempts:'attemptBoth'})?.data||null;
 }
 function accept(raw){
  if(done||!dialog.open)return false;
  let token;try{const u=new URL(raw);if(u.origin!==dialog.dataset.origin||u.pathname!=='/'||u.hash||u.username||u.password||[...u.searchParams.keys()].length!==1)throw Error();token=u.searchParams.get('terminal');if(!token||!/^[1-9][0-9]{0,17}\.[1-9][0-9]{0,17}\.[0-9]{10}\.[a-f0-9]{64}$/.test(token))throw Error();}catch{status.textContent='Ese QR no es un código de fichaje de esta instalación.';return false;}
  done=true;stop();status.textContent='Código leído. Validando terminal…';form.elements.terminal.value=token;form.requestSubmit();return true;
 }
 function scan(now){
  if(!dialog.open||!stream||done)return;
  if(now-last>250&&video.readyState>=2){last=now;try{const value=decode(video,video.videoWidth,video.videoHeight);if(value&&accept(value))return;}catch{status.textContent='No se pudo leer la imagen. Acerque el QR o use una fotografía.';}}
  frame=requestAnimationFrame(scan);
 }
 async function camera(){
  stop();const current=epoch;status.textContent='Solicitando permiso para la cámara…';
  if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia){status.textContent='La cámara requiere HTTPS y un navegador compatible. Puede usar la opción de fotografía o la cámara del teléfono.';return;}
  start.disabled=true;
  try{
   const acquired=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'},width:{ideal:1280},height:{ideal:720}},audio:false});
   if(current!==epoch||!dialog.open){acquired.getTracks().forEach(t=>t.stop());return;}
   stream=acquired;video.srcObject=stream;video.hidden=false;await video.play();
   status.textContent='Enfoque el QR del centro dentro del visor.';start.hidden=true;last=0;frame=requestAnimationFrame(scan);
  }catch{if(current===epoch){stop();status.textContent='No se ha podido abrir la cámara. Revise permisos o use una fotografía del QR.';}}
  finally{start.disabled=false;}
 }
 open.addEventListener('click',()=>{done=false;file.value='';dialog.showModal();camera();});
 start.addEventListener('click',camera);
 dialog.querySelector('[data-close-qr]').addEventListener('click',close);
 dialog.addEventListener('close',stop);dialog.addEventListener('cancel',stop);
 window.addEventListener('pagehide',stop);
 document.addEventListener('visibilitychange',()=>{if(document.hidden&&dialog.open){stop();status.textContent='Cámara detenida. Pulse Abrir cámara para continuar.';}});
 file.addEventListener('change',async()=>{
  const selected=file.files?.[0];if(!selected||!dialog.open)return;
  stop();const current=epoch;
  if(selected.size>10*1024*1024){status.textContent='Seleccione una imagen de hasta 10 MB.';return;}
  const url=URL.createObjectURL(selected);
  try{const img=new Image();img.src=url;await img.decode();if(current!==epoch||!dialog.open)return;const value=decode(img,img.naturalWidth,img.naturalHeight);if(!value)status.textContent='No se ha encontrado un QR legible. Inténtelo de nuevo.';else accept(value);}
  catch{status.textContent='No se ha podido leer la fotografía.';}
  finally{URL.revokeObjectURL(url);file.value='';}
 });
})();
