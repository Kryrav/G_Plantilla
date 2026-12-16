const form = document.querySelector('[data-ab-form]');

if (form) {
    const lines = form.querySelector('[data-ab-lines]');
    const template = form.querySelector('[data-ab-template]');
    const add = form.querySelector('[data-ab-add]');
    const maxRows = 50;

    const updateRequirements = (line) => {
        const option = line.querySelector('[data-ab-product]').selectedOptions[0];
        const info = line.querySelector('[data-ab-product-info]');
        const details = option?.dataset ?? {};

        const hints = details.factor ? [details.factor + ' ' + details.unidad + ' por presentación'] : [];
        if (details.costo) hints.push('Bs ' + details.costo + ' por presentación');
        if (details.pendiente) hints.push(details.pendiente + ' pendientes');
        info.textContent = hints.join(' · ');
        info.hidden = hints.length === 0;

        for (const field of ['lote', 'vencimiento']) {
            const input = line.querySelector('[data-ab-field="' + field + '"]');
            if (input) {
                input.required = details[field] === '1' || (field === 'lote' && details.vencimiento === '1');
                line.querySelector('[data-ab-required="' + field + '"]').textContent = input.required ? '(obligatorio)' : '';
            }
        }
    };

    const refresh = () => {
        const rows = lines.querySelectorAll('[data-ab-line]');
        rows.forEach((line, index) => {
            line.querySelector('[data-ab-number]').textContent = index + 1;
            line.querySelectorAll('[data-ab-field]').forEach((field) => {
                field.name = 'lineas[' + index + '][' + field.dataset.abField + ']';
            });

            const remove = line.querySelector('[data-ab-remove]');
            remove.hidden = rows.length === 1;
            remove.setAttribute('aria-label', 'Quitar renglón ' + (index + 1));
            updateRequirements(line);
        });
        add.disabled = rows.length >= maxRows;
    };

    add.hidden = false;
    add.addEventListener('click', () => {
        if (add.disabled) return;
        const line = template.content.firstElementChild.cloneNode(true);
        lines.append(line);
        refresh();
        line.querySelector('[data-ab-product]').focus();
    });

    lines.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ab-remove]');
        if (button && lines.children.length > 1) {
            button.closest('[data-ab-line]').remove();
            refresh();
            if (!add.disabled) add.focus();
        }
    });

    lines.addEventListener('change', (event) => {
        if (event.target.matches('[data-ab-product]')) updateRequirements(event.target.closest('[data-ab-line]'));
    });

    refresh();
}
