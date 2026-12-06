# الطهاة الخمسة · Five Chefs

This repository is the Laravel backend. Run commands from the repository root. Filament serves the staff panel at `/admin`. The frontend application lives in its own repository.

## Local setup

Use Composer 2 and PHP 8.4.1 or newer compatible with the lockfile. The initial install used PHP 8.5.5. Install MySQL and enable PDO MySQL, intl, curl, DOM/XML, mbstring, OpenSSL and zip. Composer checks the complete extension list.

```sh
composer install
composer check-platform-reqs
cp .env.example .env
php artisan key:generate
```

The local configuration uses MySQL at `127.0.0.1:3306` with user `root`. Enter your local password in the ignored `.env`. Quote it if it contains spaces or `#`. Create separate development and disposable test schemas using the MySQL client:

```sh
mysql --host=127.0.0.1 --port=3306 --user=root --password
```

```sql
CREATE DATABASE IF NOT EXISTS five_chefs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS five_chefs_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Confirm the local server and `five_chefs` schema with `php artisan db:show`. PHPUnit reads the same local credentials, pins `DB_DATABASE=five_chefs_test` and clears `DB_URL`. Reserve that schema for tests because the suite refreshes its tables. Use environment-specific credentials for deployment. Fill in the three blank `REVERB_APP_*` values in the ignored local `.env`. Use a local app ID and independently generated key and secret (`openssl rand -hex 16` and `openssl rand -hex 32`). Then run:

```sh
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Filament’s packaged assets are published by Composer. Run `php artisan test`, `vendor/bin/pint --test`, `composer validate --strict` and `composer audit` to verify changes. Both the application and the test suite use MySQL.

## Staff access and diagnostics

Run `php artisan make:filament-user --panel=admin` and enter your local credentials at the prompts. Open `php artisan tinker` and assign the role to the email you just created:

```php
App\Models\User::where('email', '<your-local-email>')->firstOrFail()->assignRole('admin');
```

Sign in at `http://127.0.0.1:8000/admin/login`. The seeder grants `access staff panel` to `admin`, `cms_staff`, `order_management_staff` and `kitchen_staff` on the `web` guard. Future Filament resources require model policies with action-specific permissions. The panel enables strict authorization.

- **Telescope** registers with development dependencies in `APP_ENV=local` and serves `/telescope`. Request entries omit bodies, sessions, query strings and sensitive headers. Login, Livewire and broadcast authorization paths are excluded.
- **Sentry** reports Laravel exceptions when DevOps sets `SENTRY_LARAVEL_DSN`; leave it blank locally. Default PII collection is off. The error scrubber retains exception types and stack locations and drops free text, request data and custom context. Tests use an in-memory SDK double.
- **Auditing** is opt-in. For a future model, implement `OwenIt\Auditing\Contracts\Auditable`, use the package’s `Auditable` trait, and define a nonempty `$auditInclude` of approved fields. Global exclusions and strict mode protect sensitive attributes. A model-level `$auditExclude` replaces the global list, so use the allowlist for model-specific changes. The audit stores actor IDs and omits request metadata.

## Reverb connection details

| Setting | Local | Staging | Production |
| --- | --- | --- | --- |
| Browser socket | `ws://127.0.0.1:8080` | `wss://<staging-ws-host>:443` | `wss://<production-ws-host>:443` |
| Browser app key | local `REVERB_APP_KEY` | `<staging-public-key>` | `<production-public-key>` |
| HTTP authorization (POST) | `http://127.0.0.1:8000/broadcasting/auth` | `https://<staging-api-host>/broadcasting/auth` | `https://<production-api-host>/broadcasting/auth` |
| `REVERB_ALLOWED_ORIGINS` | `127.0.0.1,localhost` | `<staging-frontend-host>` | `<production-frontend-host>` |

DevOps, please supply each environment’s frontend origin, Laravel API URL, public WSS host and public app key to complete this table. Reverb 1.14 checks the hostname portion of the browser’s Origin header. Set a comma-separated list of explicit hostnames without schemes, ports or paths. Use the full origin, including scheme and port, for Laravel CORS.

