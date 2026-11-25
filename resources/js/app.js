import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((err) => {
            console.warn('FLAME SW registration failed:', err);
        });
    });
}
