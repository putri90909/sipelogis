const sidebar=document.querySelector('.sidebar');
if(sidebar){
    const sidebarToggle=sidebar.querySelector('.sidebar-toggle');
    const storageKey='psychcare-sidebar-collapsed';
    let collapsed=false;
    try{collapsed=localStorage.getItem(storageKey)==='1';}catch(error){}
    const renderSidebar=()=>{
        document.body.classList.toggle('sidebar-collapsed',collapsed);
        if(sidebarToggle){
            sidebarToggle.setAttribute('aria-expanded',String(!collapsed));
            sidebarToggle.setAttribute('aria-label',collapsed?'Buka sidebar':'Tutup sidebar');
        }
    };
    sidebarToggle?.addEventListener('click',()=>{
        collapsed=!collapsed;
        try{localStorage.setItem(storageKey,collapsed?'1':'0');}catch(error){}
        renderSidebar();
    });
    renderSidebar();
}

const rejectButtons=document.querySelectorAll('[data-reject-confirm]');
if(rejectButtons.length){
    const dialog=document.createElement('dialog');
    dialog.className='reject-confirm-dialog';
    dialog.setAttribute('aria-labelledby','reject-confirm-title');
    dialog.innerHTML=`
        <form method="dialog" class="reject-confirm-content">
            <span class="reject-confirm-icon" aria-hidden="true">!</span>
            <h2 id="reject-confirm-title">Tolak permintaan?</h2>
            <p>Permintaan sesi curhat ini akan ditandai ditolak.</p>
            <div class="reject-confirm-actions">
                <button class="btn btn-light" type="button" value="cancel">Tidak</button>
                <button class="btn reject-confirm-yes" type="button" value="confirm">Yakin</button>
            </div>
        </form>
    `;
    document.body.appendChild(dialog);
    let pendingForm=null;
    rejectButtons.forEach(button=>{
        button.addEventListener('click',event=>{
            event.preventDefault();
            pendingForm=button.closest('form');
            if(typeof dialog.showModal==='function')dialog.showModal();
            else if(window.confirm('Yakin ingin menolak permintaan sesi curhat ini?')&&pendingForm){
                let action=pendingForm.querySelector('input[name="action"][data-confirm-action]');
                if(!action){
                    action=document.createElement('input');
                    action.type='hidden';
                    action.name='action';
                    action.dataset.confirmAction='true';
                    pendingForm.appendChild(action);
                }
                action.value='reject';
                pendingForm.submit();
            }
        });
    });
    dialog.querySelector('[value="cancel"]').addEventListener('click',()=>dialog.close());
    dialog.querySelector('[value="confirm"]').addEventListener('click',()=>{
        if(!pendingForm)return;
        let action=pendingForm.querySelector('input[name="action"][data-confirm-action]');
        if(!action){
            action=document.createElement('input');
            action.type='hidden';
            action.name='action';
            action.dataset.confirmAction='true';
            pendingForm.appendChild(action);
        }
        action.value='reject';
        dialog.close();
        HTMLFormElement.prototype.submit.call(pendingForm);
    });
    dialog.addEventListener('click',event=>{
        if(event.target===dialog)dialog.close();
    });
}

document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{
    if(!window.confirm(form.dataset.confirm)){
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}));

document.querySelectorAll('form:not(.chat-compose):not([data-consultation-form])').forEach(form=>form.addEventListener('submit',()=>{const b=form.querySelector('button[type="submit"]');if(b){b.dataset.oldText=b.textContent;setTimeout(()=>{b.disabled=true;setTimeout(()=>{b.disabled=false},1800)},0);}}));

document.querySelectorAll('form[data-prevent-double-submit]').forEach(form=>form.addEventListener('submit',event=>{
    if(form.dataset.submitting==='true'){
        event.preventDefault();
        return;
    }
    form.dataset.submitting='true';
    setTimeout(()=>form.querySelectorAll('button[type="submit"],button:not([type])').forEach(button=>{button.disabled=true;}),0);
}));

document.querySelectorAll('[data-password-toggle]').forEach(button=>{
    const input=document.getElementById(button.dataset.passwordTarget);
    if(!input)return;
    button.hidden=false;
    button.addEventListener('click',()=>{
        const showPassword=input.type==='password';
        input.type=showPassword?'text':'password';
        button.setAttribute('aria-pressed',String(showPassword));
        button.setAttribute('aria-label',showPassword?'Sembunyikan kata sandi':'Tampilkan kata sandi');
        input.focus();
    });
});

