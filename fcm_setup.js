/**
 * StayConnect Frontend FCM Integration Handler
 * Handles permission prompts, FCM token generation, and server synchronisation.
 */

// Replace this config block with your Firebase web config from Firebase Console Project Settings!
const firebaseConfig = {
    apiKey: "YOUR_API_KEY",
    authDomain: "YOUR_PROJECT_ID.firebaseapp.com",
    projectId: "YOUR_PROJECT_ID",
    storageBucket: "YOUR_PROJECT_ID.appspot.com",
    messagingSenderId: "YOUR_MESSAGING_SENDER_ID",
    appId: "YOUR_APP_ID"
};

// Initialize Firebase SDK
firebase.initializeApp(firebaseConfig);
const messaging = firebase.messaging();

// Register the Service Worker
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('firebase-messaging-sw.js')
    .then((registration) => {
        console.log('FCM Service Worker registered successfully:', registration);
        messaging.useServiceWorker(registration);
        
        // Trigger notification permission flow
        triggerFCMRegistration();
    })
    .catch((err) => {
        console.error('Service Worker registration failed:', err);
    });
}

/**
 * Prompts user for notification access permissions, gets FCM device token, and uploads to save endpoint
 */
function triggerFCMRegistration() {
    Notification.requestPermission().then((permission) => {
        if (permission === 'granted') {
            console.log('Notification permission granted.');
            
            // Fetch the unique FCM device token (Replace with your actual Firebase VAPID key!)
            messaging.getToken({ 
                vapidKey: 'YOUR_PUBLIC_VAPID_KEY_HERE' 
            })
            .then((currentToken) => {
                if (currentToken) {
                    console.log('FCM Registration Token generated.');
                    sendTokenToServer(currentToken);
                } else {
                    console.warn('No FCM token obtained. Check that notification permissions are fully allowed.');
                }
            })
            .catch((err) => {
                console.error('Failed to retrieve FCM Token:', err);
            });
        } else {
            console.warn('FCM notifications blocked or dismissed by user.');
        }
    });
}

/**
 * Transmits the registered FCM device token to save_fcm_token.php for persistent storage
 */
function sendTokenToServer(token) {
    fetch('save_fcm_token.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ token: token })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('FCM Device Token synced with StayConnect servers successfully.');
        } else {
            console.error('Failed to sync FCM Token with database:', data.error);
        }
    })
    .catch(err => {
        console.error('FCM Token synchronisation network error:', err);
    });
}

// Inline foreground notification listener
messaging.onMessage((payload) => {
    console.log('Foreground Message received: ', payload);
    
    // Create an elegant visual toast alert for foreground notifications
    const toast = document.createElement('div');
    toast.style.position = 'fixed';
    toast.style.bottom = '20px';
    toast.style.right = '20px';
    toast.style.backgroundColor = '#1e1b4b';
    toast.style.border = '1px solid rgba(255, 255, 255, 0.15)';
    toast.style.borderRadius = '12px';
    toast.style.padding = '16px 20px';
    toast.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.3)';
    toast.style.zIndex = '9999';
    toast.style.display = 'flex';
    toast.style.flexDirection = 'column';
    toast.style.gap = '6px';
    toast.style.color = '#f8fafc';
    toast.style.fontFamily = "'Plus Jakarta Sans', sans-serif";
    toast.style.minWidth = '300px';
    toast.style.maxWidth = '400px';
    toast.style.transition = 'all 0.3s ease';

    toast.innerHTML = `
        <div style="font-weight: 800; font-size: 16px; color: #ffd700; display: flex; justify-content: space-between; align-items: center;">
            <span>${payload.notification.title}</span>
            <button id="close-toast-btn" style="background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 16px;">×</button>
        </div>
        <div style="font-size: 14px; color: #cbd5e1; line-height: 1.4;">${payload.notification.body}</div>
    `;

    document.body.appendChild(toast);

    // Close toast button click event
    toast.querySelector('#close-toast-btn').addEventListener('click', () => {
        toast.remove();
    });

    // Automatically dismiss toast after 6 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 6000);
});
