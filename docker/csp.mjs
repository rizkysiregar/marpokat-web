// Writes the Content-Security-Policy of an app as an nginx `add_header` line, from its built files.
//
//   node docker/csp.mjs <portal|admin> <dir with the built html>
//
// No 'unsafe-inline': the few inline <script> and <style> elements the build makes (Nuxt's config and import map, a
// Markdown style) are allowed by their SHA-256, computed here from the files that will be served. A new build gives new
// hashes, so the policy is made with every image, never by hand.
import { createHash } from 'node:crypto'
import { readdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'

const [app, dir] = process.argv.slice(2)
if (!['portal', 'admin'].includes(app) || !dir) {
  console.error('usage: node docker/csp.mjs <portal|admin> <dir>')
  process.exit(2)
}

function* htmlFiles(d) {
  for (const e of readdirSync(d, { withFileTypes: true })) {
    const p = join(d, e.name)
    if (e.isDirectory()) yield* htmlFiles(p)
    else if (e.name.endsWith('.html')) yield p
  }
}

const sha = (text) => `'sha256-${createHash('sha256').update(text, 'utf8').digest('base64')}'`
const scripts = new Set()
const styles = new Set()
for (const file of htmlFiles(dir)) {
  const html = readFileSync(file, 'utf8')
  for (const [, attrs, body] of html.matchAll(/<script([^>]*)>([\s\S]*?)<\/script>/g)) {
    if (/\bsrc=/.test(attrs) || /type="application\/(ld\+)?json"/.test(attrs) || body === '') continue
    scripts.add(sha(body))
  }
  for (const [, body] of html.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)) styles.add(sha(body))
  if (/\sstyle="/.test(html)) {
    console.error(`${file} has a style="" attribute, which the policy refuses: use a class`)
    process.exit(1)
  }
}

// The Turnstile widget (portal: sign up, password reset) is a script and a frame from Cloudflare. Nuxt Content may
// query the docs in the browser with SQLite compiled to WebAssembly, which needs 'wasm-unsafe-eval' (WebAssembly only,
// not JavaScript eval).
const turnstile = app === 'portal' ? ' https://challenges.cloudflare.com' : ''
const wasm = app === 'portal' ? " 'wasm-unsafe-eval'" : ''
const policy = [
  "default-src 'self'",
  `script-src 'self'${wasm}${[...scripts].map((h) => ' ' + h).join('')}${turnstile}`,
  `style-src 'self'${[...styles].map((h) => ' ' + h).join('')}`,
  "img-src 'self' data:",
  "font-src 'self'",
  "connect-src 'self'",
  `frame-src${turnstile || " 'none'"}`,
  "object-src 'none'",
  "base-uri 'self'",
  "form-action 'self'",
  "frame-ancestors 'none'",
].join('; ')

process.stdout.write(
  `# made by docker/csp.mjs at build time: ${scripts.size} inline script(s), ${styles.size} inline style(s)\n`,
)
process.stdout.write(`add_header Content-Security-Policy "${policy}" always;\n`)
