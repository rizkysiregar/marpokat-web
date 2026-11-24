/// <reference types="vitest/config" />
import { fileURLToPath, URL } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { quasar, transformAssetUrls } from '@quasar/vite-plugin'
import { defineConfig } from 'vite'

// The admin app is static files. Data and rules are in the Console API, which the ingress serves on this same host at
// /console/v1 (marpokat PLAN D69); `pnpm dev` proxies it to a local server (CONSOLE_ADMIN_ORIGINS=http://localhost:9000).
export default defineConfig({
  plugins: [vue({ template: { transformAssetUrls } }), quasar({ sassVariables: false })],
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  server: {
    port: 9000,
    strictPort: true,
    proxy: { '/console/v1': { target: 'http://localhost:8081' } },
  },
  build: { sourcemap: false },
  test: { environment: 'happy-dom' },
})
