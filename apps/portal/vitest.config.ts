import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

// Unit tests of plain TypeScript (forms, schemas, redirects) and of the few components with logic of their own (a
// component test sets `// @vitest-environment happy-dom`). Pages are checked by `nuxt typecheck` and the build.
export default defineConfig({
  plugins: [vue()],
  test: { include: ['test/**/*.test.ts'], environment: 'node' },
})
