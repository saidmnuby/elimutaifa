document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.announcement-tools');
    if (!form) return;
    const search = document.getElementById('announcement-search');
    const category = document.getElementById('announcement-category');
    const cards = Array.from(document.querySelectorAll('.public-card[data-category]'));
    cards.forEach(function (card) {
        const details = card.querySelector('.announcement-details');
        if (!details) return;
        card.classList.add('announcement-clickable');
        card.tabIndex = 0;
        card.setAttribute('aria-label', 'Fungua taarifa: ' + card.querySelector('h2').textContent);
        let closing = false;
        const close = function () {
            if (closing || !details.open) return;
            closing = true;
            const before = card.getBoundingClientRect();
            card.dispatchEvent(new Event('et-announcement-stop'));
            details.open = false;
            const after = card.getBoundingClientRect();
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const finish = function () { closing = false; };
            if (!reduced && card.animate) {
                const animation = card.animate([
                    {height: before.height + 'px', width: before.width + 'px'},
                    {height: after.height + 'px', width: after.width + 'px'}
                ], {duration: 300, easing: 'cubic-bezier(.22,1,.36,1)'});
                card.classList.add('announcement-closing');
                const cleanup = function () { card.classList.remove('announcement-closing'); finish(); };
                animation.addEventListener('finish', cleanup, {once:true});
                animation.addEventListener('cancel', cleanup, {once:true});
            } else { finish(); }
            const headerBottom = document.querySelector('.public-header')?.getBoundingClientRect().bottom || 0;
            if (before.top < headerBottom) {
                card.scrollIntoView({block:'start', behavior:reduced ? 'instant' : 'smooth'});
            }
            card.focus({preventScroll:true});
        };
        card.addEventListener('et-announcement-close', close);
        const expand = function () {
            if (closing) return;
            if (card.querySelector('.article-video[data-youtube-id]')) {
                card.dispatchEvent(new Event('et-announcement-play'));
            } else {
                details.open = true;
            }
        };
        card.addEventListener('click', function (event) {
            if (event.target.closest('a,button,input,select,textarea,iframe')) return;
            const summary = event.target.closest('summary');
            if (summary) {
                event.preventDefault();
                if (details.open) { close(); return; }
            }
            if (window.getSelection()?.toString()) return;
            expand();
        });
        card.addEventListener('keydown', function (event) {
            if (event.target !== card || !['Enter',' '].includes(event.key)) return;
            event.preventDefault();
            expand();
        });
    });
    const count = document.getElementById('announcement-count');
    const empty = document.getElementById('announcement-empty');
    const filter = function () {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        cards.forEach(function (card) {
            card.hidden = (category.value && card.dataset.category !== category.value) || !card.dataset.search.toLocaleLowerCase().includes(query);
            if (!card.hidden) visible++;
        });
        count.textContent = visible + ' / ' + cards.length + ' taarifa';
        empty.hidden = visible > 0 || cards.length === 0;
    };
    const clear = function () { search.value = ''; category.value = ''; filter(); };
    form.hidden = false;
    form.addEventListener('submit', function (event) { event.preventDefault(); filter(); });
    form.addEventListener('reset', function () { queueMicrotask(clear); });
    search.addEventListener('input', filter);
    category.addEventListener('change', filter);
    document.getElementById('announcement-clear').addEventListener('click', function () { clear(); search.focus(); });
    function openLinkedAnnouncement() {
        let id; try { id = decodeURIComponent(location.hash.slice(1)); } catch (_) { return; }
        const card = document.getElementById(id);
        if (!card || !card.matches('.public-card[data-category]')) return;
        clear();
        const details = card.querySelector('details');
        if (details) details.open = true;
        card.scrollIntoView({block:'start'});
    }
    window.addEventListener('hashchange', openLinkedAnnouncement);
    filter(); openLinkedAnnouncement();
});
