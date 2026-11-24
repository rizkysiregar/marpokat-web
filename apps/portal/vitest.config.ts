import { defineConfig } from 'vitest/config'

// Unit tests of plain TypeScript (forms, schemas, redirects). Pages are checked by `nuxt typecheck` and the build.
export default defineConfig({
  test: { include: ['test/**/*.test.ts'], environment: 'node' },
})
