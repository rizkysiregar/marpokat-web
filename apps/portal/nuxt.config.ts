import tailwindcss from '@tailwindcss/vite'

// The portal is static files (`nuxt generate`): the public pages (landing, docs, legal) are rendered at build time for
// search engines, the signed-in area (/app) runs in the browser only. There is no server of our own: data and rules
// are in the Console API, which the ingress serves on this same host at /console/v1 (marpokat PLAN D68, D69).
export default defineNuxtConfig({
  compatibilityDate: '2026-11-01',
  devtools: { enabled: false },
  telemetry: false,
  modules: ['@nuxt/content', '@pinia/nuxt'],
  css: ['~/assets/css/main.css'],
  vite: {
    plugins: [tailwindcss()],
  },
  app: {
    head: {
      htmlAttrs: { lang: 'en' },
      meta: [
        { name: 'theme-color', content: '#f4f7e8', media: '(prefers-color-scheme: light)' },
        { name: 'theme-color', content: '#0e1811', media: '(prefers-color-scheme: dark)' },
      ],
      link: [{ rel: 'icon', href: '/favicon.svg', type: 'image/svg+xml' }],
      // before anything is painted: the light/dark choice of this person, if any (an external file: no inline script)
      script: [{ src: '/theme-init.js' }],
    },
  },
  routeRules: {
    // the signed-in area is never rendered at build time: it is the SPA fallback (200.html) served by nginx
    '/app/**': { ssr: false },
    // the links in e-mails carry a token in the query: rendered in the browser, never at build time
    '/verify-email': { ssr: false },
    '/reset-password': { ssr: false },
  },
  nitro: {
    prerender: {
      crawlLinks: true,
      routes: ['/', '/docs', '/terms', '/privacy', '/login', '/register', '/forgot-password'],
      ignore: ['/app', '/console'],
    },
    // `pnpm dev`: the Console API of a local server (marpokat: CONSOLE_ADDR=:8081, CONSOLE_BASE_URL=http://localhost:3000)
    devProxy: {
      '/console/v1': { target: 'http://localhost:8081/console/v1' },
    },
  },
  content: {
    experimental: { sqliteConnector: 'native' },
    build: { markdown: { highlight: false } },
  },
  typescript: { strict: true },
})
