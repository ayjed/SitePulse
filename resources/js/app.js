import './bootstrap';
import './owner-session';

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const targetId = button.getAttribute('data-password-toggle');
    const input = targetId ? document.getElementById(targetId) : null;

    if (!input) {
        return;
    }

    button.addEventListener('click', () => {
        const revealed = input.type === 'text';
        input.type = revealed ? 'password' : 'text';
        button.setAttribute('aria-label', revealed ? 'Show password' : 'Hide password');
        button.textContent = revealed ? 'Show' : 'Hide';
    });
});

document.querySelectorAll('[data-mobile-nav-root]').forEach((root) => {
    const toggle = root.querySelector('[data-mobile-nav-toggle]');
    if (!toggle) {
        return;
    }

    const controlIds = (toggle.getAttribute('aria-controls') || '')
        .split(/\s+/)
        .map((id) => id.trim())
        .filter(Boolean);

    const panels = controlIds
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    if (panels.length === 0) {
        return;
    }

    const labelClosed = toggle.getAttribute('data-label-closed');
    const labelOpen = toggle.getAttribute('data-label-open');
    const ariaClosed = toggle.getAttribute('data-aria-closed');
    const ariaOpen = toggle.getAttribute('data-aria-open');
    const textTarget = toggle.querySelector('[data-nav-toggle-text]');
    const closedIcon = toggle.querySelector('[data-nav-icon-closed]');
    const openIcon = toggle.querySelector('[data-nav-icon-open]');
    const desktopQuery = window.matchMedia('(min-width: 768px)');

    const isExpanded = () => toggle.getAttribute('aria-expanded') === 'true';

    const setExpanded = (expanded, { restoreFocus = false } = {}) => {
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');

        if (textTarget && labelClosed && labelOpen) {
            textTarget.textContent = expanded ? labelOpen : labelClosed;
        }

        if (ariaClosed && ariaOpen) {
            toggle.setAttribute('aria-label', expanded ? ariaOpen : ariaClosed);
        }

        if (closedIcon && openIcon) {
            closedIcon.classList.toggle('hidden', expanded);
            openIcon.classList.toggle('hidden', !expanded);
        }

        panels.forEach((panel) => {
            panel.classList.toggle('hidden', !expanded);
            panel.classList.toggle('flex', expanded);
        });

        if (!expanded && restoreFocus) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setExpanded(!isExpanded());
    });

    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isExpanded()) {
            event.preventDefault();
            setExpanded(false, { restoreFocus: true });
        }
    });

    panels.forEach((panel) => {
        panel.querySelectorAll('a[href^="#"]').forEach((anchor) => {
            anchor.addEventListener('click', () => {
                if (isExpanded()) {
                    setExpanded(false);
                }
            });
        });
    });

    const handleViewportChange = (event) => {
        if (event.matches && isExpanded()) {
            setExpanded(false);
        }
    };

    if (typeof desktopQuery.addEventListener === 'function') {
        desktopQuery.addEventListener('change', handleViewportChange);
    }
});

document.querySelector('[data-focus-error]')?.focus();
