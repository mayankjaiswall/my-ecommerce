import { initializeApp } from 'https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js';
import {
    browserPopupRedirectResolver, createUserWithEmailAndPassword, FacebookAuthProvider,
    GoogleAuthProvider, indexedDBLocalPersistence, initializeAuth, sendPasswordResetEmail,
    signInWithEmailAndPassword, signInWithPopup, signOut,
} from 'https://www.gstatic.com/firebasejs/13.5.1/firebase-auth.js';

const settings = JSON.parse(document.getElementById('firebase-storefront-config').textContent);
const notice = document.querySelector('[data-firebase-notice]');
const forms = document.querySelectorAll('[data-firebase-action]');
const providers = document.querySelectorAll('[data-firebase-provider]');

function showNotice(message, success = false) {
    notice.textContent = message;
    notice.classList.toggle('alert-danger', !success);
    notice.classList.toggle('alert-success', success);
    notice.hidden = false;
}

function errorMessage(error) {
    switch (error.code) {
        case 'auth/invalid-credential':
        case 'auth/invalid-login-credentials':
        case 'auth/wrong-password':
        case 'auth/user-not-found':
            return 'The email or password is incorrect.';
        case 'auth/email-already-in-use':
        case 'auth/account-exists-with-different-credential':
            return 'Sign in using the method already associated with this email.';
        case 'auth/weak-password':
        case 'auth/password-does-not-meet-requirements':
            return 'Choose a stronger password.';
        case 'auth/too-many-requests':
            return 'Too many attempts. Wait a moment and try again.';
        case 'auth/popup-closed-by-user':
            return 'The sign-in window was closed. Try again to continue.';
        case 'auth/popup-blocked':
            return 'Allow pop-ups for this site and try again.';
        default:
            return error.customerMessage || 'Customer sign-in is temporarily unavailable. Please try again.';
    }
}

async function startWorker() {
    if (!navigator.serviceWorker) {
        throw Object.assign(new Error(), { customerMessage: 'Sign-in requires HTTPS or a local development address and a browser with service workers.' });
    }

    await navigator.serviceWorker.register(settings.worker, { type: 'module', updateViaCache: 'none' });
    if (navigator.serviceWorker.controller) return navigator.serviceWorker.controller;

    return new Promise((resolve, reject) => {
        const onControllerChange = () => {
            clearTimeout(timeout);
            resolve(navigator.serviceWorker.controller);
        };
        const timeout = setTimeout(() => {
            navigator.serviceWorker.removeEventListener('controllerchange', onControllerChange);
            reject(new Error('The storefront service worker did not activate.'));
        }, 10000);
        navigator.serviceWorker.addEventListener('controllerchange', onControllerChange, { once: true });
    });
}

function workerUid(worker) {
    return new Promise((resolve, reject) => {
        const channel = new MessageChannel();
        const timeout = setTimeout(() => {
            channel.port1.close();
            reject(new Error('The storefront service worker did not respond.'));
        }, 3000);
        channel.port1.onmessage = ({ data }) => {
            clearTimeout(timeout);
            channel.port1.close();
            resolve(data);
        };
        worker.postMessage('firebase-auth-status', [channel.port2]);
    });
}

async function waitForWorkerUser(workerPromise, uid) {
    await workerPromise;
    const deadline = Date.now() + 5000;
    while (Date.now() < deadline) {
        if (await workerUid(navigator.serviceWorker.controller) === uid) return;
        await new Promise(resolve => setTimeout(resolve, 150));
    }
    throw new Error('The storefront service worker could not read the Firebase account.');
}

async function enroll(user, name) {
    const response = await fetch(settings.customer, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            Authorization: `Bearer ${await user.getIdToken()}`,
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ name }),
    });

    if (!response.ok) {
        const error = new Error('Customer enrollment failed.');
        if ([403, 409, 422].includes(response.status)) {
            error.customerMessage = (await response.json()).message;
        }
        throw error;
    }

    return (await response.json()).redirect;
}

function safeDestination(destination) {
    const url = new URL(destination || settings.home, location.origin);
    return url.origin === location.origin ? url.href : settings.home;
}

function start() {
    const auth = initializeAuth(initializeApp(settings.web), {
        persistence: indexedDBLocalPersistence,
        popupRedirectResolver: browserPopupRedirectResolver,
    });
    const worker = startWorker();
    worker.catch(() => {});

    addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });

    async function finishSignIn(signIn, name) {
        const { user } = await signIn;
        try {
            await waitForWorkerUser(worker, user.uid);
            const destination = await enroll(user, name);
            location.assign(safeDestination(destination));
        } catch (error) {
            await signOut(auth);
            throw error;
        }
    }

    for (const form of forms) {
        const button = form.querySelector('button[type="submit"]');
        form.addEventListener('submit', async event => {
            event.preventDefault();
            button.disabled = true;
            notice.hidden = true;

            const values = new FormData(form);
            const email = values.get('email');
            const password = values.get('password');

            try {
                switch (form.dataset.firebaseAction) {
                    case 'sign-out':
                        await signOut(auth);
                        await waitForWorkerUser(worker, null);
                        location.replace(settings.home);
                        break;
                    case 'reset':
                        try {
                            await sendPasswordResetEmail(auth, email);
                        } catch (error) {
                            if (error.code !== 'auth/user-not-found') throw error;
                        }
                        showNotice('If an account exists for that email, you will receive a password reset link.', true);
                        break;
                    case 'register': {
                        if (password !== values.get('password_confirmation')) {
                            showNotice('The passwords must match.');
                            break;
                        }
                        await worker;
                        await finishSignIn(createUserWithEmailAndPassword(auth, email, password), values.get('name').trim());
                        break;
                    }
                    default:
                        await worker;
                        await finishSignIn(signInWithEmailAndPassword(auth, email, password));
                }
            } catch (error) {
                showNotice(errorMessage(error));
            } finally {
                button.disabled = false;
            }
        });
        button.disabled = false;
    }

    for (const button of providers) {
        button.addEventListener('click', async () => {
            button.disabled = true;
            notice.hidden = true;
            const provider = button.dataset.firebaseProvider === 'google' ? new GoogleAuthProvider() : new FacebookAuthProvider();

            try {
                await finishSignIn(signInWithPopup(auth, provider));
            } catch (error) {
                showNotice(errorMessage(error));
            } finally {
                button.disabled = false;
            }
        });
        button.disabled = false;
    }
}

try {
    start();
} catch (error) {
    showNotice(errorMessage(error));
}
