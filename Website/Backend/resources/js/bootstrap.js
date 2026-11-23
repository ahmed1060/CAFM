import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Reverb uses the Pusher protocol; Echo needs the Pusher JS client.
window.Pusher = Pusher;

const apiBase = (import.meta.env.VITE_APP_URL || '').replace(/\/$/, '');
const reverbScheme = import.meta.env.VITE_REVERB_SCHEME || 'http';

window.Echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,
  wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
  wsPort: import.meta.env.VITE_REVERB_PORT || 8080,
  wssPort: import.meta.env.VITE_REVERB_PORT || 8080,
  forceTLS: reverbScheme === 'https',
  enabledTransports: ['ws', 'wss'],
  // Private channels (notifications, import batches): same origin as API + Sanctum Bearer on axios/Echo auth
  ...(apiBase
    ? {
        authEndpoint: `${apiBase}/broadcasting/auth`,
        auth: {
          headers: {
            Accept: 'application/json',
            ...(window.axios.defaults.headers.common.Authorization
              ? { Authorization: window.axios.defaults.headers.common.Authorization }
              : {}),
          },
        },
      }
    : {}),
});
