export function commercialTabs(root, selector, value, panelFor) {
    const tabs = [...root.querySelectorAll(selector)];
    const panels = tabs.map(tab => panelFor(tab));

    tabs.forEach((tab, index) => {
        const panel = panels[index];
        tab.id ||= `${panel.id}-control`;
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.tabIndex = 0;
    });

    function activate(name) {
        tabs.forEach((tab, index) => {
            const selected = value(tab) === name;
            tab.classList.toggle('is-active', selected);
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[index].classList.toggle('is-active', selected);
            panels[index].hidden = !selected;
        });
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(value(tab)));
        tab.addEventListener('keydown', event => {
            const next = {
                ArrowRight: (index + 1) % tabs.length,
                ArrowLeft: (index + tabs.length - 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            activate(value(tabs[next]));
            tabs[next].focus();
        });
    });
    activate(value(tabs.find(tab => tab.classList.contains('is-active')) ?? tabs[0]));

    return activate;
}

function normalize(value) {
    return value.trim().toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
}

export function commercialFilters(root) {
    root.querySelectorAll('[data-demo-filter]').forEach(section => {
        const inputs = [...section.querySelectorAll('[data-filter-column]')];
        const rows = [...section.querySelectorAll('tbody tr')];
        function filter() {
            rows.forEach(row => {
                row.hidden = !inputs.every(input => {
                    const column = input.dataset.filterColumn;
                    const text = column === 'any' ? row.textContent : row.cells[Number(column)].textContent;
                    const term = normalize(input.value);
                    if (!term) return true;
                    if (input.type === 'date') return text.trim().startsWith(term.split('-').reverse().join('/'));
                    return input.matches('select') ? normalize(text) === term : normalize(text).includes(term);
                });
            });
        }
        inputs.forEach(input => input.addEventListener('input', filter));
        section.querySelector('[data-filter-apply]')?.addEventListener('click', filter);
    });
}
