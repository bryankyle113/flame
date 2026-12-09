import * as bootstrap from 'bootstrap';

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

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((err) => {
            console.warn('FLAME SW registration failed:', err);
        });
    });
}