**Frontend team** — please confirm the authenticated HTTP client and auth flow for the separate frontend. For this check, sign in with the staff web session and use the same browser for the subscription. For cross-origin staff sessions, configure credentialed CORS for `broadcasting/auth` with the exact frontend origin and coordinate cookie domain, SameSite, Secure and CSRF handling for the actual login flow. Customer authentication and business event contracts belong to their feature tickets.

Install `laravel-echo` and `pusher-js` **in the frontend repository**. Configure these three public frontend settings from the table above. This example uses Vite environment names:

```js
import LaravelEcho from 'laravel-echo';
import Pusher from 'pusher-js';

const socket = new URL(import.meta.env.VITE_PUBLIC_WS_URL);
const port = Number(socket.port || (socket.protocol === 'wss:' ? 443 : 80));
const Echo = new LaravelEcho({
    broadcaster: 'reverb',
    Pusher,
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: socket.hostname,
    wsPort: port,
    wssPort: port,
    forceTLS: socket.protocol === 'wss:',
    enabledTransports: ['ws', 'wss'],
    channelAuthorization: {
        customHandler: async ({ socketId, channelName }, done) => {
            try {
                const response = await fetch(import.meta.env.VITE_BROADCAST_AUTH_URL, {
                    method: 'POST',
                    credentials: 'include',
                    headers: { Accept: 'application/json' },
                    body: new URLSearchParams({ socket_id: socketId, channel_name: channelName }),
                });
                if (!response.ok) throw new Error(`Broadcast auth HTTP ${response.status}`);
                done(null, await response.json());
            } catch (error) {
                done(error, null);
            }
        },
    },
});

Echo.private('reverb.smoke')
    .subscribed(() => console.log('Subscribed. Run php artisan reverb:smoke now.'))
    .listen('.reverb.smoke.received', ({ test_id }) => console.log(test_id))
    .error(console.error);
```

## Run the smoke check

1. Locally, set `REVERB_SMOKE_ENABLED=true` and `BROADCAST_CONNECTION=reverb` in `.env`. Run `php artisan config:clear` and `php artisan reverb:start` in a second terminal. In staging, have DevOps enable the flag, refresh cached config and restart the service for the check. Production always disables the smoke command and channel.
2. Open the frontend on an allowed origin, sign in as permitted staff, and wait for the subscription confirmation. On staging, confirm a valid TLS certificate and HTTP 101 upgrade at the **public WSS host**. Inspect the authorization POST at the **Laravel host**.
3. On the same backend environment run `php artisan reverb:smoke`. The browser must receive the exact UUID printed by Artisan. Repeat authorization as a guest (HTTP 401 with JSON requested) and a signed-in user without the permission (403). Neither receives a signed subscription. Use an isolated fixture session for the unprivileged user since Filament itself denies them login.
4. Disable the flag after verification and refresh configuration. Record the environment, release, endpoint and matching ID. Staging awaits DevOps endpoints, credentials, access and an approved staff test session.

## DevOps operation and Git handoff

Run `php artisan reverb:start` as a supervised service or container with the same release as Laravel. Configure the three addresses independently:

- `REVERB_SERVER_HOST` and `REVERB_SERVER_PORT` control the listener. Use loopback on one host when reachable from the proxy, or a private service interface in a container.
- `REVERB_HOST`, `REVERB_PORT` and `REVERB_SCHEME` control Laravel’s HTTP publisher. Route `/apps` to Reverb over the private network where possible.
- Terminate public TLS at the proxy and forward WebSocket upgrades for `/app` to Reverb. Route `/broadcasting/auth` to Laravel. Set `BROADCAST_CONNECTION=reverb` and matching app ID, key and secret for both backend processes. Use unique credentials per environment, keep the secret in the deployment secret store and give frontend only the public connection details.

Restart or roll Reverb on deployment (`php artisan reverb:restart` with a supervisor). Smoke events broadcast synchronously. Future queued broadcasts need a configured queue and a running worker. Multiple Reverb instances can use shared Redis with `REVERB_SCALING_ENABLED=true`.

Once DevOps supplies the URL and target branch, run `git remote add origin <DEVOPS_REPO_URL>`, `git fetch origin`, then inspect `git branch -r` and `git log --oneline --graph --all`. Reconcile any existing history with DevOps. Push only after approval and branch confirmation. Never force-push.
