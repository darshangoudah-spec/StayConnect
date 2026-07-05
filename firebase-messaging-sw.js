/**
 * Firebase Cloud Messaging Service Worker for StayConnect
 * Handles background push notification rendering when the browser is closed or in the background.
 */

// Import Firebase App and Messaging SDKs from official Google CDN
importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js');

// Initialize Firebase App in Service Worker context
// NOTE: Replace these values with your actual Firebase Project config from the Firebase Console!
firebase.initializeApp({
    apiKey: "YOUR_API_KEY",
    authDomain: "YOUR_PROJECT_ID.firebaseapp.com",
    projectId: "YOUR_PROJECT_ID",
    storageBucket: "YOUR_PROJECT_ID.appspot.com",
    messagingSenderId: "YOUR_MESSAGING_SENDER_ID",
    appId: "YOUR_APP_ID"
});

const messaging = firebase.messaging();

// Intercept background push messages and render a system-level popup notification
messaging.onBackgroundMessage((payload) => {
    console.log('[firebase-messaging-sw.js] Background message intercepted: ', payload);

    const notificationTitle = payload.notification.title || "StayConnect Notification 🔔";
    const notificationOptions = {
        body: payload.notification.body || "You have a new update in your account.",
        icon: payload.notification.icon || 'logo.png',
        badge: 'logo.png',
        data: payload.data
    };

    self.registration.showNotification(notificationTitle, notificationOptions);
});

// Handle clicking on background notification banner
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    // Retrieve target redirect URL from custom payload data
    let targetUrl = 'index.php';
    if (event.notification.data && event.notification.data.click_action) {
        targetUrl = event.notification.data.click_action;
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            // Check if user already has an active tab open
            for (let i = 0; i < windowClients.length; i++) {
                let client = windowClients[i];
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            // If no tab exists, open a new browser window
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
