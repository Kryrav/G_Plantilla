function showPermissionShortcuts() {
    document.querySelectorAll('[data-permission-readonly]').forEach(button => { button.hidden = false; });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', showPermissionShortcuts, { once: true });
} else {
    showPermissionShortcuts();
}
document.addEventListener('livewire:navigated', showPermissionShortcuts);

document.addEventListener('click', event => {
    const button = event.target.closest('[data-permission-readonly]');
    if (!button) return;

    const group = button.closest('[data-permission-group]');
    group.querySelectorAll('[data-permission-flag]:enabled').forEach(permission => {
        permission.checked = permission.dataset.permissionFlag === 'r';
    });
});
