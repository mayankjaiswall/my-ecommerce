import { initializeApp } from 'https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js';
import { indexedDBLocalPersistence, initializeAuth } from 'https://www.gstatic.com/firebasejs/13.5.1/firebase-auth.js';

const app = initializeApp(@json(config('firebase.web')));
const auth = initializeAuth(app, { persistence: indexedDBLocalPersistence });
const scope = new URL(self.registration.scope);
const storefront = /^(?:$|(?:shop|product|cart|wishlist|about|contact|privacy-policy|terms-conditions|account|checkout|login|register|password)(?:\/|$))/;

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));

self.addEventListener('message', event => {
    if (event.data !== 'firebase-auth-status' || !event.ports.length) return;

    event.waitUntil(auth.authStateReady().then(() => {
        event.ports[0].postMessage(auth.currentUser?.uid ?? null);
    }));
});

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);

    if (url.origin !== scope.origin || !url.pathname.startsWith(scope.pathname)
        || !storefront.test(url.pathname.slice(scope.pathname.length)) || request.headers.has('Authorization')) {
        return;
    }

    event.respondWith((async () => {
        const token = await auth.authStateReady()
            .then(() => auth.currentUser?.getIdToken())
            .catch(() => null);

        if (!token) return fetch(request);

        const headers = new Headers(request.headers);
        headers.set('Authorization', `Bearer ${token}`);

        return fetch(new Request(request, { headers }));
    })());
});
