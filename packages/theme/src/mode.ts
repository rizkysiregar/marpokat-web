/**
 * Light or dark. Until someone chooses, the system decides (prefers-color-scheme) and nothing is stored. A choice is
 * stored under `mp-theme` and set as data-theme on <html>; /theme-init.js applies it before the first paint.
 */
export type ThemeMode = 'light' | 'dark'

const KEY = 'mp-theme'

export function getThemeMode(): ThemeMode {
  const set = document.documentElement.getAttribute('data-theme')
  if (set === 'light' || set === 'dark') return set
  return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export function setThemeMode(mode: ThemeMode): void {
  document.documentElement.setAttribute('data-theme', mode)
  try {
    localStorage.setItem(KEY, mode)
  } catch {
    // storage blocked: the choice lasts until the page is left
  }
}

export function toggleThemeMode(): ThemeMode {
  const next: ThemeMode = getThemeMode() === 'dark' ? 'light' : 'dark'
  setThemeMode(next)
  return next
}