const consultationForm=document.querySelector('[data-consultation-form]');
if(consultationForm){
    const scheduleInput=consultationForm.querySelector('[name="scheduled_at"]');
    const availabilityMessage=document.getElementById('schedule-availability-message');
    const submitButton=consultationForm.querySelector('.curhat-submit-button');
    let availabilityRequest=0;
    let scheduleAvailable=false;
    const updateSubmitState=()=>{
        const selected=consultationForm.querySelector('[name="counselor_id"]:checked');
        const privacyConsent=consultationForm.querySelector('[name="privacy_consent"]');
        submitButton.disabled=!selected||!scheduleInput.value||!privacyConsent?.checked||scheduleAvailable!==true;
    };
    const resetAvailability=()=>{
        scheduleAvailable=false;
        consultationForm.querySelectorAll('[data-counselor-availability]').forEach(status=>{
            status.textContent='Atur jadwal untuk cek ketersediaan';
            status.classList.remove('available','unavailable','checking');
        });
        updateSubmitState();
    };
    const checkAvailability=async()=>{
        const requestNumber=++availabilityRequest;
        const selected=consultationForm.querySelector('[name="counselor_id"]:checked');
        resetAvailability();
        if(!selected||!scheduleInput.value){
            availabilityMessage.textContent='Pilih konselor dan waktu untuk memeriksa ketersediaan jadwal.';
            availabilityMessage.classList.remove('available','unavailable','checking');
            updateSubmitState();
            return null;
        }
        const status=selected.closest('[data-counselor-card]')?.querySelector('[data-counselor-availability]');
        if(status){
            status.textContent='Memeriksa jadwal...';
            status.classList.add('checking');
        }
        availabilityMessage.textContent='Memeriksa ketersediaan jadwal...';
        availabilityMessage.classList.remove('available','unavailable');
        availabilityMessage.classList.add('checking');
        try{
            const url=new URL(consultationForm.dataset.availabilityUrl,window.location.href);
            url.searchParams.set('availability','1');
            url.searchParams.set('counselor_id',selected.value);
            url.searchParams.set('scheduled_at',scheduleInput.value);
            const response=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json'}});
            const data=await response.json();
            if(!response.ok)throw new Error(data.message||'Ketersediaan jadwal tidak dapat diperiksa.');
            if(requestNumber!==availabilityRequest)return null;
            if(status){
                status.textContent=data.available?'Tersedia untuk waktu ini':'Jadwal sudah terisi';
                status.classList.remove('checking');
                status.classList.add(data.available?'available':'unavailable');
            }
            availabilityMessage.textContent=data.message;
            availabilityMessage.classList.remove('checking');
            availabilityMessage.classList.add(data.available?'available':'unavailable');
            scheduleAvailable=data.available===true;
            updateSubmitState();
            return scheduleAvailable;
        }catch(error){
            if(requestNumber!==availabilityRequest)return null;
            if(status){
                status.textContent='Ketersediaan belum dapat diperiksa';
                status.classList.remove('checking');
                status.classList.add('unavailable');
            }
            availabilityMessage.textContent=error.message||'Ketersediaan jadwal tidak dapat diperiksa. Coba kembali.';
            availabilityMessage.classList.remove('checking','available');
            availabilityMessage.classList.add('unavailable');
            updateSubmitState();
            return false;
        }
    };
    consultationForm.querySelectorAll('[name="counselor_id"]').forEach(input=>input.addEventListener('change',checkAvailability));
    scheduleInput.addEventListener('change',checkAvailability);
    consultationForm.querySelector('[name="privacy_consent"]')?.addEventListener('change',updateSubmitState);
    scheduleInput.addEventListener('input',()=>{
        availabilityRequest++;
        resetAvailability();
        availabilityMessage.textContent='Jadwal akan diperiksa setelah tanggal dan waktu dipilih.';
        availabilityMessage.classList.remove('available','unavailable','checking');
    });
    updateSubmitState();
    consultationForm.addEventListener('submit',async event=>{
        event.preventDefault();
        if(!consultationForm.reportValidity())return;
        submitButton.disabled=true;
        submitButton.dataset.label=submitButton.innerHTML;
        submitButton.textContent='Memeriksa jadwal...';
        const isAvailable=await checkAvailability();
        if(isAvailable!==true){
            submitButton.innerHTML=submitButton.dataset.label;
            updateSubmitState();
            return;
        }
        const selected=consultationForm.querySelector('[name="counselor_id"]:checked');
        const counselorName=selected?.closest('[data-counselor-card]')?.dataset.counselorName||'konselor pilihan';
        if(!window.confirm(`Kirim pengajuan konsultasi dengan ${counselorName} pada waktu yang dipilih?`)){
            submitButton.innerHTML=submitButton.dataset.label;
            updateSubmitState();
            return;
        }
        submitButton.textContent='Mengirim pengajuan...';
        HTMLFormElement.prototype.submit.call(consultationForm);
    });
}

