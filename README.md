# Marpokat web

The website of [Marpokat](https://github.com/rizkysiregar/marpokat): landing page, docs, sign up, projects (API keys, push
credentials) and the platform admin. **It is a frontend only.** It has no database: every account, session and project lives
in the Marpokat server and is reached through the Console API (`spec/console.yaml` in the marpokat repo). The browser session
is an encrypted cookie that holds one thing, the Console session token.

Laravel 12, Blade, Tailwind 4 (Vite), FrankenPHP. No JavaScript framework: two small functions (copy button, confirm).

## Run it

PHP is not needed on your machine, only Docker (and the Marpokat server with `CONSOLE_ADDR` set, see its README):

```bash
cp .env.example .env     # CONSOLE_API_URL and CONSOLE_SERVICE_KEY must match the server
docker run --rm -v "$PWD":/app -w /app composer:2 install
docker run --rm -v "$PWD":/app -w /app composer:2 php artisan key:generate
docker run --rm -v "$PWD":/app -w /app node:24-alpine sh -c "npm ci && npm run build"
docker run --rm -p 8000:8000 -v "$PWD":/app -w /app composer:2 php artisan serve --host=0.0.0.0
```

With a PHP 8.4 install: `composer install && php artisan key:generate && npm ci && npm run dev` and `php artisan serve`.

## Tests

```bash
docker build --target test -t marpokat-web-test . && docker run --rm marpokat-web-test
```

The tests pretend to be the Console API (`Http::fake`), so they need no server.

## Settings

| Variable | What |
| --- | --- |
| `APP_KEY` | Encrypts the session cookie. `php artisan key:generate --show` |
| `APP_URL` | Public address of the site |
| `CONSOLE_API_URL` | The server's Console API, inside the cluster: `http://marpokat-console.marpokat-dev.svc.cluster.local:8081/console/v1` |
| `CONSOLE_SERVICE_KEY` | The key the server was given (`CONSOLE_SERVICE_KEY` there), at least 32 characters |
| `MARPOKAT_API_URL` | Public chat API, shown in the docs |
| `SESSION_SECURE_COOKIE` | `true` behind HTTPS (dev and prod) |

## Security notes

- Secrets (`api_secret`) are shown once, from a flash that is spent by the next request, on pages that are `no-store`.
- The server is asked about the session on every request, so a session ended elsewhere stops working at once.
- Every response has a CSP without `unsafe-inline`, `frame-ancestors 'none'`, `nosniff` and a strict referrer policy.
- The visitor's address goes to the server (`X-Client-IP`, from `CF-Connecting-IP`) so that its limits and audit log see the person.

## Deployment

Jenkins (`Jenkinsfile`) tests, builds `ghcr.io/rizkysiregar/marpokat-web` and updates `homelabs-gitops/apps/marpokat-web-dev`;
Argo CD syncs dev automatically. The image runs as user 10001 with a read-only filesystem and no capabilities.
