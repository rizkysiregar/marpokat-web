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

## Theme

The look is the Marpokat theme (the avocado: skin for structure and actions, flesh for soft backgrounds, pit for the warm accent),
as specified in `MARPOKAT-THEME.md`:

- `resources/css/marpokat-theme.css` is the theme **unchanged**: `--mp-*` tokens for light and dark and the `.mp-*` components.
  It follows the system (`prefers-color-scheme`) until someone presses the toggle, which sets `data-theme` on `<html>` and
  remembers it (`public/theme-init.js` applies it before the first paint, so there is no flash).
- `resources/css/site.css` is what the website adds: Tailwind colours mapped to the tokens (`bg-mp-surface`, `text-mp-soft`, ...),
  and the few things the theme does not define (danger button, status badges, alerts). **There is no `dark:` rule anywhere**:
  everything follows the tokens.
- The fonts (Bricolage Grotesque, Figtree) come from npm and are served by this site, not from Google, because the CSP allows
  nothing else. No inline `style` either, for the same reason: sizes are classes.
- Components: `<x-logo>`, `<x-brand>`, `<x-avatar>` (the drop shape, five tones), `<x-field>`.
- `tests/Unit/ThemeContrastTest.php` measures WCAG contrast of every text pair of the theme, in both modes, from the CSS itself
  (the spec says it was never measured). Change a colour and a test tells you if it stopped being readable.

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
