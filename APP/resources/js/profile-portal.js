function showProfileSection(portal, { focus = false } = {}) {
    const tabs = [...portal.querySelectorAll('[data-profile-tab]')];
    if (tabs.length === 0) return;

    const selected = tabs.find((tab) => tab.hash === window.location.hash)
        ?? tabs.find((tab) => tab.hash === `#${portal.dataset.defaultSection}`)
        ?? tabs[0];

    for (const tab of tabs) {
        if (tab === selected) tab.setAttribute('aria-current', 'location');
        else tab.removeAttribute('aria-current');
    }

    for (const section of portal.querySelectorAll('[data-profile-section]')) {
        section.hidden = `#${section.id}` !== selected.hash;
        if (focus && !section.hidden) {
            section.focus({ preventScroll: true });
            if (section.getBoundingClientRect().top < 0) section.scrollIntoView();
        }
    }
}

function syncProfileSection() {
    const portal = document.querySelector('[data-profile-portal]');
    if (portal) showProfileSection(portal);
}

syncProfileSection();
window.addEventListener('hashchange', syncProfileSection);
document.addEventListener('livewire:navigated', syncProfileSection);

document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-profile-tab], [data-profile-jump]');
    const portal = link?.closest('[data-profile-portal]');
    if (!portal || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    if (window.location.hash !== link.hash) history.pushState(history.state, '', link.hash);
    showProfileSection(portal, { focus: link.hasAttribute('data-profile-jump') });
});
