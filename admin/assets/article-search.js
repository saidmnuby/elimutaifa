document.addEventListener('DOMContentLoaded', function () {
    const search = document.querySelector('[data-article-search]');
    const select = document.querySelector('[data-article-select]');
    const status = document.querySelector('[data-article-search-status]');
    if (!search || !select || !status) return;
    const options = Array.from(select.options).filter(option => option.value);
    const normalize = value => value.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
    const filter = function () {
        const terms = normalize(search.value).trim().split(/\s+/).filter(Boolean);
        const selected = select.value;
        let matches = 0;
        select.replaceChildren(select.options[0]);
        options.forEach(function (option) {
            const text = normalize(option.textContent);
            const matched = terms.every(term => text.includes(term));
            if (matched) matches++;
            if (matched || option.value === selected) select.appendChild(option);
        });
        select.value = selected;
        status.textContent = matches + ' of ' + options.length + ' articles match.' +
            (selected ? ' Current selection retained.' : '') +
            (!matches ? ' Try another title or ID.' : '');
    };
    search.addEventListener('input', filter);
    select.addEventListener('change', filter);
    filter();
});
