import { computed } from 'vue'
import { useQuasar } from 'quasar'

/**
 * The theme's colours as values, for what cannot read CSS variables itself (the charts draw on a canvas). Recomputed
 * when light/dark changes, so a chart follows the mode like the rest of the page.
 */
export function useTokens() {
  const $q = useQuasar()
  return computed(() => {
    void $q.dark.isActive // dependency: re-read after a switch
    const css = getComputedStyle(document.documentElement)
    const v = (name: string) => css.getPropertyValue(`--mp-${name}`).trim()
    return {
      primary: v('primary'),
      pit: v('pit'),
      flesh: v('flesh'),
      ink: v('ink'),
      soft: v('ink-soft'),
      line: v('line'),
      surface: v('surface'),
      success: v('success'),
      fontBody: v('font-body'),
    }
  })
}
