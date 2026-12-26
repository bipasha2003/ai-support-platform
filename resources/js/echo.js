import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const authEndpoint = document.querySelector('meta[name="broadcast-auth"]')?.content;

// Only pages that show live data have this tag.
if (authEndpoint) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT,
        wssPort: import.meta.env.VITE_REVERB_PORT,
        forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint,
    });

    // Updates sent while offline are lost, so reload the data after reconnecting.
    let wasConnected = false;

    window.Echo.connector.pusher.connection.bind('connected', () => {
        if (wasConnected) {
            window.Livewire?.dispatch('live-updates-resumed');
        }

        wasConnected = true;
    });
}
