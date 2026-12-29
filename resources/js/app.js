const clockElement = document.querySelector('[data-local-clock]');

if (clockElement) {
    const dateFormatter = new Intl.DateTimeFormat(undefined, {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });

    const timeFormatter = new Intl.DateTimeFormat(undefined, {
        hour: '2-digit',
        minute: '2-digit',
    });

    const updateClock = () => {
        const now = new Date();

        clockElement.textContent = dateFormatter.format(now) + ' · ' + timeFormatter.format(now);
    };

    updateClock();
    window.setInterval(updateClock, 30_000);
}

const sidebar = document.querySelector('[data-sidebar]');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');

if (sidebar && sidebarToggle && sidebarBackdrop) {
    const closeSidebar = () => {
        sidebar.classList.remove('is-open');
        sidebarBackdrop.classList.remove('is-visible');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'Open navigation');
    };

    sidebarToggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('is-open');

        sidebarBackdrop.classList.toggle('is-visible', isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        sidebarToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });

    sidebarBackdrop.addEventListener('click', closeSidebar);

    sidebar.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', closeSidebar);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
}


const passwordToggles = document.querySelectorAll('[data-password-toggle]');

passwordToggles.forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const targetId = toggle.getAttribute('data-target');
        const passwordInput = targetId ? document.getElementById(targetId) : null;

        if (!(passwordInput instanceof HTMLInputElement)) {
            return;
        }

        const shouldShow = passwordInput.type === 'password';

        passwordInput.type = shouldShow ? 'text' : 'password';
        toggle.textContent = shouldShow ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
    });
});


const previewForms = document.querySelectorAll('[data-preview-form]');

previewForms.forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();
    });
});


const previewActions = document.querySelectorAll('[data-preview-action], [data-preview-link]');

previewActions.forEach((action) => {
    action.addEventListener('click', (event) => {
        event.preventDefault();
    });
});
