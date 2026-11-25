import { readFileSync } from 'node:fs'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { getThemeMode, setThemeMode, toggleThemeMode } from '../src/mode'

// A <html> element, a localStorage and a system that prefers dark: the system must never decide.
function browser(stored: string | null, storageBlocked = false) {
  const attrs: Record<string, string> = {}
  const html = {
    getAttribute: (k: string) => attrs[k] ?? null,
    setAttribute: (k: string, v: string) => void (attrs[k] = v),
  }
  const store: Record<string, string> = stored === null ? {} : { 'mp-theme': stored }
  const localStorage = {
    getItem: (k: string) => {
      if (storageBlocked) throw new Error('blocked')
      return store[k] ?? null
    },
    setItem: (k: string, v: string) => {
      if (storageBlocked) throw new Error('blocked')
      store[k] = v
    },
  }
  vi.stubGlobal('document', { documentElement: html })
  vi.stubGlobal('localStorage', localStorage)
  vi.stubGlobal('window', { matchMedia: () => ({ matches: true }) }) // the system prefers dark
  return { attrs, store }
}

/** Runs theme-init.js as the browser does, before the first paint. */
function runInit() {
  const src = readFileSync(new URL('../theme-init.js', import.meta.url), 'utf8')
  new Function(src)()
}

afterEach(() => vi.unstubAllGlobals())

describe('light by default', () => {
  it('is light with no choice, even when the system prefers dark', () => {
    const { attrs } = browser(null)
    runInit()
    expect(attrs['data-theme']).toBe('light')
    expect(getThemeMode()).toBe('light')
  })

  it('keeps a chosen dark mode', () => {
    const { attrs } = browser('dark')
    runInit()
    expect(attrs['data-theme']).toBe('dark')
    expect(getThemeMode()).toBe('dark')
  })

  it('is light when storage is blocked or holds something else', () => {
    browser(null, true)
    runInit()
    expect(getThemeMode()).toBe('light')
    const { attrs } = browser('purple')
    runInit()
    expect(attrs['data-theme']).toBe('light')
  })

  it('is light when no attribute is set at all (the script did not run)', () => {
    browser(null)
    expect(getThemeMode()).toBe('light')
  })

  it('remembers what the toggle chooses', () => {
    const { attrs, store } = browser(null)
    runInit()
    expect(toggleThemeMode()).toBe('dark')
    expect(attrs['data-theme']).toBe('dark')
    expect(store['mp-theme']).toBe('dark')
    setThemeMode('light')
    expect(store['mp-theme']).toBe('light')
  })
})
