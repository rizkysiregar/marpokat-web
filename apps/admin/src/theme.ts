import { Dark } from 'quasar'
import { getThemeMode, toggleThemeMode } from '@marpokat/theme'

/**
 * The colours come from the Marpokat tokens (light and dark, see @marpokat/theme/quasar.css); Quasar's own dark mode
 * only has to agree with them, for the parts it draws itself.
 */
export function syncQuasarDark() {
  // light by default; the system's preference does not matter, only the person's choice (theme-init.js)
  Dark.set(getThemeMode() === 'dark')
}

export function toggleDark() {
  Dark.set(toggleThemeMode() === 'dark')
}
