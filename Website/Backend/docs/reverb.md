## Reverb / Real‑Time Broadcasting Guide

This project uses **Laravel Reverb** as the WebSocket server for real‑time events (notifications, etc.).

---

## 1. Server‑side: how Reverb works here

- Reverb is installed via Composer (`laravel/reverb`).
- Laravel events that implement `ShouldBroadcast` are sent to the Reverb server.
- Example test event: `TestReverbEvent` (public channel `test-reverb`).
- In the local environment, `GET /reverb-test/dispatch` dispatches that event for quick verification.

### Required environment variables

In `.env`:

```ini
# Tell Laravel to use Reverb for broadcasting
BROADCAST_CONNECTION=reverb
# (if using BROADCAST_DRIVER in this app)
BROADCAST_DRIVER=reverb

REVERB_APP_ID=local-app-id
REVERB_APP_KEY=local-app-key
REVERB_APP_SECRET=local-app-secret

# Where the Reverb server itself runs
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080

# How Laravel connects to Reverb
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

# Frontend (Vite) variables – must match REVERB_* above
VITE_REVERB_APP_KEY=${REVERB_APP_KEY}
VITE_REVERB_HOST=${REVERB_HOST}
VITE_REVERB_PORT=${REVERB_PORT}
```

If you change ports or hostnames on the server, keep `REVERB_*` and `VITE_REVERB_*` in sync.

### Running Reverb locally

From the project root:

```bash
php artisan reverb:start --debug
```

By default this listens on `0.0.0.0:8080`.

You should also have:

```bash
php artisan serve          # or your web server
npm run dev                # Vite dev server
```

If `QUEUE_CONNECTION=sync`, you do **not** need a queue worker for broadcasts. If you use `database` / `redis` queues, run:

```bash
php artisan queue:work
```

---

### 1.1 Production process management (Supervisor) **(critical)**

In production you should not start Reverb or queue workers manually. Use **Supervisor** (or another process manager).

**Install Supervisor (Ubuntu example):**

```bash
sudo apt install supervisor
```

**Queue worker config** – `/etc/supervisor/conf.d/laravel-worker.conf`:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/app/artisan queue:work redis --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=3
redirect_stderr=true
stdout_logfile=/var/www/app/worker.log
```

**Reverb server config** – `/etc/supervisor/conf.d/reverb.conf`:

```ini
[program:reverb]
command=php /var/www/app/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/www/app/reverb.log
```

Reload Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start all
```

Result:

- Queue worker always running
- Reverb always running
- Both auto‑restart on crash or deploy

---

## 2. JavaScript / React: listening to events

### How Echo is configured in this Laravel app

The default JS entry (`resources/js/app.js`) imports `bootstrap.js`, which sets up Axios and Echo:

- `resources/js/bootstrap.js`:

```js
import axios from 'axios';
import Echo from 'laravel-echo';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.Echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,
  wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
  wsPort: import.meta.env.VITE_REVERB_PORT || 8080,
  wssPort: import.meta.env.VITE_REVERB_PORT || 8080,
  forceTLS: false,
  enabledTransports: ['ws', 'wss'],
});
```

The Blade shell includes this bundle via:

```blade
@vite('resources/js/app.js')
```

So in any browser page that loads this shell, `window.Echo` is ready to use.

### How a React developer should consume Reverb

In a **stand‑alone React SPA** (separate repository):

1. Install dependencies:

```bash
npm install laravel-echo
```

2. Create a small Echo client module (e.g. `echo.ts` / `echo.js`):

```ts
import Echo from 'laravel-echo';

export const echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,
  wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
  wsPort: Number(import.meta.env.VITE_REVERB_PORT) || 8080,
  wssPort: Number(import.meta.env.VITE_REVERB_PORT) || 8080,
  forceTLS: false, // true in production behind HTTPS
  enabledTransports: ['ws', 'wss'],
});
```

3. In a React component, subscribe to channels:

```ts
import { useEffect } from 'react';
import { echo } from './echo';

export function ReverbTestListener() {
  useEffect(() => {
    const channel = echo.channel('test-reverb').listen('TestReverbEvent', (payload: any) => {
      console.log('Reverb test payload', payload);
    });

    return () => {
      channel.stopListening('TestReverbEvent');
    };
  }, []);

  return null;
}
```

### Import batches (queued spreadsheet imports)

When `BROADCAST_DRIVER=reverb` (or `BROADCAST_CONNECTION=reverb`), the backend pushes **two** updates per import job on a **private** channel:

