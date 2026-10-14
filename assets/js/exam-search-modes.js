document.addEventListener('DOMContentLoaded', function () {
    const buttons=Array.from(document.querySelectorAll('[data-exam-search-mode]'));
    if(!buttons.length) return;
    function choose(mode) {
        buttons.forEach(function(button) {
            const active=button.dataset.examSearchMode===mode;
            button.setAttribute('aria-pressed',String(active));
            const panel=document.getElementById(button.getAttribute('aria-controls'));
            if(panel) panel.hidden=!active;
        });
    }
    buttons.forEach(function(button) { button.addEventListener('click',function() { choose(button.dataset.examSearchMode); }); });
    function followHash() {
        choose(['#index1','#candidate','#exam-index-panel'].includes(location.hash)?'index':'school');
    }
    window.addEventListener('hashchange',followHash);
    followHash();
});
