/**
 * The public settings of this deployment, read from /config.json at start (a ConfigMap in the cluster, so one build
 * runs on dev and prod). Never holds a secret: anyone can read the file.
 */
export interface SiteConfig {
  environment: string
  chatApiUrl: string
  adminUrl: string
  turnstileSiteKey: string
}

const fallback: SiteConfig = { environment: 'unknown', chatApiUrl: '', adminUrl: '', turnstileSiteKey: '' }
let loading: Promise<SiteConfig> | undefined

export function useSiteConfig() {
  const config = useState<SiteConfig | null>('site-config', () => null)

  function load(): Promise<SiteConfig> {
    if (config.value) return Promise.resolve(config.value)
    if (import.meta.server) return Promise.resolve(fallback)
    loading ??= fetch('/config.json', { cache: 'no-store' })
      .then((r) => (r.ok ? r.json() : {}))
      .catch(() => ({}))
      .then((raw: Partial<SiteConfig>) => (config.value = { ...fallback, ...raw }))
    return loading
  }

  return { config, load }
}
