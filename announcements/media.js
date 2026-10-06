document.addEventListener('DOMContentLoaded', function () {
    const videoBlocks = Array.from(document.querySelectorAll('.article-video[data-youtube-id]'));
    let activeBlock = null;

    function createPlayButton(block) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'article-video-trigger';
        button.setAttribute('aria-label', 'Cheza ' + (block.dataset.videoTitle || 'video ya YouTube'));

        const poster = document.createElement('img');
        poster.className = 'article-video-poster';
        poster.src = block.dataset.youtubeCover || '';
        poster.alt = '';
        poster.loading = 'lazy';
        poster.decoding = 'async';
        poster.referrerPolicy = 'no-referrer';

        const playIcon = document.createElement('span');
        playIcon.className = 'article-video-play-icon';
        playIcon.setAttribute('aria-hidden', 'true');
        playIcon.textContent = '▶';

        const copy = document.createElement('span');
        copy.className = 'article-video-trigger-copy';
        const title = document.createElement('strong');
        title.textContent = 'Cheza video';
        const hint = document.createElement('small');
        hint.textContent = 'Tazama hapa kwenye ukurasa';
        copy.append(title, hint);
        const overlay = document.createElement('span');
        overlay.className = 'article-video-trigger-overlay';
        overlay.append(playIcon, copy);
        button.append(poster, overlay);
        button.addEventListener('click', function () { activateVideo(block); });
        return button;
    }

    function resetVideo(block) {
        block.replaceChildren(createPlayButton(block));
        if (activeBlock === block) activeBlock = null;
    }

    function activateVideo(block) {
        if (activeBlock === block) return;
        const previousTop = block.getBoundingClientRect().top;
        const details = block.closest('.public-card')?.querySelector('.announcement-details');
        if (details) details.open = true;
        if (activeBlock && activeBlock !== block) resetVideo(activeBlock);

        const iframe = document.createElement('iframe');
        iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(block.dataset.youtubeId) + '?autoplay=1&rel=0&playsinline=1';
        iframe.title = block.dataset.videoTitle || 'Video ya YouTube';
        iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        iframe.allowFullscreen = true;
        const player = document.createElement('div');
        player.className = 'article-video-player';
        const stopButton = document.createElement('button');
        stopButton.type = 'button';
        stopButton.className = 'article-video-stop';
        stopButton.textContent = 'Close';
        stopButton.addEventListener('click', function () {
            const card = block.closest('.public-card');
            if (card && details) card.dispatchEvent(new Event('et-announcement-close'));
            else resetVideo(block);
        });
        player.append(iframe, stopButton);
        block.replaceChildren(player);
        activeBlock = block;
        // Focus must not scroll the enlarged player away from the clicked position.
        iframe.focus({ preventScroll: true });
        const headerBottom = document.querySelector('.public-header')?.getBoundingClientRect().bottom || 0;
        const targetTop = Math.max(headerBottom + 12, previousTop);
        const keepPosition = function () {
            const difference = block.getBoundingClientRect().top - targetTop;
            if (Math.abs(difference) > 1) window.scrollBy({ top: difference, left: 0, behavior: 'instant' });
        };
        keepPosition();
        requestAnimationFrame(keepPosition);
    }

    videoBlocks.forEach(function (block) {
        resetVideo(block);
        const card = block.closest('.public-card');
        if (!card) return;
        card.addEventListener('et-announcement-play', function () { activateVideo(block); });
        card.addEventListener('et-announcement-stop', function () { if (activeBlock === block) resetVideo(block); });
        const details = card.querySelector('.announcement-details');
        if (details) details.addEventListener('toggle', function () {
            if (!details.open && activeBlock === block) resetVideo(block);
        });
    });
});
