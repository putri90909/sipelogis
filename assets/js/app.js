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
    if(form.dataset.confirmed==='true'){
        delete form.dataset.confirmed;
        return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    const message=form.dataset.confirm||'Apakah Anda yakin ingin melanjutkan tindakan ini?';
    if(typeof bootstrap!=='undefined'&&bootstrap.Modal){
        let modalEl=document.getElementById('psychcareConfirmModal');
        if(!modalEl){
            modalEl=document.createElement('div');
            modalEl.className='modal fade';
            modalEl.id='psychcareConfirmModal';
            modalEl.tabIndex=-1;
            modalEl.setAttribute('aria-hidden','true');
            modalEl.innerHTML=`
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content border-0 shadow-lg" style="border-radius:18px">
                        <div class="modal-header border-0 pb-1">
                            <h5 class="modal-title fw-bold fs-6">Konfirmasi Tindakan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body pt-1 pb-3 small text-muted" id="psychcareConfirmMessage"></div>
                        <div class="modal-footer border-0 pt-0 gap-2">
                            <button type="button" class="btn btn-light btn-small" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-small" id="psychcareConfirmYes">Lanjutkan</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modalEl);
        }
        document.getElementById('psychcareConfirmMessage').textContent=message;
        const yesBtn=document.getElementById('psychcareConfirmYes');
        const modal=bootstrap.Modal.getOrCreateInstance(modalEl);
        yesBtn.onclick=()=>{
            form.dataset.confirmed='true';
            modal.hide();
            HTMLFormElement.prototype.submit.call(form);
        };
        modal.show();
    }else if(window.confirm(message)){
        HTMLFormElement.prototype.submit.call(form);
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
    '.landing>.metrics-strip,.landing>.care-highlights,.landing>.feature-section,.landing>.instrument-showcase,.landing>.care-journey,.landing>.landing-faq,.landing>.cta-banner,.landing>.disclaimer,.auth-wrap>*,.app-main>.page-head,.app-main>.welcome-banner,.app-main>.stats-grid,.app-main>.content-grid,.app-main>section,.app-main>.panel,.app-main>.result-card,.footer'
);
if('IntersectionObserver' in window&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
    const revealObserver=new IntersectionObserver((entries,observer)=>{
        entries.forEach(entry=>{
            if(entry.isIntersecting){
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    },{threshold:.08,rootMargin:'0px 0px -20px 0px'});

    revealTargets.forEach((element,index)=>{
        element.classList.add('motion-reveal');
        element.style.setProperty('--reveal-delay',`${index%4*65}ms`);
        revealObserver.observe(element);
    });
}

// Scroll progress bar, dynamic frosted topbar & Back-to-Top button
const progressBar=document.querySelector('.scroll-progress-bar');
const topbar=document.querySelector('.topbar');
let backToTop=null;
if(document.body.scrollHeight>window.innerHeight+300||document.body.classList.contains('landing-page')){
    backToTop=document.createElement('button');
    backToTop.type='button';
    backToTop.className='back-to-top';
    backToTop.setAttribute('aria-label','Kembali ke atas');
    backToTop.innerHTML='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>';
    backToTop.addEventListener('click',()=>window.scrollTo({top:0,behavior:'smooth'}));
    document.body.appendChild(backToTop);
}
const onScrollEffects=()=>{
    const y=window.scrollY||document.documentElement.scrollTop;
    if(progressBar){
        const max=Math.max(1,document.documentElement.scrollHeight-window.innerHeight);
        progressBar.style.width=`${Math.min(100,Math.max(0,(y/max)*100))}%`;
    }
    topbar?.classList.toggle('is-scrolled',y>18);
    backToTop?.classList.toggle('is-visible',y>360);
};
window.addEventListener('scroll',onScrollEffects,{passive:true});
onScrollEffects();

// Cursor-tracking spotlight glow on cards
const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if(!reducedMotion&&window.matchMedia('(pointer: fine)').matches){
    document.querySelectorAll('.feature-card,.metric-tile,.instrument-dimensions>div,.landing-page .care-highlights article').forEach(card=>{
        card.addEventListener('mousemove',event=>{
            const rect=card.getBoundingClientRect();
            card.style.setProperty('--mx',`${event.clientX-rect.left}px`);
            card.style.setProperty('--my',`${event.clientY-rect.top}px`);
        });
    });

    // Subtle 3D tilt on hero partner card
    document.querySelectorAll('[data-tilt-card]').forEach(card=>{
        card.addEventListener('mousemove',event=>{
            const rect=card.getBoundingClientRect();
            const px=(event.clientX-rect.left)/rect.width-0.5;
            const py=(event.clientY-rect.top)/rect.height-0.5;
            card.style.transform=`perspective(900px) rotateY(${px*10}deg) rotateX(${-py*10}deg) translateY(-4px)`;
        });
        card.addEventListener('mouseleave',()=>{
            card.style.transform='';
        });
    });
}

// Smooth animated numeric counters on dashboard stat cards
if(!reducedMotion){
    document.querySelectorAll('.stat-card h2,.dashboard-stat-card .stat-value').forEach(el=>{
        const raw=el.textContent.trim();
        if(!/^\d+$/.test(raw))return;
        const target=Number(raw);
        if(target<=0)return;
        const duration=750;
        const start=performance.now();
        const step=now=>{
            const p=Math.min(1,(now-start)/duration);
            const eased=1-Math.pow(1-p,3);
            el.textContent=String(Math.round(target*eased));
            if(p<1)requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
}

document.querySelectorAll('.table-wrap table').forEach(table=>{
    table.classList.add('table','table-hover','align-middle','mb-0');
});

const screeningForm=document.querySelector('.screening-form');
if(screeningForm){
    const questions=[...screeningForm.querySelectorAll('.question')];
    const progressFill=screeningForm.querySelector('.progress-line span');
    const updateScreeningProgress=()=>{
        if(!progressFill||!questions.length)return;
        const answered=questions.filter(q=>q.querySelector('input[type="radio"]:checked')).length;
        progressFill.style.width=`${Math.round((answered/questions.length)*100)}%`;
    };
    screeningForm.addEventListener('change',updateScreeningProgress);
    updateScreeningProgress();
}

const eduSearch=document.getElementById('education-search');
if(eduSearch){
    const cards=[...document.querySelectorAll('.education-article-card')];
    const countEl=document.getElementById('education-search-count');
    eduSearch.addEventListener('input',()=>{
        const q=eduSearch.value.trim().toLowerCase();
        let visible=0;
        cards.forEach(card=>{
            const match=!q||card.textContent.toLowerCase().includes(q);
            card.style.display=match?'':'none';
            if(match)visible++;
        });
        if(countEl)countEl.textContent=`${visible} artikel ditampilkan`;
    });
}

document.querySelectorAll('.table-wrap').forEach(wrap=>{
    const table=wrap.querySelector('table');
    const tbody=table?.querySelector('tbody');
    if(!table||!tbody)return;
    const rows=[...tbody.querySelectorAll('tr')];
    if(rows.length<2)return;
    const bar=document.createElement('div');
    bar.className='table-search-bar';
    bar.innerHTML=`<input class="form-control form-control-sm" type="search" placeholder="Cari data pada tabel..." aria-label="Cari data pada tabel"><span class="table-search-count">${rows.length} baris</span>`;
    wrap.parentNode.insertBefore(bar,wrap);
    const input=bar.querySelector('input');
    const count=bar.querySelector('.table-search-count');
    input.addEventListener('input',()=>{
        const q=input.value.trim().toLowerCase();
        let shown=0;
        rows.forEach(row=>{
            const match=!q||row.textContent.toLowerCase().includes(q);
            row.style.display=match?'':'none';
            if(match)shown++;
        });
        count.textContent=`${shown} baris`;
    });
});

if(typeof bootstrap!=='undefined'&&bootstrap.Toast){
    const feedbackBanner=document.querySelector('.app-main .alert.success, .auth-card .notice');
    if(feedbackBanner&&feedbackBanner.textContent.trim()){
        const container=document.createElement('div');
        container.className='toast-container position-fixed top-0 end-0 p-3';
        container.style.zIndex='1080';
        const toastEl=document.createElement('div');
        toastEl.className='toast align-items-center border-0 shadow-lg psychcare-toast';
        toastEl.setAttribute('role','status');
        toastEl.innerHTML=`<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>`;
        toastEl.querySelector('.toast-body').textContent=feedbackBanner.textContent.trim();
        container.appendChild(toastEl);
        document.body.appendChild(container);
        bootstrap.Toast.getOrCreateInstance(toastEl,{delay:4200}).show();
    }
}
