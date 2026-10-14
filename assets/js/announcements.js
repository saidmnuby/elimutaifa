document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('announcementList');
    const popup = document.getElementById('announcementPopup');
    const popupClose = document.getElementById('announcementClose');
    const popupLink = document.getElementById('announcementDetails');
    const popupTitle = document.getElementById('announcement-popup-title');
    const popupText = popupLink ? popupLink.querySelector('p') : null;

    function setExternalLink(link, href, external) {
        link.href = href;
        if (external) {
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
        } else {
            link.removeAttribute('target');
            link.removeAttribute('rel');
        }
    }

    function createAnnouncement(item) {
        const article = document.createElement('article');
        article.className = 'announcement-bar';
        let visual;
        if (['image', 'youtube'].includes(item.media_type) && (item.preview_url || item.media_url)) {
            visual = document.createElement('a');
            visual.className = 'announcement-media-preview';
            visual.setAttribute('aria-label', item.title);
            setExternalLink(visual, item.href, item.external);
            const image = document.createElement('img');
            image.className = 'announcement-thumbnail';
            image.src = item.preview_url || item.media_url;
            image.alt = ''; image.loading = 'lazy'; image.decoding = 'async';
            image.referrerPolicy = 'no-referrer';
            visual.appendChild(image);
            if (item.media_type === 'youtube') {
                const play = document.createElement('span');
                play.className = 'announcement-preview-play';
                play.setAttribute('aria-hidden', 'true'); play.textContent = '\u25b6';
                visual.appendChild(play);
            }
        } else if (item.media_type === 'pdf') {
            visual = document.createElement('a');
            visual.className = 'announcement-icon';
            visual.textContent = 'PDF';
            visual.setAttribute('aria-label', 'Fungua PDF: ' + item.title);
            setExternalLink(visual, item.href, false);
        } else {
            visual = document.createElement('div');
            visual.className = 'announcement-icon';
            visual.setAttribute('aria-hidden', 'true'); visual.textContent = '!';
        }
        const copy = document.createElement('div');
        copy.className = 'announcement-copy';
        const label = document.createElement('span');
        label.className = 'announcement-label';
        label.textContent = item.category_label;
        const heading = document.createElement('h3');
        heading.textContent = item.title;
        const description = document.createElement('p');
        description.textContent = item.excerpt;
        copy.append(label, heading, description);
        const dateValue = item.published_at || item.updated_at;
        if (dateValue) {
            const date = new Date(String(dateValue).replace(' ', 'T') + 'Z');
            if (!Number.isNaN(date.getTime())) {
                const time = document.createElement('time');
                time.className = 'announcement-date'; time.dateTime = date.toISOString();
                time.textContent = new Intl.DateTimeFormat('en-GB', {day:'numeric', month:'short', year:'numeric', timeZone:'Africa/Dar_es_Salaam'}).format(date);
                copy.appendChild(time);
            }
        }
        const link = document.createElement('a');
        link.className = 'announcement-button';
        link.textContent = 'Soma taarifa →';
        setExternalLink(link, item.href, item.external);
        article.append(visual, copy, link);
        return article;
    }

    function showPopup() {
        if (!popup) return;
        if (document.documentElement.dataset.etPlacementPopup === '1') {
            popup.hidden = true;
            return;
        }
        popup.hidden = false;
        window.requestAnimationFrame(function () { popup.classList.add('is-visible'); });
    }

    function hidePopup(key) {
        if (!popup) return;
        popup.classList.remove('is-visible');
        if (key) {
            try { window.localStorage.setItem(key, 'seen'); } catch (error) { /* storage is optional */ }
        }
        window.setTimeout(function () { popup.hidden = true; }, 220);
    }

    function configurePopup(item) {
        if (!popup || !popupLink || !popupTitle || !popupText) return;
        if (document.documentElement.dataset.etPlacementPopup === '1') {
            popup.hidden = true;
            return;
        }
        if (!item) {
            popup.hidden = true;
            return;
        }
        const key = 'elimutaifa-announcement-' + item.id + '-' + String(item.updated_at || '').replace(/[^0-9]/g, '');
        popupTitle.textContent = item.title;
        popupText.textContent = item.excerpt;
        setExternalLink(popupLink, item.href, item.external);
        popupClose.onclick = function () { hidePopup(key); };
        popupLink.onclick = function () { hidePopup(key); };
        let wasSeen = false;
        try { wasSeen = window.localStorage.getItem(key) === 'seen'; } catch (error) { /* show when storage is unavailable */ }
        if (!wasSeen) window.setTimeout(showPopup, 10000);
    }

    fetch('api/announcements.php', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) throw new Error('Announcements unavailable');
            return response.json();
        })
        .then(function (data) {
            if (!data.ok || !list) return;
            list.replaceChildren();
            if (!data.items.length) {
                const empty = document.createElement('p');
                empty.className = 'announcement-empty';
                empty.textContent = 'Hakuna tangazo jipya kwa sasa. Rudi baadaye.';
                list.appendChild(empty);
            } else {
                data.items.forEach(function (item) { list.appendChild(createAnnouncement(item)); });
            }
            configurePopup(data.popup);
        })
        .catch(function () {
            const fallbackButton = document.getElementById('announcementOpen');
            const key = 'elimutaifa-announcement-platform-expansion-v1';
            if (fallbackButton) fallbackButton.addEventListener('click', showPopup);
            if (popupClose) popupClose.addEventListener('click', function () { hidePopup(key); });
            if (popupLink) popupLink.addEventListener('click', function () { hidePopup(key); });
            let wasSeen = false;
            try { wasSeen = window.localStorage.getItem(key) === 'seen'; } catch (error) { /* show fallback */ }
            if (!wasSeen) window.setTimeout(showPopup, 10000);
        });
});
