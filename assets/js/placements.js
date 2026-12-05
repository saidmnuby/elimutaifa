(function () {
    'use strict';
    const source = document.currentScript;
    const base = new URL('../../', source.src);
    const renderedSlots = new WeakMap();
    let googleLoader=null, autoStarted=false;
    const stylesheet = document.createElement('link');
    stylesheet.rel = 'stylesheet';
    stylesheet.href = new URL('assets/css/placements.css?v=elimutaifa-routeafrica-20261010-145423-b9f40f', base).href;
    document.head.appendChild(stylesheet);

    function safeUrl(value, image) {
        try {
            const url = new URL(value, location.href);
            if (url.protocol === 'https:' || (url.origin === location.origin && (url.protocol === 'http:' || url.protocol === 'https:'))) return url.href;
        } catch (_) { /* Omit invalid URLs. */ }
        return null;
    }
    function createPlacement(item) {
                if (['adsense','adsterra'].includes(item.provider)) {
                    const article=document.createElement('article');
                    article.className='et-network-placement'; article.dataset.networkId=item.network_id;
                    if(item.provider==='adsterra') article.classList.add('et-adsterra-placement');
                    const label=document.createElement('small'); label.textContent='Ad'; article.append(label);
                    const area=document.createElement('div'); area.className='et-network-area'; article.append(area);
                    return article;
                }
                if (!['banner', 'card'].includes(item.format) || !['system', 'sponsor'].includes(item.kind)) return;
                const href = safeUrl(item.href);
                if (!href) return;
                const article = document.createElement('article');
                article.className = 'et-placement et-placement--' + item.format;
                const link = document.createElement('a');
                link.className = 'et-placement-link';
                link.href = href;
                link.rel = item.kind === 'sponsor' ? 'sponsored noopener noreferrer' : 'noopener noreferrer';
                if (item.external) link.target = '_blank';
                if (item.image_url) {
                    const imageUrl = safeUrl(item.image_url, true);
                    if (imageUrl) {
                        const image = document.createElement('img');
                        image.src = imageUrl; image.alt = ''; image.loading = 'lazy'; image.decoding = 'async'; image.referrerPolicy = 'no-referrer';
                        image.addEventListener('error', function () { image.remove(); });
                        link.appendChild(image);
                    }
                }
                const body = document.createElement('div'); body.className = 'et-placement-copy';
                const label = document.createElement('small');
                label.textContent = item.kind === 'sponsor' ? 'Sponsors · ' + item.sponsor_name : 'Tangazo la ElimuTaifa';
                const title = document.createElement('strong'); title.textContent = item.title;
                body.append(label, title);
                if (item.description) { const description = document.createElement('p'); description.textContent = item.description; body.appendChild(description); }
                const action = document.createElement('span'); action.textContent = item.external ? 'Fungua taarifa ↗' : 'Soma taarifa →';
                body.appendChild(action); link.appendChild(body); article.appendChild(link);
                return article;
    }
    function render(items, slots) {
        slots.filter(function (slot) { return ['top', 'bottom', 'left', 'right', 'square', 'sidebar_square'].includes(slot.dataset.etPlacementSlot); }).forEach(function (slot) {
            const candidates = items.filter(function (item) { return item.slot === slot.dataset.etPlacementSlot; });
            if(!candidates.length) return;
            // Measure the actual slot after its responsive layout is active.
            slot.hidden=false; slot.classList.add('et-placement-slot');
            const available=slot.clientWidth || window.innerWidth || Infinity;
            const matches = candidates.filter(function(item){
                if(item.provider!=='adsterra' || !item.ad_format || item.ad_format==='native') return true;
                return Number(item.ad_format.split('x')[0])<=available;
            }).slice(0, slot.dataset.etPlacementSlot === 'bottom' ? 2 : 1);
            const signature=JSON.stringify(matches);
            if(renderedSlots.get(slot)===signature) {slot.hidden=!matches.length;return;}
            renderedSlots.set(slot,signature);
            const fragment = document.createDocumentFragment();
            matches.forEach(function (item) {
                const article = createPlacement(item);
                if (article) fragment.appendChild(article);
            });
            if (fragment.childNodes.length) {
                slot.replaceChildren(fragment); slot.classList.add('et-placement-slot'); slot.hidden = false;
                if (slot.dataset.etPlacementSlot === 'sidebar_square') slot.classList.add('et-sidebar-square');
                slot.setAttribute('aria-label', 'Advertisements');
            } else {
                slot.replaceChildren(fragment);
                slot.hidden=true;
            }
        });
    }
    async function init() {
        const slots = Array.from(document.querySelectorAll('[data-et-placement-slot]'));
        if (!slots.length) return;
        const squareHost = slots.find(slot => slot.dataset.etPlacementSlot === 'square');
        if (squareHost && !slots.some(slot => slot.dataset.etPlacementSlot === 'sidebar_square')) {
            const sidebar = document.createElement('div');
            sidebar.dataset.etPlacementSlot = 'sidebar_square';
            sidebar.dataset.etPlacementPage = squareHost.dataset.etPlacementPage;
            sidebar.className = 'et-sidebar-square'; sidebar.hidden = true;
            squareHost.after(sidebar); slots.push(sidebar);
            const intro = document.querySelector('.intro-card');
            if (intro) {
                const anchor = document.createComment('Sidebar square mobile position');
                const footer = document.querySelector('.main-wrapper > .footer') || document.querySelector('footer');
                if (footer) footer.before(anchor); else sidebar.before(anchor);
                const viewport = window.matchMedia('(min-width: 801px)');
                const moveSidebar = function () {
                    const navigation = document.querySelector('.sidebar');
                    if (viewport.matches && navigation) navigation.appendChild(sidebar);
                    else if (viewport.matches) intro.parentElement.appendChild(sidebar);
                    else anchor.after(sidebar);
                };
                moveSidebar(); viewport.addEventListener('change', moveSidebar);
            }
        }
        const square = slots.find(function(slot){return slot.dataset.etPlacementSlot === 'square';});
        if (square) {
            const anchor = document.createComment('School square mobile position');
            const footer = document.querySelector('.main-wrapper > .footer') || document.querySelector('footer');
            if (footer) footer.before(anchor);
            else square.before(anchor);
            const intro = document.querySelector('.intro-card');
            const viewport = window.matchMedia('(min-width: 801px)');
            const moveSquare = function () {
                if (viewport.matches && intro) intro.after(square);
                else anchor.after(square);
            };
            moveSquare();
            viewport.addEventListener('change', moveSquare);
        }

        try {
            const preview = document.getElementById('etPlacementPreview');
            let payload;
            if (preview) { payload = JSON.parse(preview.textContent); }
            else {
                const endpoint = new URL('api/placements.php', base);
                endpoint.searchParams.set('page', slots[0].dataset.etPlacementPage);
                const controller = new AbortController();
                const timeout = setTimeout(function () { controller.abort(); }, 5000);
                try {
                    const response = await fetch(endpoint, { credentials: 'same-origin', signal: controller.signal });
                    if (!response.ok) return;
                    payload = await response.json();
                } finally { clearTimeout(timeout); }
            }
            if (Array.isArray(payload.items)) {
                render(payload.items, slots);
                if (!preview) startNetworks(payload.items, slots[0].dataset.etPlacementPage);
                if(window.addEventListener) {
                    let resizeTimer;
                    window.addEventListener('resize',function(){
                        clearTimeout(resizeTimer);
                        resizeTimer=setTimeout(function(){
                            render(payload.items,slots);
                            if(!preview) startNetworks(payload.items,slots[0].dataset.etPlacementPage);
                        },150);
                    });
                }
            }
        } catch (_) { /* Optional placements never block forms or results. */ }
    }
    function startNetworks(items,page) {
        function signal(item,event) {
            if(navigator.doNotTrack==='1') return;
            fetch(new URL('api/ad-events.php',base),{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json'},body:JSON.stringify({id:item.network_id,page:page,event:event,expires:item.expires,token:item.token})}).catch(function(){});
        }
        function google(client) {
            if(googleLoader) return googleLoader;
            googleLoader=new Promise(function(resolve,reject){
                const script=document.createElement('script'); script.async=true; script.crossOrigin='anonymous';
                script.src='https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='+encodeURIComponent(client);
                script.onload=resolve; script.onerror=reject; document.head.append(script);
            });
            return googleLoader;
        }
        const auto = items.find(function(item){return item.provider==='adsense_auto';});
        if(auto && !autoStarted && !['localhost','127.0.0.1','::1','[::1]'].includes(location.hostname)) {
            autoStarted=true;
            signal(auto,'mounted');
            google(auto.publisher).then(function(){signal(auto,'loaded');},function(){signal(auto,'failed');});
        }
        document.querySelectorAll('.et-network-placement').forEach(function(article){
            const item=items.find(function(entry){return entry.network_id===article.dataset.networkId;});
            if(!item) return;
            if(article.dataset.networkStarted==='1') return;
            article.dataset.networkStarted='1';
            signal(item,'mounted');
            // Local development never requests live ads or creates artificial impressions.
            if(['localhost','127.0.0.1','::1','[::1]'].includes(location.hostname)) {
                return;
            }
            const area=article.querySelector('.et-network-area'); let started=false;
            function load() {
                if(started) return; started=true;
                if(item.provider==='adsense') {
                    const ad=document.createElement('ins'); ad.className='adsbygoogle'; ad.style.display='block';
                    ad.dataset.adClient=item.publisher; ad.dataset.adSlot=item.unit_code; ad.dataset.adFormat='auto'; ad.dataset.fullWidthResponsive='true'; area.append(ad);
                    google(item.publisher).then(function(){
                        try { (window.adsbygoogle=window.adsbygoogle || []).push({}); signal(item,'loaded'); }
                        catch(_) { signal(item,'failed'); }
                    },function(){signal(item,'failed');});
                } else if(item.provider==='adsterra') {
                    const native=!item.ad_format || item.ad_format==='native';
                    const size=native?null:item.ad_format.match(/^(728x90|320x50|300x250|160x300|160x600|468x60)$/);
                    if(!native && !size) {signal(item,'failed');return;}
                    const dimensions=native?[0,100]:size[1].split('x').map(Number);
                    const frame=document.createElement('iframe');
                    frame.title='Advertisement'; frame.width=native?'100%':dimensions[0]; frame.height=dimensions[1];
                    frame.style.cssText='display:block;border:0;margin:0 auto;max-width:100%';
                    // Adsterra reads document.cookie; opaque sandbox origins reject it.
                    frame.setAttribute('sandbox','allow-same-origin allow-scripts allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation');
                    const url=new URL('ad-frames/banner/',base);
                    url.searchParams.set('id',item.network_id);url.searchParams.set('page',page);
                    frame.src=url.href; area.style.minHeight=dimensions[1]+'px';
                    frame.onload=function(){
                        signal(item,'loaded');
                        if(native) {
                            try {
                                const body=frame.contentDocument.body;
                                const fit=function(){frame.height=Math.max(100,Math.min(4000,Math.ceil(body.getBoundingClientRect().height)));};
                                fit();
                                if('ResizeObserver' in window) new ResizeObserver(fit).observe(body);
                            } catch(_) {signal(item,'failed');}
                        }
                    };frame.onerror=function(){signal(item,'failed');};area.append(frame);
                } else {
                    const container=document.createElement('div'); container.id='container-'+item.unit_code; area.append(container);
                    const script=document.createElement('script'); script.async=true; script.dataset.cfasync='false'; script.src=item.script_url;
                    script.onload=function(){signal(item,'loaded');}; script.onerror=function(){signal(item,'failed');}; area.insertBefore(script,container);
                }
            }
            if('IntersectionObserver' in window) {
                const observer=new IntersectionObserver(function(entries){if(entries.some(function(entry){return entry.isIntersecting;})){observer.disconnect();load();}},{rootMargin:'200px'});
                observer.observe(article);
            } else load();
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
