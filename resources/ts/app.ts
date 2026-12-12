import * as bootstrap from 'bootstrap';

declare global {
    interface Window {
        bootstrap: typeof bootstrap;
    }
}

window.bootstrap = bootstrap;

// Registra Service Worker para suporte PWA instalável
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Silencioso em ambientes sem HTTPS/SW
        });
    });
}
