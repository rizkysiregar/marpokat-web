# Marpokat web

The websites of [Marpokat](https://github.com/rizkysiregar/marpokat), as two static Vue apps in one pnpm monorepo:

| App | For | Stack | Host (dev) |
| --- | --- | --- | --- |
| `apps/portal` | users: landing, docs, sign up, projects | Nuxt 4 (static, `nuxt generate`), Tailwind 4, Nuxt Content | `app-dev-marpokat.rizkysiregar.my.id` |
| `apps/admin` | internal: accounts, projects, platform totals | Vue 3 + Vite, Quasar | `admin-dev-marpokat.rizkysiregar.my.id` |

**They are frontends only.** No server of their own, no database and no business rules: every account, session,
project and rule lives in the Marpokat server and is reached through the **Console API** (`spec/console.yaml` in the
marpokat repo, decisions D68 to D74 of its `docs/PLAN.md`). The browser calls the API **on the app's own host**: the
ingress sends `/console/v1` to the server and everything else to the app's files. So there is no CORS, and the session
is an `HttpOnly` cookie that the server sets and no script on the page can read.

## Layout

```
apps/
  portal/                 Nuxt app (srcDir app/)
    app/pages/            routes: index, docs/[...slug], login, register, ..., app/ (signed-in area)
    app/layouts/          default (public pages), dashboard (signed-in area)
    app/components/       AppBrand, FormField, TurnstileWidget, ...
    app/stores/session.ts who is signed in (Pinia), asks GET /me
    app/utils/            api (the Console API client), form (Zod forms), schemas, safe-next
    content/              Markdown: docs/ and legal/ (Terms, Privacy: drafts, see the comment in each)
    public/config.json    the deployment's public settings for `pnpm dev` (the cluster mounts its own)
  admin/                  Vite + Quasar SPA
    src/pages/            Login, Stats, Accounts, Projects
    src/layouts/          MainLayout (header, drawer)
    src/stores/session.ts the administrator signed in
packages/
  console-client/         typed client of the Console API: spec/console.yaml -> src/schema.d.ts (generated)
  theme/                  the Marpokat theme (avocado): tokens CSS (unchanged), fonts, Quasar mapping, logo,
                          avatar and light/dark helpers, WCAG contrast test
docker/                   nginx config and the CSP generator used by the Dockerfile
```

Where things belong:

- **A rule** (who may do what, limits, validation that matters): in the Go server, never here. The apps validate
  forms with Zod for comfort only (`app/utils/schemas.ts`); the API has the last word and its field errors are shown
  on the fields (`useForm`).
- **A call to the API**: through `useApi()` (portal) or `api` (admin) and `unwrap()`, which returns the data or throws
  a `ConsoleError` (`status`, `code`, `fields`, `retryAfterMs`); `errorMessage(e)` is what to show a person. Data that
  is shown is loaded with TanStack Query (`useQuery`), changes with `useMutation` or `useForm`.
- **A setting that differs between dev and prod** (an URL, the Turnstile site key): in `config.json`, read at start
  (`useSiteConfig()`, `loadConfig()`). The cluster mounts it from a ConfigMap, so one image runs everywhere. Never a
  secret: anyone can read it.
- **Colours**: only the `--mp-*` tokens of the theme (Tailwind: `bg-mp-surface`, `text-mp-soft`, ...; Quasar's brand
  colours are mapped to them). There is no `dark:` rule anywhere. `marpokat-theme.css` is the theme as specified and is
  not edited; the portal's additions are in `apps/portal/app/assets/css/site.css`.

## Run it

Node 24 (`.nvmrc`) and pnpm (`corepack enable`). Then:

```bash
pnpm install
pnpm dev:portal   # http://localhost:3000
pnpm dev:admin    # http://localhost:9000
```

Both dev servers send `/console/v1` to a Marpokat server on `localhost:8081`. In the marpokat repo
(`server/`, after `make deps-up` and `marpokat migrate up`), start it with:

```bash
CONSOLE_ADDR=:8081 CONSOLE_BASE_URL=http://localhost:3000 CONSOLE_ADMIN_ORIGINS=http://localhost:9000 \
  MAIL_DRIVER=log marpokat api
```

E-mails (confirmation, password reset) are then printed in the server's log, links included. Make an administrator
with `marpokat account promote --email you@example.com` and sign in on the admin app.

## Checks

```bash
pnpm check        # eslint, prettier, type checks (vue-tsc, nuxt typecheck), unit tests (vitest)
```

The same runs in CI: `docker build --target test -t marpokat-web-test . && docker run --rm marpokat-web-test`.

When the Console API changes in the marpokat repo: `pnpm --filter @marpokat/console-client sync-spec` (copies
`../marpokat/spec/console.yaml`) and `pnpm gen:api`, then fix what the type checks point at.

## Images

```bash
docker build --target portal -t marpokat-portal .
docker build --target admin -t marpokat-admin .
docker run --rm --read-only --tmpfs /tmp --user 10001 --cap-drop ALL -p 8080:8080 marpokat-portal
```

nginx serves the built files on 8080 as user 10001 with a read-only filesystem (only `/tmp` is written), `/healthz`
for the probes. The portal serves the pages built at build time and `200.html` (the SPA page) for `/app/**`; the admin
serves `index.html` for every route.

## Security notes

- **Content-Security-Policy without `unsafe-inline`.** The few inline scripts and styles Nuxt writes are allowed by
  their SHA-256, computed by `docker/csp.mjs` from the built files when the image is made (a new build, new hashes).
  The script fails the build if any page has a `style=""` attribute: use a class. The portal also allows Cloudflare
  Turnstile (script and frame) and `'wasm-unsafe-eval'` (Nuxt Content's SQLite in the browser).
- `frame-ancestors 'none'`, `nosniff`, `Referrer-Policy: same-origin`, HSTS, COOP and a Permissions-Policy on every
  answer (`docker/nginx/headers.conf`). Pages are `no-cache`, `config.json` is `no-store`, hashed assets are cached
  for a year.
- The session cookie is set and checked by the server; the apps never see a token. A project's API secret is shown
  once, from memory, on the page that created it.
- After sign in, `?next=` only leads to a page of the same app (`safeNext`).
- The admin app is public like any web site: the server lets only platform administrators sign in there, and only a
  session started there can use the admin endpoints.

## Deployment

Jenkins (`Jenkinsfile`) runs the checks, builds `ghcr.io/rizkysiregar/marpokat-portal` and
`ghcr.io/rizkysiregar/marpokat-admin`, and writes their tag into `homelabs-gitops/apps/marpokat-web-dev`; Argo CD
syncs dev. The manifests and the steps by hand are in that folder's README.
