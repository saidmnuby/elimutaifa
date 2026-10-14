document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-emoji-target]').forEach(tray => {
        ['😊','👍','🙏','🎉','✅','📚','👋','❤️'].forEach(emoji => {
            const choice=document.createElement('button');choice.type='button';choice.textContent=emoji;choice.setAttribute('aria-label','Insert '+emoji);
            choice.addEventListener('click',()=>{const field=document.getElementById(tray.dataset.emojiTarget);if(field.disabled)return;const start=field.selectionStart,end=field.selectionEnd;if(field.value.length+emoji.length-(end-start)>field.maxLength)return;field.setRangeText(emoji,start,end,'end');field.focus();});tray.append(choice);
        });
    });
    document.querySelectorAll('[data-compose-to]').forEach(link => link.addEventListener('click', () => {
        showChannel('compose');document.getElementById('compose-audience').value='single';setAudience();document.getElementById('compose-to').value = link.dataset.composeTo;
        document.getElementById('compose-subject').value = link.dataset.composeSubject;
        document.getElementById('compose-body').focus({preventScroll:true});
    }));
    const box = document.querySelector('[data-team-chat]');
    if (!box) return;
    const peer = box.querySelector('[data-chat-peer]');
    const thread = box.querySelector('[data-chat-thread]');
    const form = box.querySelector('[data-chat-form]');
    const body = form.querySelector('textarea');
    const button = form.querySelector('button[type="submit"]');
    const status = box.querySelector('[data-chat-status]');
    let timer, sending = false, signature = '', generation = 0;let allMessages=[];
    let contacts=[], activeContribution=0, contactBusy=false;
    let channel='team';
    function showChannel(next) {
        channel=next;generation++;
        document.querySelectorAll('[data-message-panel]').forEach(panel=>panel.hidden=panel.dataset.messagePanel!==next);
        document.querySelectorAll('.message-channel-nav a').forEach(link=>{const selected=link.hash===({team:'#team-chat',community:'#community-inbox',compose:'#email-compose'}[next]);link.classList.toggle('selected',selected);if(selected)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
        if(next==='team')refresh();
    }
    document.querySelectorAll('.message-channel-nav a').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();showChannel(link.hash==='#team-chat'?'team':link.hash==='#community-inbox'?'community':'compose');history.replaceState(null,'',link.hash);}));
    function setAudience(){const all=document.getElementById('compose-audience').value==='all-community';document.querySelector('[data-single-recipient]').hidden=all;document.getElementById('compose-to').required=!all;document.getElementById('compose-to').disabled=all;}
    document.getElementById('compose-audience').addEventListener('change',setAudience);
    document.querySelector('[data-community-new]').addEventListener('click',()=>{showChannel('compose');setAudience();document.getElementById('compose-body').focus();});
    document.querySelector('[data-team-all]').addEventListener('click',()=>document.querySelector('[data-team-id="all"]').click());
    document.querySelector('[data-team-new]').addEventListener('click',()=>{document.querySelector('[data-team-id="'+(peer.value||'all')+'"]').click();body.focus();});
    document.querySelector('[data-community-all]').addEventListener('click',()=>{showChannel('compose');document.getElementById('compose-audience').value='all-community';setAudience();});
    const compose=document.querySelector('[data-email-compose]');
    const draftKey='elimutaifa-compose-'+compose.dataset.draftOwner;
    const draftStatus=compose.querySelector('[data-draft-status]');
    let emailSending=false;
    function saveDraft(){try{const draft={};['audience','to','subject','body','nonce','education_guide'].forEach(name=>draft[name]=compose.elements[name].value);sessionStorage.setItem(draftKey,JSON.stringify(draft));draftStatus.textContent='Draft saved in this tab.';}catch{draftStatus.textContent='Draft storage unavailable. Keep this tab open.';}}
    try{const saved=JSON.parse(sessionStorage.getItem(draftKey)||'null');const sent=new URLSearchParams(location.search).get('draft_sent');if(saved&&sent===saved.nonce){['audience','to','subject','education_guide'].forEach(name=>{if(typeof saved[name]==='string')compose.elements[name].value=saved[name];});sessionStorage.removeItem(draftKey);draftStatus.textContent='Message queued. Draft cleared.';}else if(saved){['audience','to','subject','body','nonce','education_guide'].forEach(name=>{if(typeof saved[name]==='string')compose.elements[name].value=saved[name];});draftStatus.textContent='Draft restored.';}setAudience();}catch{}
    function setGuide(){const select=compose.elements.education_guide;const selected=select.selectedOptions[0];const guide=selected?.dataset.guide?JSON.parse(selected.dataset.guide):null;compose.elements.subject.readOnly=!!guide;compose.elements.body.readOnly=!!guide;if(guide){compose.elements.subject.value=guide.subject;compose.elements.body.value=guide.body;}}
    compose.elements.education_guide.addEventListener('change',()=>{setGuide();saveDraft();});
    setGuide();
    compose.addEventListener('input',saveDraft);compose.addEventListener('change',saveDraft);
    document.querySelectorAll('[data-emoji-target="compose-body"] button').forEach(choice=>choice.addEventListener('click',saveDraft));
    compose.addEventListener('submit',event=>{if(emailSending){event.preventDefault();return;}saveDraft();emailSending=true;compose.setAttribute('aria-busy','true');compose.querySelector('button[type="submit"]').disabled=true;compose.querySelector('[data-send-spinner]').hidden=false;compose.querySelector('[data-send-label]').textContent='Sending…';draftStatus.textContent='Sending to the system queue…';});
    window.addEventListener('pageshow',()=>{emailSending=false;compose.removeAttribute('aria-busy');compose.querySelector('button[type="submit"]').disabled=false;compose.querySelector('[data-send-spinner]').hidden=true;compose.querySelector('[data-send-label]').textContent='Send email';});
    function updatePop() { document.dispatchEvent(new CustomEvent('messages:changed')); }
    async function markSeen(kind,id,position,seenNonce="") {
        const data=new FormData();data.set('csrf_token',form.elements.csrf_token.value);data.set('action','seen');data.set('kind',kind);data.set('id',id);data.set('position',position);data.set('seen_nonce',seenNonce);
        try{const response=await fetch(box.dataset.endpoint,{method:'POST',credentials:'same-origin',body:data});if(!response.ok)return;contacts.forEach(c=>{if(c.kind===kind && c.id===Number(id) && c.position<=position)c.unread=0;});updateContacts();}catch{}
    }
    function updateContacts(){
        const missing=contacts.filter(c=>c.kind==='contribution' && c.unread>0 && !document.querySelector('[data-contribution-id="'+c.id+'"]')).length;
        const communityPanel=document.getElementById('community-panel');let notice=communityPanel.querySelector('[data-unread-off-page]');
        if(!notice){notice=document.createElement('p');notice.dataset.unreadOffPage='';notice.className='admin-alert';communityPanel.prepend(notice);}
        notice.hidden=!missing;notice.replaceChildren();if(missing){const link=document.createElement('a');link.href='?status=unread#community-inbox';link.textContent=missing+' unread contributions are outside this filter or page. Open Unread.';notice.append(link);}
        document.querySelectorAll('[data-channel-count]').forEach(badge=>{const count=contacts.filter(c=>c.kind===badge.dataset.channelCount && c.unread>0).length;badge.textContent=count;badge.hidden=!count;badge.title=count+' conversations with unread messages';});
        contacts.forEach(c=>{const row=document.querySelector(c.kind==='team'?'[data-team-id="'+c.id+'"]':'[data-contribution-id="'+c.id+'"]');if(!row)return;const badge=row.querySelector('[data-contact-unread]');badge.hidden=!c.unread;badge.textContent=c.unread;const preview=row.querySelector('[data-contact-preview]');if(preview)preview.textContent=c.preview;});updatePop();
    }
    async function pollContacts(){
        if(document.hidden || contactBusy)return;contactBusy=true;
        try{const response=await fetch(box.dataset.endpoint+'?action=contacts',{credentials:'same-origin',cache:'no-store'});const data=await response.json();if(!response.ok || !Array.isArray(data.contacts))return;contacts=data.contacts;updateContacts();if(channel==='community' && activeContribution)markSeen('contribution',activeContribution,activeContribution);}catch{}finally{contactBusy=false;}
    }
    document.querySelectorAll('[data-team-id]').forEach(row=>row.addEventListener('click',()=>{
        if(sending)return;showChannel('team');box.querySelector('[data-conversation-main]').hidden=false;document.querySelectorAll('[data-team-id]').forEach(r=>{r.classList.toggle('selected',r===row);r.setAttribute('aria-pressed',String(r===row));});peer.value=row.dataset.teamId;box.querySelector('[data-conversation-heading]').textContent=row.querySelector('strong').textContent+(peer.value==='all'?'':' · #'+peer.value);peer.dispatchEvent(new Event('change'));updatePop();
    }));
    document.querySelectorAll('[data-contribution-id]').forEach(row=>row.addEventListener('click',()=>{
        showChannel('community');activeContribution=Number(row.dataset.contributionId);document.querySelectorAll('[data-contribution-id]').forEach(r=>{r.classList.toggle('selected',r===row);r.setAttribute('aria-pressed',String(r===row));});document.querySelectorAll('[data-contribution-thread]').forEach(card=>card.hidden=Number(card.dataset.contributionThread)!==activeContribution);markSeen('contribution',activeContribution,activeContribution);updatePop();
    }));
    [['[data-contact-search]','[data-team-id]'],['[data-contributor-search]','[data-contribution-id]']].forEach(([input,rows])=>{document.querySelector(input)?.addEventListener('input',event=>document.querySelectorAll(rows).forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(event.target.value.toLowerCase())));});
    pollContacts();setInterval(pollContacts,4000);
    const nonce = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2, '0')).join('');
    function render(messages) {
        const next = JSON.stringify(messages);
        if (next === signature) return;
        signature = next;
        const nearBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 60;
        thread.replaceChildren();
        if (!messages.length) {
            const p = document.createElement('p'); p.className = 'chat-placeholder'; p.textContent = 'No messages yet. Say hello to start this conversation.'; thread.append(p);
        }
        for (const message of messages) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble' + (Number(message.sender_id) === Number(box.dataset.userId) ? ' mine' : '');
            const text = document.createElement('p'); text.textContent = message.body;
            const time = document.createElement('small'); time.textContent = (message.sender_name || (Number(message.sender_id)===Number(box.dataset.userId)?'You':box.querySelector('[data-conversation-heading]').textContent.split(' · #')[0])) + ' #' + message.sender_id + ' · ' + message.time;
            bubble.append(text, time); thread.append(bubble);
            if(box.dataset.owner==='1' && message.nonce && peer.value!=='all'){
                const remove=document.createElement('button');remove.type='button';remove.className='chat-delete-button';remove.textContent='Delete';
                remove.addEventListener('click',async()=>{remove.disabled=true;const selected=peer.value,version=generation;const data=new FormData();data.set('csrf_token',form.elements.csrf_token.value);data.set('action','delete');data.set('message_nonce',message.nonce);
                    try{const response=await fetch(box.dataset.endpoint+'?peer='+encodeURIComponent(selected),{method:'POST',credentials:'same-origin',body:data});const result=await response.json();if(!response.ok)throw new Error(result.error||'Delete failed.');if(version===generation)render(result.messages);pollContacts();}catch{status.textContent='Could not delete the message. Try again.';remove.disabled=false;}
                });bubble.append(remove);
            }
        }
        if (nearBottom) thread.scrollTop = thread.scrollHeight;
    }
    async function refresh() {
        clearTimeout(timer);
        const selected = peer.value, version = generation;
        if (!selected || selected==='all' || channel!=='team' || document.hidden || sending) { timer = setTimeout(refresh, 4000); return; }
        try {
            const response = await fetch(box.dataset.endpoint + '?peer=' + encodeURIComponent(selected), {credentials: 'same-origin', cache: 'no-store'});
            const data = await response.json();
            if (version !== generation || channel!=='team') return;
            if (!response.ok) throw new Error(data.error || 'Unable to load chat.');
            render(data.messages); status.textContent = 'Connected · updates every 4 seconds.';
            if(data.messages.length){const latest=data.messages[data.messages.length-1];markSeen('team',selected,Number(latest.order||0),latest.nonce||'');}
        } catch (error) { if (version === generation) status.textContent = error.message === 'Unable to load chat.' ? error.message : 'Chat connection unavailable. Check your session or access and try again.'; }
        finally { if (version === generation) timer = setTimeout(refresh, 4000); }
    }
    peer.addEventListener('change', () => {
        generation++; signature = ''; thread.replaceChildren();
        body.disabled = button.disabled = !peer.value;
        body.value = ''; form.elements.nonce.value = nonce();
        if (!peer.value) { status.textContent = 'Choose a team member to start.'; const p = document.createElement('p');p.className='chat-placeholder';p.textContent='Choose a team member to open your conversation.';thread.append(p); }
        if(peer.value==='all'){const p=document.createElement('p');p.className='chat-placeholder';p.textContent='Send one message to all eligible team members. Each receives it in their private conversation with you.';thread.append(p);status.textContent='All team members';}
        refresh();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault(); if (sending || !peer.value || !body.value.trim()) return;
        sending = true; button.disabled = true;button.classList.add('is-sending');button.textContent='Sending…'; peer.disabled = true; clearTimeout(timer);
        try {
            const response = await fetch(box.dataset.endpoint + '?peer=' + encodeURIComponent(peer.value), {method:'POST', credentials:'same-origin', body:new FormData(form)});
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Message could not be sent.');
            if(peer.value==='all'){allMessages.push(...data.messages);render(allMessages);}else render(data.messages); body.value = ''; form.elements.nonce.value = nonce(); thread.scrollTop = thread.scrollHeight; status.textContent = data.sent_count ? 'Message sent to '+data.sent_count+' team members.' : 'Message sent.';pollContacts();
        } catch (error) { status.textContent = error.message.includes('JSON') ? 'Connection interrupted. Your message is retained; try again.' : error.message; }
        finally { sending = false;button.classList.remove('is-sending');button.textContent='Send'; button.disabled = !peer.value; peer.disabled = false; timer = setTimeout(refresh, 4000); }
    });
    document.querySelectorAll('#community-panel .admin-pagination a').forEach(link=>link.hash='community-inbox');
    showChannel(location.hash==='#community-inbox'?'community':location.hash==='#email-compose'?'compose':'team');
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
});
