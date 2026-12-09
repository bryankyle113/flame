import * as bootstrap from 'bootstrap';
import { matchesDashboardFilter } from './dashboard-filters.js';

window.bootstrap = bootstrap;

document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form.dataset.confirm;

    if (message && ! window.confirm(message)) {
        event.preventDefault();
    }
});

const globalSearch = document.querySelector('#flameGlobalSearch');
const searchToggle = document.querySelector('.flame-search-toggle');

if (globalSearch && searchToggle) {
    const searchInput = globalSearch.querySelector('input[type="search"]');
    const toggleIcon = searchToggle.querySelector('i');
    const toggleLabel = searchToggle.querySelector('span');

    const setSearchOpen = (isOpen, focusInput = false) => {
        globalSearch.classList.toggle('is-open', isOpen);
        searchToggle.setAttribute('aria-expanded', String(isOpen));
        searchToggle.setAttribute('aria-label', isOpen ? 'Close search' : 'Open search');
        toggleLabel.textContent = isOpen ? 'Close search' : 'Search';
        toggleIcon.classList.toggle('bi-search', !isOpen);
        toggleIcon.classList.toggle('bi-x-lg', isOpen);

        if (focusInput) {
            searchInput.focus();
        }
    };

    searchToggle.addEventListener('click', () => {
        const isOpen = searchToggle.getAttribute('aria-expanded') === 'true';
        setSearchOpen(!isOpen, !isOpen);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && globalSearch.classList.contains('is-open')) {
            setSearchOpen(false);
            searchToggle.focus();
        }
    });
}

document.querySelectorAll('[data-dashboard-filter-panel]').forEach((panel) => {
    const filterButtons = panel.querySelectorAll('[data-dashboard-filter]');
    const filterItems = panel.querySelectorAll('[data-dashboard-filter-item]');
    const dateGroups = panel.querySelectorAll('[data-dashboard-date-group]');
    const emptyState = panel.querySelector('[data-dashboard-filter-empty]');

    const applyFilter = (selectedFilter) => {
        filterButtons.forEach((button) => {
            const isActive = button.dataset.dashboardFilter === selectedFilter;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });

        filterItems.forEach((item) => {
            item.hidden = !matchesDashboardFilter(item, selectedFilter);
        });

        if (dateGroups.length > 0) {
            let visibleItems = 0;

            dateGroups.forEach((group) => {
                const itemCount = [...group.querySelectorAll('[data-dashboard-filter-item]')]
                    .filter((item) => !item.hidden)
                    .length;
                const countLabel = group.querySelector('[data-dashboard-group-count]');

                group.hidden = itemCount === 0;
                visibleItems += itemCount;

                if (countLabel) {
                    countLabel.textContent = `${itemCount} ${itemCount === 1 ? 'item' : 'items'}`;
                }
            });

            if (emptyState) {
                emptyState.hidden = visibleItems > 0;
            }
        }
    };

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => applyFilter(button.dataset.dashboardFilter));
    });
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((err) => {
            console.warn('FLAME SW registration failed:', err);
        });
    });
}
