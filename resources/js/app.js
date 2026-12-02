document.addEventListener('DOMContentLoaded', () => {
 window.addEventListener('pageshow',event=>{if(event.persisted)window.location.reload()});
 document.querySelectorAll('[data-print]').forEach(button=>button.addEventListener('click',()=>window.print()));
 document.querySelector('[data-sidebar-toggle]')?.addEventListener('click',()=>document.getElementById('portalShell')?.classList.toggle('sidebar-open'));
 document.querySelectorAll('[data-navigate-select]').forEach(select=>select.addEventListener('change',()=>{if(select.value)window.location.href=select.value}));
 document.querySelectorAll('form[data-confirm-submit]').forEach(form=>form.addEventListener('submit',event=>{if(!window.confirm(form.dataset.confirmSubmit||''))event.preventDefault()}));
 const rejectModal=document.getElementById('rejectModal');
 document.querySelectorAll('[data-reject-reason]').forEach(button=>button.addEventListener('click',()=>{
  const reason=document.getElementById('rejectText');
  if(reason)reason.textContent=button.dataset.rejectReason||'';
  rejectModal?.classList.add('open');
 }));
 document.querySelectorAll('[data-reject-close]').forEach(button=>button.addEventListener('click',()=>rejectModal?.classList.remove('open')));
 const decisionState=document.querySelector('.d-decision-select');
 const rejectionReason=document.getElementById('motivo-wrap');
 const rejectionTextarea=document.getElementById('motivo-rechazo');
 const updateRejectionReason=()=>{
  if(!decisionState||!rejectionReason||!rejectionTextarea)return;
  const rejected=decisionState.value==='rechazada';
  rejectionReason.hidden=!rejected;
  rejectionTextarea.required=rejected;
 };
 decisionState?.addEventListener('change',updateRejectionReason);
 updateRejectionReason();
 const requestType=document.getElementById('requestType');
 requestType?.addEventListener('change',updateRequestFields);
 function updateRequestFields(){
  document.querySelectorAll('.request-fields').forEach(section=>{
   const active=section.dataset.type===requestType?.value;
   section.hidden=!active;
   section.querySelectorAll('input,select,textarea').forEach(field=>{
    field.disabled=!active;
    field.required=active&&!['edificio','referencia','microchip','edad','plan_evento'].includes(field.name);
   });
  });
 }
 if(requestType)updateRequestFields();
 const menuToggle=document.querySelector('[data-menu-toggle]'); const menu=document.querySelector('[data-menu]');
 if(menuToggle&&menu) menuToggle.addEventListener('click',()=>{menu.classList.toggle('is-open');menuToggle.setAttribute('aria-expanded',menu.classList.contains('is-open')?'true':'false')});
 document.querySelectorAll('[data-password-toggle]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.passwordToggle);if(!input)return;input.type=input.type==='password'?'text':'password';button.setAttribute('aria-label',input.type==='password'?'Mostrar contraseña':'Ocultar contraseña')}));
 const modal=document.querySelector('[data-policy-modal]'); document.querySelectorAll('[data-policy-open]').forEach(link=>link.addEventListener('click',e=>{e.preventDefault();if(modal)modal.hidden=false}));document.querySelectorAll('[data-policy-close]').forEach(button=>button.addEventListener('click',()=>{if(modal)modal.hidden=true}));if(modal)modal.addEventListener('click',e=>{if(e.target===modal)modal.hidden=true});
 const cedula=document.querySelector('[name="numero_cedula"]');if(cedula)cedula.addEventListener('input',()=>{cedula.value=cedula.value.replace(/\D/g,'').slice(0,8)});
 const form=document.querySelector('.register-page form.auth-form');if(form)form.addEventListener('submit',e=>{const p=document.getElementById('password'),c=document.getElementById('password_confirmation');if(p&&c&&p.value!==c.value){e.preventDefault();c.setCustomValidity('Las contraseñas no coinciden');c.reportValidity()}else if(c)c.setCustomValidity('')});
 const uploadForms=[...document.querySelectorAll('form[enctype="multipart/form-data"]')];
 const maxImageDimension=1600;
 const preferredImageBytes=1536*1024;
 const formatMegabytes=bytes=>(bytes/1048576).toLocaleString('es-VE',{maximumFractionDigits:1});
 const compressImage=async(file,maxBytes)=>{
  const image=await createImageBitmap(file);
  let width=image.width;
  let height=image.height;
  try{
   const initialScale=Math.min(1,maxImageDimension/Math.max(width,height));
   width=Math.max(1,Math.round(width*initialScale));
   height=Math.max(1,Math.round(height*initialScale));
   if(file.size===0)return file;
   let quality=.82;

   for(let attempt=0;attempt<18;attempt++){
    const canvas=document.createElement('canvas');
    canvas.width=width;
    canvas.height=height;
    const context=canvas.getContext('2d');
    if(!context)throw new Error('No se pudo preparar la imagen.');
    context.fillStyle='#fff';
    context.fillRect(0,0,width,height);
    context.drawImage(image,0,0,width,height);
    const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',quality));
    if(!blob)throw new Error('No se pudo comprimir la imagen.');
    if(blob.size<=maxBytes){
     if(initialScale===1&&blob.size>=file.size)return file;
     const name=file.name.replace(/\.[^.]+$/,'')+'.jpg';
     return new File([blob],name,{type:'image/jpeg',lastModified:file.lastModified});
    }
    width=Math.max(1,Math.round(width*.8));
    height=Math.max(1,Math.round(height*.8));
    quality=Math.max(.45,quality-.025);
   }
  }finally{
   image.close();
  }

  throw new Error(`No se pudo reducir la imagen por debajo de ${formatMegabytes(maxBytes)} MB.`);
 };

 uploadForms.forEach(form=>{
  const configuredMaxFileBytes=Number(form.dataset.maxFileBytes);
  const hasConfiguredMaxFileBytes=Number.isFinite(configuredMaxFileBytes)&&configuredMaxFileBytes>0;
  const maxFileBytes=hasConfiguredMaxFileBytes?configuredMaxFileBytes:Number.POSITIVE_INFINITY;
  const maxImageBytes=Math.min(preferredImageBytes,maxFileBytes);
  const configuredMaxTotalBytes=Number(form.dataset.maxTotalBytes);
  const maxTotalBytes=Number.isFinite(configuredMaxTotalBytes)&&configuredMaxTotalBytes>0
   ?configuredMaxTotalBytes
   :Number.POSITIVE_INFINITY;
  let uploadError=form.dataset.uploadError?document.getElementById(form.dataset.uploadError):null;
  if(!uploadError){
   uploadError=document.createElement('small');
   uploadError.className='rejection-reason upload-error-message';
   uploadError.setAttribute('role','alert');
   uploadError.hidden=true;
   form.prepend(uploadError);
  }
  let filesPrepared=false;
  let isCompressing=false;

  form.addEventListener('submit',async event=>{
   if(filesPrepared)return;
   const entries=[...form.querySelectorAll('input[type="file"]:not(:disabled)')]
    .flatMap(input=>[...input.files].map(file=>({input,file})));
   const totalBytes=entries.reduce((total,{file})=>total+file.size,0);
   const images=entries.filter(({file})=>file.type.startsWith('image/')||/\.(jpe?g|png|webp)$/i.test(file.name));
   if(!images.length&&!entries.some(({file})=>file.size>maxFileBytes)&&totalBytes<=maxTotalBytes)return;

   event.preventDefault();
   if(isCompressing)return;
   isCompressing=true;
   uploadError.hidden=false;
   uploadError.textContent='Optimizando imágenes para facilitar la carga…';

   try{
    const oversizedFile=entries.find(({file})=>!file.type.startsWith('image/')&&!/\.(jpe?g|png|webp)$/i.test(file.name)&&file.size>maxFileBytes);
    if(oversizedFile&&hasConfiguredMaxFileBytes)throw new Error(`El archivo "${oversizedFile.file.name}" supera el límite de ${formatMegabytes(maxFileBytes)} MB. Los documentos no se comprimen automáticamente; adjunta uno más pequeño.`);

    const nonImageBytes=entries.filter(entry=>!images.some(image=>image.file===entry.file)).reduce((total,{file})=>total+file.size,0);
    const imageBytes=images.reduce((total,{file})=>total+file.size,0);
    const imageBudget=Math.min(maxTotalBytes-nonImageBytes,maxImageBytes*images.length);
    if(totalBytes>maxTotalBytes&&(!images.length||imageBudget<=0))throw new Error(`Los archivos adjuntos superan el límite total de ${formatMegabytes(maxTotalBytes)} MB. Reduce el tamaño de los documentos y vuelve a intentarlo.`);

    const ratio=imageBytes>imageBudget?imageBudget/imageBytes:1;
    const replacements=new Map();
    for(const {input,file} of images){
     const needsAggregateReduction=totalBytes>maxTotalBytes&&imageBytes>imageBudget;
     const targetBytes=needsAggregateReduction
      ?Math.min(maxImageBytes,Math.max(32*1024,Math.floor(file.size*ratio*.96)))
      :maxImageBytes;
     if(!file.type.startsWith('image/')&& !/\.(jpe?g|png|webp)$/i.test(file.name))continue;
     const optimized=await compressImage(file,targetBytes);
     if(optimized===file)continue;
     if(!replacements.has(input))replacements.set(input,[...input.files]);
     const files=replacements.get(input);
     const index=files.findIndex(item=>item===file);
     files[index]=optimized;
    }

    for(const [input,files] of replacements){
     const transfer=new DataTransfer();
     files.forEach(file=>transfer.items.add(file));
     input.files=transfer.files;
    }

    const finalBytes=[...form.querySelectorAll('input[type="file"]:not(:disabled)')]
     .flatMap(input=>[...input.files])
     .reduce((total,file)=>total+file.size,0);
    if(finalBytes>maxTotalBytes)throw new Error(`El tamaño total de los archivos sigue superando ${formatMegabytes(maxTotalBytes)} MB. Reduce el tamaño de los documentos y vuelve a intentarlo.`);
    filesPrepared=true;
    uploadError.hidden=true;
    form.requestSubmit(event.submitter);
   }catch(error){
    const message=error instanceof Error?error.message:'';
    uploadError.textContent=message.startsWith('El archivo "')||message.startsWith('No se pudo')||message.startsWith('Los archivos')||message.startsWith('El tamaño total')
     ?message
     :'No se pudieron optimizar las imágenes. Comprueba que sean válidas e inténtalo de nuevo.';
    uploadError.hidden=false;
   }finally{
    isCompressing=false;
   }
  });
 });
});
