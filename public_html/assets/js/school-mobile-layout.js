document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('school-filter') || document.getElementById('schoolSearch') || document.getElementById('selection-student-search') || document.getElementById('fo-filter');
    const page = document.querySelector('.education-page');
    if (!input || !page) return;
    const filterPanel = input.closest('.secondary-candidate-filter, .secondary-directory-filter, .school-search');
    const grid = document.querySelector('.secondary-school-grid, .fo-grid');
    const contextColumn = document.querySelector('.secondary-school-context-column, .fo-context-column') || document.querySelector('.secondary-school-context');
    const resultsPanel = document.querySelector('.secondary-school-results, .fo-column');
    if (filterPanel && grid && contextColumn && resultsPanel) {
        const marker = document.createComment('school search position');
        filterPanel.before(marker);
        const mobile = window.matchMedia('(max-width: 700px)');
        const syncViewport = function () {
            const active = mobile.matches;
            page.classList.toggle('secondary-mobile-screen', active);
            if (!active) {
                if (filterPanel.classList.contains('secondary-mobile-search')) {
                    marker.after(filterPanel);
                    filterPanel.classList.remove('secondary-mobile-search');
                    filterPanel.style.removeProperty('bottom');
                }
                return;
            }
            // Reparent only when entering mobile: moving a focused input during
            // visualViewport resize can dismiss the phone's keyboard.
            if (filterPanel.parentNode !== document.body) document.body.appendChild(filterPanel);
            filterPanel.classList.add('secondary-mobile-search');
            const viewport = window.visualViewport;
            const viewportBottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight;
            const keyboardGap = Math.max(0, window.innerHeight - viewportBottom);
            page.style.setProperty('--school-keyboard-gap', keyboardGap + 'px');
            filterPanel.style.bottom = (keyboardGap + 8) + 'px';
            const header = document.querySelector('.header-banner');
            const headerBottom = header ? Math.max(0, header.getBoundingClientRect().bottom) : 0;
            const gridRect = grid.getBoundingClientRect();
            page.style.setProperty('--school-screen-left', gridRect.left + 'px');
            page.style.setProperty('--school-screen-width', gridRect.width + 'px');
            page.style.setProperty('--school-context-top', (headerBottom + 8) + 'px');
            page.style.setProperty('--school-results-top', (contextColumn.getBoundingClientRect().bottom + 12) + 'px');
            page.style.setProperty('--school-results-bottom', (keyboardGap + filterPanel.getBoundingClientRect().height + 20) + 'px');
        };
        let viewportFrame = 0;
        const scheduleViewport = function () {
            cancelAnimationFrame(viewportFrame);
            viewportFrame = requestAnimationFrame(syncViewport);
        };
        window.addEventListener('resize', scheduleViewport);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', scheduleViewport);
            window.visualViewport.addEventListener('scroll', scheduleViewport);
        }
        new ResizeObserver(scheduleViewport).observe(contextColumn);
        syncViewport();
        scheduleViewport();
    }
});
