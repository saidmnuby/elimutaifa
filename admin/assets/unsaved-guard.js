document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[data-unsaved-guard]');
    if (!form) return;
    let dirty = false, leaving = false;
    form.addEventListener('input', function (event) { if (!event.target.hasAttribute('data-unsaved-ignore')) dirty = true; });
    form.addEventListener('change', function () { dirty = true; });
    form.addEventListener('submit', function (event) {
        if (!event.defaultPrevented) leaving = true;
    });
    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href]');
        if (!link || !dirty || leaving || link.target === '_blank' || link.hasAttribute('download') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const destination = new URL(link.href, location.href);
        if (destination.origin === location.origin && destination.pathname === location.pathname && destination.search === location.search && destination.hash) return;
        if (!window.confirm('You have unsaved changes. Discard changes and leave? Select Cancel to keep editing.')) {
            event.preventDefault();
        } else { leaving = true; }
    });
    window.addEventListener('beforeunload', function (event) {
        if (!dirty || leaving) return;
        event.preventDefault(); event.returnValue = '';
    });
});
