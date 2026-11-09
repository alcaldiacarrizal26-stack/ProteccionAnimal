document.addEventListener('DOMContentLoaded', () => {
 const menuToggle=document.querySelector('[data-menu-toggle]'); const menu=document.querySelector('[data-menu]');
 if(menuToggle&&menu) menuToggle.addEventListener('click',()=>{menu.classList.toggle('is-open');menuToggle.setAttribute('aria-expanded',menu.classList.contains('is-open')?'true':'false')});
 document.querySelectorAll('[data-password-toggle]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.passwordToggle);if(!input)return;input.type=input.type==='password'?'text':'password';button.setAttribute('aria-label',input.type==='password'?'Mostrar contraseña':'Ocultar contraseña')}));
 const modal=document.querySelector('[data-policy-modal]'); document.querySelectorAll('[data-policy-open]').forEach(link=>link.addEventListener('click',e=>{e.preventDefault();if(modal)modal.hidden=false}));document.querySelectorAll('[data-policy-close]').forEach(button=>button.addEventListener('click',()=>{if(modal)modal.hidden=true}));if(modal)modal.addEventListener('click',e=>{if(e.target===modal)modal.hidden=true});
 const cedula=document.querySelector('[name="numero_cedula"]');if(cedula)cedula.addEventListener('input',()=>{cedula.value=cedula.value.replace(/\D/g,'').slice(0,8)});
 const form=document.querySelector('.register-page form.auth-form');if(form)form.addEventListener('submit',e=>{const p=document.getElementById('password'),c=document.getElementById('password_confirmation');if(p&&c&&p.value!==c.value){e.preventDefault();c.setCustomValidity('Las contraseñas no coinciden');c.reportValidity()}else if(c)c.setCustomValidity('')});
 const uploadForms=['requestForm','animalRegistrationForm']
  .map(id=>document.getElementById(id))
  .filter(Boolean);
 const formatMegabytes=bytes=>(bytes/1048576).toLocaleString('es-VE',{maximumFractionDigits:1});
 const compressImage=async(file,maxBytes)=>{
  const image=await createImageBitmap(file);
  let width=image.width;
  let height=image.height;
  const initialScale=Math.min(1,2400/Math.max(width,height));
  width=Math.max(1,Math.round(width*initialScale));
  height=Math.max(1,Math.round(height*initialScale));
  let quality=.85;

  try{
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
  const maxFileBytes=Number(form.dataset.maxFileBytes);
  const maxTotalBytes=Number(form.dataset.maxTotalBytes);
  const uploadError=document.getElementById(form.dataset.uploadError);
  let filesPrepared=false;
  let isCompressing=false;
  if(uploadError)uploadError.style.display='none';
  if(!Number.isFinite(maxFileBytes)||maxFileBytes<=0||!Number.isFinite(maxTotalBytes)||maxTotalBytes<=0)return;

  form.addEventListener('submit',async event=>{
   if(filesPrepared)return;
   const entries=[...form.querySelectorAll('input[type="file"]:not(:disabled)')]
    .flatMap(input=>[...input.files].map(file=>({input,file})));
   const totalBytes=entries.reduce((total,{file})=>total+file.size,0);
   const images=entries.filter(({file})=>file.type.startsWith('image/')||/\.(jpe?g|png|webp)$/i.test(file.name));
   if(!entries.some(({file})=>file.size>maxFileBytes)&&totalBytes<=maxTotalBytes)return;

   event.preventDefault();
   if(isCompressing)return;
   isCompressing=true;
   if(uploadError){
    uploadError.hidden=true;
    uploadError.style.display='none';
    uploadError.textContent='';
   }

   try{
    const oversizedPdf=entries.find(({file})=>(file.type==='application/pdf'||file.name.toLowerCase().endsWith('.pdf'))&&file.size>maxFileBytes);
    if(oversizedPdf)throw new Error(`El archivo "${oversizedPdf.file.name}" supera el límite de ${formatMegabytes(maxFileBytes)} MB. Los PDF no se comprimen automáticamente; adjunta uno más pequeño.`);

    const nonImageBytes=entries.filter(entry=>!images.some(image=>image.file===entry.file)).reduce((total,{file})=>total+file.size,0);
    const imageBytes=images.reduce((total,{file})=>total+file.size,0);
    const imageBudget=Math.min(maxTotalBytes-nonImageBytes,maxFileBytes*images.length);
    if((totalBytes>maxTotalBytes||entries.some(({file})=>file.size>maxFileBytes))&&(!images.length||imageBudget<=0))throw new Error(`Los archivos adjuntos superan el límite total de ${formatMegabytes(maxTotalBytes)} MB. Reduce el tamaño de los PDF y vuelve a intentarlo.`);
    if(totalBytes>maxTotalBytes&&imageBytes<=imageBudget)throw new Error(`Los archivos adjuntos superan el límite total de ${formatMegabytes(maxTotalBytes)} MB. Reduce el tamaño de los PDF y vuelve a intentarlo.`);

    const ratio=imageBytes>imageBudget?imageBudget/imageBytes:1;
    const replacements=new Map();
    for(const {input,file} of images){
     const targetBytes=Math.min(maxFileBytes,Math.floor(file.size*ratio*.96));
     if(file.size<=maxFileBytes&&file.size<=targetBytes)continue;
     if(!replacements.has(input))replacements.set(input,[...input.files]);
     const files=replacements.get(input);
     const index=files.findIndex(item=>item===file);
     files[index]=await compressImage(file,targetBytes);
    }

    for(const [input,files] of replacements){
     const transfer=new DataTransfer();
     files.forEach(file=>transfer.items.add(file));
     input.files=transfer.files;
    }

    const finalBytes=[...form.querySelectorAll('input[type="file"]:not(:disabled)')]
     .flatMap(input=>[...input.files])
     .reduce((total,file)=>total+file.size,0);
    if(finalBytes>maxTotalBytes)throw new Error(`El tamaño total de los archivos sigue superando ${formatMegabytes(maxTotalBytes)} MB. Reduce el tamaño de los PDF y vuelve a intentarlo.`);
    filesPrepared=true;
    form.requestSubmit(event.submitter);
   }catch(error){
    if(uploadError){
     const message=error instanceof Error?error.message:'';
     uploadError.textContent=message.startsWith('El archivo "')||message.startsWith('No se pudo')||message.startsWith('Los archivos')||message.startsWith('El tamaño total')
      ?message
      :'No se pudieron comprimir los documentos. Comprueba que las imágenes sean válidas e inténtalo de nuevo.';
     uploadError.hidden=false;
     uploadError.style.display='block';
    }
   }finally{
    isCompressing=false;
   }
  });
 });
});