const chatShell=document.querySelector('.chat-shell[data-chat-room]');
const chatBody=document.getElementById('chat-body');
if(chatShell&&chatBody){
    let lastId=Number(chatShell.dataset.lastMessageId||0);
    const roomId=chatShell.dataset.chatRoom;
    const currentUser=chatShell.dataset.currentUser;
    const initialStatus=chatShell.dataset.initialStatus;
    const feedback=document.createElement('p');
    feedback.className='chat-feedback';
    feedback.setAttribute('role','status');
    chatBody.after(feedback);
    const showError=message=>{feedback.textContent=message;feedback.classList.add('visible');};
    const appendMessage=message=>{
        const row=document.createElement('div');
        row.className='bubble-row '+(String(message.sender_id)===currentUser?'mine':'theirs');
        row.dataset.messageId=message.id;
        const bubble=document.createElement('div');
        bubble.className='bubble';
        const text=document.createElement('p');
        text.textContent=message.message;
        const time=document.createElement('small');
        time.textContent=String(message.created_at).slice(11,16);
        bubble.append(text,time);
        row.appendChild(bubble);
        chatBody.querySelector('.empty-state')?.remove();
        chatBody.appendChild(row);
        lastId=Math.max(lastId,Number(message.id));
        chatShell.dataset.lastMessageId=String(lastId);
        chatBody.scrollTop=chatBody.scrollHeight;
    };
    const poll=async()=>{
        try{
            const url=new URL(chatShell.dataset.pollUrl,window.location.href);
            url.searchParams.set('room_id',roomId);
            url.searchParams.set('after_id',String(lastId));
            const response=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json'}});
            const data=await response.json();
            if(!response.ok)throw new Error(data.error||'Pesan tidak dapat dimuat.');
            if(data.status!==initialStatus){window.location.reload();return;}
            data.messages.forEach(appendMessage);
            feedback.textContent='';
            feedback.classList.remove('visible');
        }catch(error){showError(error.message||'Koneksi chat terganggu. Pesan akan dicoba kembali.');}
    };
    const composer=chatShell.querySelector('.chat-compose');
    if(composer){
        composer.addEventListener('submit',async event=>{
            event.preventDefault();
            const button=composer.querySelector('button[type="submit"],button:not([type])');
            const input=composer.querySelector('[name="message"]');
            if(!input.value.trim())return;
            if(button)button.disabled=true;
            try{
                const response=await fetch(chatShell.dataset.sendUrl,{method:'POST',body:new FormData(composer),credentials:'same-origin',headers:{Accept:'application/json'}});
                const data=await response.json();
                if(!response.ok)throw new Error(data.error||'Pesan gagal dikirim.');
                appendMessage(data.message);
                input.value='';
                showError('');
                feedback.classList.remove('visible');
            }catch(error){showError(error.message||'Pesan gagal dikirim. Coba lagi.');}
            finally{if(button)button.disabled=false;input.focus();}
        });
    }
    chatBody.scrollTop=chatBody.scrollHeight;
    if(initialStatus==='active')window.setInterval(poll,2500);
    else window.setInterval(poll,5000);
}

const revealTargets=document.querySelectorAll(
    '.landing>.hero,.landing>.care-highlights,.landing>.feature-section,.landing>.care-journey,.landing>.disclaimer,.auth-wrap>*,.app-main>.page-head,.app-main>.welcome-banner,.app-main>.stats-grid,.app-main>.content-grid,.app-main>section,.app-main>.panel,.app-main>.result-card,.footer'
);
if('IntersectionObserver' in window&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
    const revealObserver=new IntersectionObserver((entries,observer)=>{
        entries.forEach(entry=>{
            if(entry.isIntersecting){
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    },{threshold:.12,rootMargin:'0px 0px -24px 0px'});

    revealTargets.forEach((element,index)=>{
        element.classList.add('motion-reveal');
        element.style.setProperty('--reveal-delay',`${index%4*65}ms`);
        revealObserver.observe(element);
    });
}
