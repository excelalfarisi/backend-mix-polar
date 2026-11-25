(function () {
    'use strict';

    const SIDEBARS = [
        {
            selector: '.admin-sidebar',
            brand: '.admin-brand',
            nav: '.admin-nav',
            profile: '.admin-sidebar-profile',
            extras: [],
            label: 'Menu Administrator'
        },
        {
            selector: '.student-sidebar',
            brand: '.brand',
            nav: '.student-nav',
            profile: '.student-profile-mini',
            extras: [],
            label: 'Menu Mahasiswa'
        },
        {
            selector: '.client-sidebar',
            brand: '.client-brand',
            nav: '.client-nav',
            profile: '.client-sidebar-profile',
            extras: ['.client-sidebar-escrow'],
            label: 'Menu Klien'
        },
        {
            selector: '.company-sidebar',
            brand: '.company-brand',
            nav: '.company-nav',
            profile: '.company-sidebar-profile',
            extras: [],
            label: 'Menu Perusahaan'
        }
    ];

    function findDirectChild(parent, selector) {
        return Array.from(parent.children).find((child) => child.matches(selector)) || null;
    }

    function updateToggleLabel(button, nav, fallback) {
        const current = nav ? nav.querySelector('a.active') : null;
        const labelSpan = current
            ? Array.from(current.querySelectorAll('span')).find((span) => span.textContent.trim() && !span.classList.contains('nav-count') && !span.classList.contains('admin-nav-count'))
            : null;
        const currentText = current ? (labelSpan?.textContent || current.textContent).trim() : '';
        const currentNode = button.querySelector('[data-polar-current-label]');
        if (currentNode) currentNode.textContent = currentText || fallback;
    }

    function setOpen(sidebar, button, open) {
        sidebar.classList.toggle('polar-mobile-menu-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        const panel = sidebar.querySelector(':scope > .polar-mobile-menu-panel');
        if (panel) panel.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    function enhanceSidebar(config) {
        const sidebar = document.querySelector(config.selector);
        if (!sidebar) return;

        const brand = sidebar.querySelector(config.brand);
        const nav = sidebar.querySelector(config.nav);
        if (!brand || !nav) return;

        let panel = findDirectChild(sidebar, '.polar-mobile-menu-panel');
        let button = findDirectChild(sidebar, '.polar-mobile-menu-toggle');

        if (!panel) {
            panel = document.createElement('div');
            panel.className = 'polar-mobile-menu-panel';
            panel.id = 'polar-menu-panel-' + config.selector.replace(/[^a-z0-9]/gi, '');
            panel.setAttribute('aria-hidden', 'true');

            button = document.createElement('button');
            button.type = 'button';
            button.className = 'polar-mobile-menu-toggle';
            button.setAttribute('aria-controls', panel.id);
            button.setAttribute('aria-expanded', 'false');
            button.innerHTML = [
                '<span class="polar-mobile-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>',
                '<span class="polar-mobile-menu-toggle-copy"><strong>Menu</strong><small data-polar-current-label></small></span>',
                '<span class="polar-mobile-menu-chevron" aria-hidden="true">⌄</span>'
            ].join('');

            brand.insertAdjacentElement('afterend', button);
            button.insertAdjacentElement('afterend', panel);
        }

        const nodesToMove = [];
        config.extras.forEach((selector) => {
            const node = findDirectChild(sidebar, selector);
            if (node) nodesToMove.push(node);
        });
        const currentNav = findDirectChild(sidebar, config.nav);
        const currentProfile = findDirectChild(sidebar, config.profile);
        const logout = findDirectChild(sidebar, '.polar-sidebar-logout');
        if (currentNav) nodesToMove.push(currentNav);
        if (currentProfile) nodesToMove.push(currentProfile);
        if (logout) nodesToMove.push(logout);

        nodesToMove.forEach((node) => {
            if (node.parentElement !== panel) panel.appendChild(node);
        });

        updateToggleLabel(button, nav, config.label);

        if (!button.dataset.polarBound) {
            button.addEventListener('click', () => {
                const willOpen = button.getAttribute('aria-expanded') !== 'true';
                setOpen(sidebar, button, willOpen);
            });
            panel.addEventListener('click', (event) => {
                const link = event.target.closest('a');
                if (link) setOpen(sidebar, button, false);
            });
            button.dataset.polarBound = '1';
        }

        sidebar.dataset.polarCompactNavigation = '1';
    }

    function initialize() {
        SIDEBARS.forEach(enhanceSidebar);
    }

    document.addEventListener('DOMContentLoaded', initialize);
    document.addEventListener('livewire:navigated', initialize);

    document.addEventListener('click', (event) => {
        document.querySelectorAll('.polar-mobile-menu-open').forEach((sidebar) => {
            if (sidebar.contains(event.target)) return;
            const button = sidebar.querySelector(':scope > .polar-mobile-menu-toggle');
            if (button) setOpen(sidebar, button, false);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('.polar-mobile-menu-open').forEach((sidebar) => {
            const button = sidebar.querySelector(':scope > .polar-mobile-menu-toggle');
            if (button) {
                setOpen(sidebar, button, false);
                button.focus();
            }
        });
    });

    if (document.readyState !== 'loading') initialize();
})();
