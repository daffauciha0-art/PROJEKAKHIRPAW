'use strict';

// Anggota 1 (A1.1-A1.10) dan seluruh modul workspace:
// JavaScript vanilla ini menangani perilaku menu responsif serta navigasi sidebar tanpa inline script.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    document.querySelectorAll('[data-letter-type-select]').forEach((select) => {
        const form = select.closest('[data-letter-application-form]');
        const groups = form?.querySelectorAll('[data-letter-requirements]') ?? [];
        const updateRequirements = () => {
            groups.forEach((group) => {
                group.disabled = group.dataset.letterRequirements !== select.value;
            });
        };
        select.addEventListener('change', updateRequirements);
        updateRequirements();
    });

    const workspace = document.querySelector('.workspace');
    const menuToggle = document.querySelector('.menu-toggle');

    if (workspace && menuToggle) {
        menuToggle.addEventListener('click', () => {
            const isOpen = workspace.classList.toggle('is-menu-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });

        workspace.addEventListener('click', (event) => {
            if (event.target === workspace) {
                workspace.classList.remove('is-menu-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && workspace.classList.contains('is-menu-open')) {
                workspace.classList.remove('is-menu-open');
                menuToggle.setAttribute('aria-expanded', 'false');
                menuToggle.focus();
            }
        });
    }

    document.querySelectorAll('[data-menu]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const label = link.dataset.menu;
            const heading = document.querySelector('.workspace-topline h1');
            const activeCrumb = document.querySelector('.workspace-topline .eyebrow');
            const sectionTitle = document.querySelector('.panel-heading h3');
            if (heading && label) heading.textContent = label;
            if (sectionTitle && label) sectionTitle.textContent = label;
            document.querySelectorAll('.workspace-nav__item').forEach((item) => {
                item.classList.toggle('is-active', item.dataset.menu === label);
            });
            if (activeCrumb && label) {
                const prefix = activeCrumb.textContent.split('/')[0].trim();
                activeCrumb.textContent = `${prefix} / ${label.toUpperCase()}`;
            }
            workspace?.classList.remove('is-menu-open');
            menuToggle?.setAttribute('aria-expanded', 'false');
            if (heading) heading.setAttribute('tabindex', '-1');
            heading?.focus();
        });
    });
});