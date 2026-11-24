/**
 * The theme's spec says the contrast of its pairs was never measured. This measures it (WCAG 2.x) from the tokens in
 * the theme file itself, so that a change of a colour cannot quietly break reading.
 */
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, expect, it } from 'vitest'

const css = readFileSync(fileURLToPath(new URL('../src/marpokat-theme.css', import.meta.url)), 'utf8')

type Tokens = Record<string, string>

function tokens(block: string): Tokens {
  const out: Tokens = {}
  for (const m of block.matchAll(/--mp-([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})/g)) out[m[1]!] = m[2]!.toLowerCase()
  return out
}

function mode(name: 'light' | 'dark'): Tokens {
  const pattern = name === 'light' ? /^:root\s*\{([\s\S]*?)^\}/m : /^:root\[data-theme="dark"\]\s*\{([\s\S]*?)^\}/m
  const block = css.match(pattern)
  if (!block) throw new Error(`the ${name} block of the theme was not found`)
  return tokens(block[1]!)
}

function luminance(hex: string): number {
  const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255) as [number, number, number]
  const f = (c: number) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)
  return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b)
}

function ratio(a: string, b: string): number {
  const [la, lb] = [luminance(a), luminance(b)]
  return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05)
}

// [text, background, why]. 4.5 is WCAG AA for text; 3 is AA for interface parts such as a focus ring.
const text: [string, string, string][] = [
  ['ink', 'bg', 'body text on the page'],
  ['ink', 'surface', 'body text on cards'],
  ['ink', 'surface-2', 'text on sunken areas'],
  ['ink-soft', 'bg', 'supporting text on the page'],
  ['ink-soft', 'surface', 'supporting text on cards'],
  ['ink-soft', 'surface-2', 'supporting text on sunken areas'],
  ['on-primary', 'primary', 'primary button'],
  ['on-primary', 'primary-hover', 'primary button, hovered'],
  ['on-flesh', 'flesh', 'soft button, chip, badge, summary'],
  ['on-skin', 'skin', 'top bar and code blocks'],
  ['ink-soft', 'flesh', 'supporting text on flesh'],
  ['primary', 'surface', 'links on cards'],
  ['primary', 'bg', 'links on the page'],
  ['success', 'surface', 'success text'],
  ['warn', 'surface', 'warning text'],
  ['danger', 'surface', 'error text on cards'],
  ['danger', 'bg', 'error text on the page'],
  ['surface', 'pit', 'pit badge'],
  ['surface', 'danger', 'danger button and badge'],
]

describe.each(['light', 'dark'] as const)('%s mode', (m) => {
  const t = mode(m)
  const rows: [string, string, string, number][] = [
    ...text.map(([fg, bg, why]) => [fg, bg, why, 4.5] as [string, string, string, number]),
    ['focus', 'bg', 'focus ring on the page', 3],
    ['focus', 'surface', 'focus ring on cards', 3],
    ...[1, 2, 3, 4, 5].map(
      (n) => [`av-${n}-ink`, `av-${n}`, `avatar tone ${n}`, 4.5] as [string, string, string, number],
    ),
  ]
  it.each(rows)('%s on %s (%s) reaches %s:1', (fg, bg, _why, minimum) => {
    expect(t[fg], `token ${fg}`).toBeDefined()
    expect(t[bg], `token ${bg}`).toBeDefined()
    expect(ratio(t[fg]!, t[bg]!)).toBeGreaterThanOrEqual(minimum)
  })
})

describe('the dark colours', () => {
  it('are the same for the system setting and for data-theme="dark"', () => {
    const media = css.match(
      /@media \(prefers-color-scheme: dark\) \{\s*:root:not\(\[data-theme="light"\]\) \{([\s\S]*?)\n {2}\}\n\}/,
    )
    expect(media, 'the system dark block').not.toBeNull()
    expect(tokens(media![1]!)).toEqual(mode('dark'))
  })

  it('cover every light token', () => {
    const dark = mode('dark')
    expect(Object.keys(mode('light')).filter((k) => !(k in dark))).toEqual([])
  })
})