| When | Event name (`broadcastAs`) | Payload |
|------|----------------------------|---------|
| Worker starts processing | `ImportBatchUpdated` | Same shape as `GET /api/v1/import-batches/{uuid}` while `processing` |
| Worker finishes (success or failure) | `ImportBatchUpdated` | Same shape as that GET when `completed` or `failed` (includes `result` or `error_message`) |

After `POST …/import` returns **202**, the JSON includes:

```json
"realtime": {
  "channel": "import-batches.{userId}",
  "event": "ImportBatchUpdated"
}
```

Subscribe with Echo using the **logged-in user’s** `id` (must match Sanctum user). Custom event names need a leading dot in `.listen()`:

```ts
const userId = currentUser.id;

echo.private(`import-batches.${userId}`)
  .listen('.ImportBatchUpdated', (payload: any) => {
    const batch = payload.import_batch;
    if (batch.status === 'completed') {
      // use batch.result
    } else if (batch.status === 'failed') {
      // use batch.error_message
    }
  });
```

`BroadcastServiceProvider` registers `/broadcasting/auth` with `api` + `auth:sanctum`, so the SPA should authorize private channels using the **same Bearer token** as other `/api/v1/*` calls (set Echo `auth.headers` / `bearerToken` per Laravel Echo + Sanctum docs). Polling `status_url` remains valid as a fallback if the socket is disconnected.

### Database notifications (dashboard `notifications` table)

When `NotificationEvent` is handled, the backend creates a row and then broadcasts **`UserNotificationCreated`** on the standard Laravel private user channel (see `routes/channels.php`):

| | |
|--|--|
| Echo private channel | `App.Models.User.{userId}` (use `echo.private('App.Models.User.' + userId)` — same pattern as Laravel Echo + Sanctum) |
| Event name (`broadcastAs`) | `UserNotificationCreated` (listen with a leading dot: `.UserNotificationCreated`) |
| Payload | `{ notification: { id, user_id, title, content, reference_id, reference_type, status, is_global, read_at, created_at, updated_at, delivery_statuses } }` |

```ts
const userId = currentUser.id;

echo.private(`App.Models.User.${userId}`)
  .listen('.UserNotificationCreated', (payload: { notification: Record<string, unknown> }) => {
    // e.g. push to in-app list + increment badge
    console.log('Notification received', payload.notification);
  });
```

> Private channels require `/broadcasting/auth` with **`auth:sanctum`**. Send the same **Bearer token** as `/api/v1/*` (configure Echo `auth.headers.Authorization` or `bearerToken` in your SPA).

---

## 3. Nginx configuration for production

Typical setup:

- Reverb server runs on an **internal** port, e.g. `0.0.0.0:8080`.
- Nginx exposes a public HTTPS endpoint (e.g. `wss://ws.example.com`) and reverse‑proxies WebSocket traffic to Reverb.

### Example Nginx server block (dedicated Reverb subdomain)

```nginx
server {
    listen 443 ssl http2;
    server_name ws.example.com;

    ssl_certificate     /etc/letsencrypt/live/ws.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/ws.example.com/privkey.pem;

    location / {
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";

        proxy_pass http://127.0.0.1:8080;
    }
}
```

Reverb listens for WebSocket connections at `/app` and handles API requests at `/apps`, so the `location /` block will cover both.

### Matching environment variables for Nginx

If Nginx exposes `wss://ws.example.com` and proxies to `127.0.0.1:8080`, use:

```ini
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080

REVERB_HOST=ws.example.com
REVERB_PORT=443
REVERB_SCHEME=https

VITE_REVERB_APP_KEY=${REVERB_APP_KEY}
VITE_REVERB_HOST=ws.example.com
VITE_REVERB_PORT=443
```

In the frontend config, set `forceTLS: true` when using HTTPS / WSS.

### Simple reverse proxy on main domain

If you prefer to proxy Reverb through the main domain and default server, you can expose the WebSocket endpoint at `/app`:

```nginx
location /app {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header Host $host;
}
```

Then your WebSocket URL becomes `wss://yourdomain.com/app`. Configure Echo / React client with:

```js
wsHost: 'yourdomain.com',
wsPort: 443,
forceTLS: true,
```

---

## 4. Quick checklist

**Backend**

- `.env` has valid `REVERB_*`, `BROADCAST_*`, and `VITE_REVERB_*` values.
- `php artisan reverb:start` is running.
- Optionally `php artisan queue:work` if using async queues.
- Broadcast events implement `ShouldBroadcast` and return the correct channel.

**Frontend (React / JS)**

- `laravel-echo` installed.
- Echo configured with `broadcaster: 'reverb'` and matching host/port/key.
- For private channels, auth to `/broadcasting/auth` is configured correctly.

