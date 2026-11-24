import { Dark } from 'quasar'
import { getThemeMode, toggleThemeMode } from '@marpokat/theme'

/**
 * The colours come from the Marpokat tokens (light and dark, see @marpokat/theme/quasar.css); Quasar's own dark mode
 * only has to agree with them, for the parts it draws itself.
 */
export function syncQuasarDark() {
  Dark.set(getThemeMode() === 'dark')
  window
    .matchMedia('(prefers-color-scheme: dark)')
    .addEventListener('change', () => Dark.set(getThemeMode() === 'dark'))
}

export function toggleDark() {
  Dark.set(toggleThemeMode() === 'dark')
}
