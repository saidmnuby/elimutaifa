document.addEventListener('DOMContentLoaded', function () {
    const config = document.getElementById('placementTargetCoverage');
    if (!config) return;
    const coverage = JSON.parse(config.textContent);
    const reservedConfig = document.getElementById('placementReservedPages');
    const reserved = reservedConfig ? JSON.parse(reservedConfig.textContent) : {};
    const boxes = Array.from(document.querySelectorAll('input[name="targets[]"]'));
    const selected = new Set(boxes.filter(box=>box.checked).map(box=>box.value));
    const provider = document.getElementById('adProvider');
    const position = document.querySelector('select[name="slot"]');
    function occupied(value) {
        const slot = provider?.value === 'adsense_auto' ? 'auto' : position?.value;
        if (slot !== 'square') return false;
        return (coverage[value] || []).some(page=>(reserved[slot] || []).includes(page));
    }
    function allowed(value) {
        if (occupied(value)) return false;
        if (provider?.value === 'adsense_auto') return true;
        if (['left','right'].includes(position?.value)) return value === 'announcements';
        if (['square','sidebar_square'].includes(position?.value)) return ['schools','results','levels','acsee','csee','ftna','psle','sfna'].includes(value) || value.endsWith('-schools') || value.endsWith('-results') || ['form-one','form-five','form-one-results','form-five-results','form-one-error','form-five-error'].includes(value);
        return true;
    }
    function sync() {
        for (const value of selected) if (!allowed(value)) selected.delete(value);
        if (provider?.value !== 'adsense_auto' && ['left','right'].includes(position?.value) && allowed('announcements')) selected.add('announcements');
        boxes.forEach(function (box) {
            const pages = coverage[box.value] || [];
            const parent = Array.from(selected).find(value=>value !== box.value && coverage[value]?.length > pages.length && pages.every(page=>coverage[value].includes(page)));
            const available = allowed(box.value);
            const label = box.closest('label');
            if (label) label.hidden = false;
            box.checked = occupied(box.value) || (available && (selected.has(box.value) || !!parent));
            box.disabled = !available || !!parent;
            box.title = occupied(box.value) ? 'This position is already assigned on this page. Edit the existing placement or choose another position.' : parent ? 'Included by the selected page group. Uncheck that group to choose this page separately.' : (!available ? 'Unavailable for this ad position or provider.' : '');
        });
    }
    boxes.forEach(box=>box.addEventListener('change',function(){if(box.checked)selected.add(box.value);else selected.delete(box.value);sync();}));
    position?.addEventListener('change',sync);
    document.addEventListener('placement-provider-change',sync);
    sync();
});
