# Marpokat web

The websites of [Marpokat](https://github.com/rizkysiregar/marpokat) (chat as a service), as two static Vue apps in
one pnpm monorepo:

| App | For whom | What it does | Stack |
| --- | --- | --- | --- |
| `apps/portal` | developers who use Marpokat | landing, docs, sign up, projects (keys, push, settings, deletion), account | Nuxt 4 in static mode, Tailwind 4, Nuxt Content |
| `apps/admin` | the people who run Marpokat | totals and charts, accounts, projects, the audit log | Vue 3 + Vite, Quasar, Chart.js |

Hosts, keys and infrastructure addresses are not in this repository: each deployment gives them as settings
(`config.json`, see [Settings](#settings)).

**Contents:** [How it works](#how-it-works) · [Repository layout](#repository-layout) · [Inside the portal](#inside-the-portal) ·
[Inside the admin app](#inside-the-admin-app) · [Shared packages](#shared-packages) · [Design](#design) ·
[Run it](#run-it) · [Checks](#checks) · [Build and serve](#build-and-serve) · [Security](#security) ·
[Settings](#settings) · [Deployment](#deployment) · [Conventions](#conventions)

## How it works

**Frontends only.** The apps hold no data, no secrets and no business rules. Accounts, sessions, projects, keys, limits
and every check that matters live in the Marpokat server and are reached through its **Console API**
(`spec/console.yaml` in the marpokat repo; decisions D68 to D77 of its `docs/PLAN.md`).

```
                 one host per app                            the Marpokat server
 ┌─────────┐     ┌──────────────────────────────┐
 │ Browser │────►│ ingress                      │
 └─────────┘     │   /console/v1 ───────────────┼─────────► Console API (Go)
                 │   everything else ─┐         │           accounts, cookie sessions, projects,
                 └────────────────────┼─────────┘           audit, Turnstile check, limits
                                      ▼                              │
                            nginx: the app's static files            ▼
                            + /config.json (public settings)     PostgreSQL
```

- **Same origin.** The browser calls `/console/v1` on the host it is on: no CORS, and the session cookie stays first
  party.
- **The session is an `HttpOnly` cookie** set by the server at sign in (`__Host-mp_session`, `Secure`,
  `SameSite=Strict`). No script on the page can read it, so the apps never hold a token. The server also requires an
  allowed `Origin` and a JSON body on every request that changes something.
- **Two apps, two sessions.** A sign in on the admin app's host gives an *admin* session, and only to platform
  administrators. A portal session of an administrator cannot use the admin endpoints.
- **Static files.** The portal's public pages (landing, docs, legal) are rendered at build time for search engines;
  the signed-in area runs in the browser. The admin app is a single page app. Both are served by nginx.

## Repository layout

```
apps/
  portal/                     Nuxt app (sources in app/)
    app/pages/                routes: index, docs/[...slug], terms, privacy, login, register, forgot-password,
                              reset-password, verify-email, app/ (signed-in: projects, projects/[id], account)
    app/layouts/              default (public pages), dashboard (signed-in area: side navigation, snackbars)
    app/components/           AppBrand, FormField, AppDialog, PasswordConfirmDialog, SettingsSection/Row,
                              ToggleSwitch, CopyButton, TurnstileWidget, ProjectStatus, ...
    app/stores/session.ts     who is signed in (Pinia); asks GET /me
    app/middleware/           auth (signed-in pages), guest (sign in and sign up)
    app/utils/                api (Console API client), form (Zod forms), schemas, safe-next, format
    app/error.vue             the error page (Nuxt's own breaks the CSP)
    content/docs/, legal/     Markdown pages (Nuxt Content)
    public/                   config.json for local development, theme-init.js, favicon
  admin/                      Vite + Vue + Quasar SPA (sources in src/)
    src/pages/                Login, Overview, Accounts, Account, Projects, Project, Audit, NotFound
    src/layouts/MainLayout    top bar with search, side navigation, account menu
    src/components/           TrendChart (Chart.js), StatCard, SectionCard, StatusChip, PageTitle, UserAvatar
    src/stores/session.ts     the administrator signed in
    src/router.ts             routes; every page but sign in needs a session
packages/
  console-client/             typed Console API client, generated from spec/console.yaml; format helpers
  theme/                      the Marpokat theme: tokens CSS, fonts, Quasar mapping, logo, avatar, light/dark
docker/
  nginx/                      nginx.conf, headers.conf, portal.conf, admin.conf
  csp.mjs                     writes the Content-Security-Policy from the built files
Dockerfile                    stages: deps → test | build-portal → portal | build-admin → admin
Jenkinsfile                   checks, two images, GitOps update
```

## Inside the portal

**Rendering.** `nuxt generate` writes HTML for the public pages and `200.html`, the page that boots the app in the
browser. `routeRules` keep the signed-in area (`/app/**`) and the e-mail links (`/verify-email`, `/reset-password`,
which carry a token in the query) out of the build-time rendering. nginx serves `200.html` for `/app/**`.

**Data.** One flow everywhere:

```
page ── useApi() ── openapi-fetch (typed from the spec) ── /console/v1 ── server
  │                        │
  │                 unwrap(): the data, or a ConsoleError {status, code, fields, retryAfterMs}
  │
  ├── reading: TanStack Query (useQuery, cached and refreshed)
  └── writing: useForm (Zod in the browser, then the API; its field errors land on the fields)
```

- `useApi()` is the client of the page. When the server answers 401 (the session ended elsewhere), the session store
  forgets the account and the dashboard goes back to sign in.
- `useForm(schema, initial, { fields, codes })` checks the values with Zod before sending (comfort only: the server
  decides), sends one request at a time, and maps API errors onto fields (`wrong_password` → the password field).
- `errorMessage(e)` is what a person reads, rate limits included ("Try again in 2 minutes").

**Signed-in pages.** `middleware/auth` loads the session (`GET /me`) and sends a visitor without one to
`/login?next=...`; `safeNext` only allows a path of the signed-in area back. Sensitive actions (rotate the secret,
push credentials, switch off, delete) ask the password again in a dialog; the server checks it.

**Projects.** What can change: the name and what apps may do (switches). What cannot: the API key and the project id.
The secret is never shown again, only rotated (the new one is shown once). Deleting asks for the project's name and
the password; the project is switched off at once, removed for good after a grace period, and can be restored until
then.

**Docs and legal pages** are Markdown in `content/`, rendered by Nuxt Content at build time.

## Inside the admin app

A Quasar single page app on the same Console API, with an admin session.

| Page | Shows | Actions |
| --- | --- | --- |
| Overview | totals with period deltas; messages per day, people sending messages, growth; busiest projects (7/30/90 days, UTC) | |
| Accounts | server-side search, cursor paging | |
| Account | profile, projects, sessions, recent activity | disable / enable, sign out everywhere |
| Projects | search, status filter (active, off, being deleted) | |
| Project | usage, owner, keys, push status | switch on / off |
| Audit log | every account's security events | filter by action or account, load more |

Charts use Chart.js: it draws on a canvas (nothing for the CSP to refuse), and its colours are read from the theme
tokens, again when the mode changes.

## Shared packages

- **`@marpokat/console-client`**: `createConsoleClient`, `unwrap`, `ConsoleError`, `errorMessage`, the schema types
  (`src/schema.d.ts`, generated: never edited by hand), and `@marpokat/console-client/format` (relative time, dates,
  user agents in words, audit actions in words).
- **`@marpokat/theme`**: `marpokat-theme.css` (the theme as specified, not edited), `fonts.css`, `quasar.css`
  (Quasar's brand colours mapped to the tokens), `MpLogo.vue`, avatar and light/dark helpers, and a WCAG contrast test
  of every text pair of the theme in both modes.

## Design

The look is the Marpokat theme (the avocado), in a Workspace-like layout: a quiet top bar, side navigation, pages made
of sections of setting rows, prominent numbers, dialogs for sensitive actions, short messages at the bottom.

- Colours come only from the `--mp-*` tokens (Tailwind: `bg-mp-surface`, `text-mp-soft`, ...; Quasar: `--q-*` mapped
  to them). There is no `dark:` rule: light and dark follow the tokens. **Light is the default**, whatever the system
  prefers; dark only when someone presses the toggle (remembered; `/theme-init.js` applies it before the first paint).
- No `style=""` attributes anywhere (the CSP refuses them): sizes and spacing are classes.

## Run it

Node 24 (`.nvmrc`) and pnpm (`corepack enable`):

```bash
pnpm install
pnpm dev:portal   # http://localhost:3000
pnpm dev:admin    # http://localhost:9000
```

Both dev servers proxy `/console/v1` to a Marpokat server on `localhost:8081`. In the marpokat repo (`server/`,
after `make deps-up` and `marpokat migrate up`):

```bash
CONSOLE_ADDR=:8081 CONSOLE_BASE_URL=http://localhost:3000 CONSOLE_ADMIN_ORIGINS=http://localhost:9000 \
  MAIL_DRIVER=log marpokat api
```

E-mails are then printed in the server's log, links included. Make an administrator with
`marpokat account promote --email you@example.com`, then sign in on the admin app.

## Checks

```bash
pnpm check        # eslint (no warnings allowed), prettier, vue-tsc / nuxt typecheck, vitest
```

CI runs the same in the `test` image: `docker build --target test -t marpokat-web-test . && docker run --rm marpokat-web-test`.

When the Console API changes in the marpokat repo: `pnpm --filter @marpokat/console-client sync-spec` (copies
`../marpokat/spec/console.yaml`), then `pnpm gen:api`, then fix what the type checks point at.

## Build and serve

```bash
docker build --target portal -t marpokat-portal .
docker build --target admin -t marpokat-admin .
docker run --rm --read-only --tmpfs /tmp --user 10001 --cap-drop ALL -p 8080:8080 marpokat-portal
```

- nginx on port 8080 as user 10001, read-only filesystem (only `/tmp` is written), `/healthz` for the probes.
- Portal: the built pages, `200.html` for `/app/**`, `404.html` otherwise. Admin: `index.html` for every route.
- Pages are `no-cache`, `config.json` is `no-store`, hashed assets are cached for a year.

## Security

- **Content-Security-Policy without `unsafe-inline`.** The few inline scripts and styles Nuxt writes are allowed by
  their SHA-256, computed by `docker/csp.mjs` from the built files when the image is made; the build fails if a page
  has a `style=""` attribute. The portal also allows Cloudflare Turnstile (script and frame) and `'wasm-unsafe-eval'`
  (Nuxt Content's SQLite in the browser).
- `frame-ancestors 'none'`, `nosniff`, `Referrer-Policy: same-origin`, HSTS, COOP and a Permissions-Policy on every
  answer (`docker/nginx/headers.conf`).
- The apps never see a session token or a project secret after the moment it is shown. `?next=` after sign in only
  leads to a page of the same app.
- Validation in the browser is for comfort; the server decides everything.

## Settings

Everything that differs between deployments is a **public** setting in `/config.json`, read when the app starts. The
image ships a local default (`apps/*/public/config.json`); a deployment mounts its own over it (a ConfigMap), so one
image runs everywhere. Never put a secret there: anyone can read it.

| App | Key | What |
| --- | --- | --- |
| portal | `environment` | a label for the deployment |
| portal | `chatApiUrl` | the chat API address shown on project pages |
| portal | `adminUrl` | where the admin app is (a link for administrators) |
| portal | `turnstileSiteKey` | the public key of the robot check (empty: no widget) |
| admin | `environment` | a label for the deployment |
| admin | `portalUrl` | where the portal is |

## Deployment

The `Jenkinsfile` runs the checks, builds the `portal` and `admin` images, pushes them to the container registry and
writes their tag into the GitOps repository; Argo CD applies the development environment. Production is promoted by
pull request. The manifests (two Deployments, the ingress with its `/console/v1` path, the `config.json` ConfigMaps)
and the setup steps of each environment live in the GitOps repository.

## Conventions

- A rule belongs to the server. If the browser needs to know it (a limit, a format), it repeats it for comfort only.
- Talk to the API through the generated client; when the spec changes, regenerate and let the types find the work.
- Colours from tokens, spacing and sizes from classes, no inline styles.
- No host names, addresses or credentials in code or docs: they are settings.
