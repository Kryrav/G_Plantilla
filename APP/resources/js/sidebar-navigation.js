const navigation = document.querySelector('[data-sidebar-navigation]');

if (navigation) {
    const sidebar = navigation.closest('#sidebar');
    const toggle = document.querySelector('[data-menu-toggle]');
    const searchBox = navigation.querySelector('[data-nav-search]');
    const search = searchBox.querySelector('input');
    const feedback = searchBox.querySelector('[data-nav-feedback]');
    const groups = [...navigation.querySelectorAll('[data-nav-group]')];
    const normalize = (value) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
    const entries = [...navigation.querySelectorAll('[data-nav-option]')].map((link) => {
        const group = link.closest('[data-nav-group]');
        const groupName = group?.querySelector('[data-nav-group-title]').textContent ?? '';
        return {
            link,
            group,
            text: normalize(`${link.textContent} ${link.dataset.navOption} ${groupName}`),
        };
    });
    let expandedBeforeSearch = null;

    function filterNavigation() {
        const query = normalize(search.value).trim();
        const words = query ? query.split(/\s+/) : [];
        if (words.length && !expandedBeforeSearch) {
            expandedBeforeSearch = new Map(groups.map((group) => [group, group.open]));
        }

        const matchingGroups = new Set();
        let matches = 0;
        for (const { link, group, text } of entries) {
            const match = words.every((word) => text.includes(word));
            link.hidden = !match;
            if (match) {
                matches++;
                if (group) matchingGroups.add(group);
            }
        }

        for (const group of groups) {
            group.hidden = words.length > 0 && !matchingGroups.has(group);
            if (words.length) group.open = matchingGroups.has(group);
            else if (expandedBeforeSearch) group.open = expandedBeforeSearch.get(group);
        }
        if (!words.length) expandedBeforeSearch = null;

        feedback.textContent = words.length
            ? (matches ? `${matches} ${matches === 1 ? 'enlace encontrado' : 'enlaces encontrados'}` : 'No hay coincidencias.')
            : '';
    }

    function setSidebarOpen(open) {
        sidebar.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    }

    searchBox.hidden = false;
    search.addEventListener('input', filterNavigation);
    search.addEventListener('search', filterNavigation);
    filterNavigation();

    document.addEventListener('click', (event) => {
        if (toggle.contains(event.target)) {
            const open = !sidebar.classList.contains('is-open');
            setSidebarOpen(open);
            if (open) navigation.focus({ preventScroll: true });
        } else if (sidebar.classList.contains('is-open') && !sidebar.contains(event.target)) {
            setSidebarOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || event.defaultPrevented) return;
        if (navigation.contains(event.target) && search.value !== '') {
            event.preventDefault();
            search.value = '';
            filterNavigation();
            search.focus();
        } else if (sidebar.classList.contains('is-open') && window.matchMedia('(max-width: 900px)').matches) {
            event.preventDefault();
            setSidebarOpen(false);
            toggle.focus();
        }
    });
}
