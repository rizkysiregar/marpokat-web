// One lint setup for the whole repo: JavaScript, TypeScript and Vue. Formatting is Prettier's job (eslint-config-prettier
// switches off the rules that would fight it).
import js from '@eslint/js'
import prettier from 'eslint-config-prettier'
import vue from 'eslint-plugin-vue'
import globals from 'globals'
import tseslint from 'typescript-eslint'

export default tseslint.config(
  {
    ignores: ['**/node_modules', '**/dist', '**/.output', '**/.nuxt', '**/.data', '**/coverage', '**/schema.d.ts'],
  },
  js.configs.recommended,
  ...tseslint.configs.recommended,
  ...vue.configs['flat/recommended'],
  {
    files: ['**/*.vue'],
    languageOptions: { parserOptions: { parser: tseslint.parser } },
  },
  {
    // TypeScript knows what is defined (Nuxt's auto-imports included); the core rule does not
    files: ['**/*.ts', '**/*.vue'],
    rules: { 'no-undef': 'off' },
  },
  {
    languageOptions: { globals: { ...globals.browser, ...globals.node } },
    rules: {
      // Nuxt pages and layouts are named by their file (index.vue, [...slug].vue)
      'vue/multi-word-component-names': 'off',
      // optional props typed with TypeScript are undefined when absent, which is what the components expect
      'vue/require-default-prop': 'off',
      '@typescript-eslint/no-unused-vars': ['error', { argsIgnorePattern: '^_', varsIgnorePattern: '^_' }],
    },
  },
  {
    // the theme's bootstrap script runs before anything else, as a classic script
    files: ['**/theme-init.js'],
    languageOptions: { sourceType: 'script' },
    rules: { 'no-var': 'off', '@typescript-eslint/no-unused-vars': 'off' },
  },
  prettier,
)
