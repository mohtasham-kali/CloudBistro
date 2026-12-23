importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js');

fetch('/api/firebase-config', { cache: 'no-store', credentials: 'same-origin' })
    .then((response) => {
        if (!response.ok) {
            throw new Error('Tenant Firebase configuration is unavailable.');
        }
        return response.json();
    })
    .then((config) => {
        const firebaseConfig = {
            apiKey: config.apiKey,
            authDomain: config.authDomain,
            projectId: config.projectId,
            storageBucket: config.storageBucket,
            messagingSenderId: config.messagingSenderId,
            appId: config.appId,
            measurementId: config.measurementId,
        };

        if (!firebaseConfig.apiKey || !firebaseConfig.projectId || !firebaseConfig.messagingSenderId || !firebaseConfig.appId) {
            throw new Error('Tenant Firebase web configuration is incomplete.');
        }

        firebase.initializeApp(firebaseConfig);
        const messaging = firebase.messaging();

        messaging.onBackgroundMessage((payload) => {
            const notificationTitle = payload.notification?.title || payload.data?.title || 'Notification';
            const notificationOptions = {
                body: payload.notification?.body || payload.data?.body || '',
                icon: '/images/default/firebase-logo.png',
            };
            self.registration.showNotification(notificationTitle, notificationOptions);
        });
    })
    .catch(() => {
        // A tenant without web-push configuration simply has no web background messaging.
    });
