import './bootstrap';

const workspaceMenu = document.querySelector('#workspace-menu');
workspaceMenu?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && workspaceMenu.open) {
        workspaceMenu.open = false;
        workspaceMenu.querySelector('summary').focus();
    }
});

const errorSummary = document.querySelector('[data-error-summary]');
errorSummary?.focus();

const desktop = window.matchMedia('(min-width: 768px)');
desktop.addEventListener('change', () => {
    if (desktop.matches && workspaceMenu?.open) {
        const hadFocus = workspaceMenu.contains(document.activeElement);
        workspaceMenu.open = false;
        if (hadFocus) document.querySelector('#main')?.focus();
    }
});
