/** The public settings of this deployment, from /config.json (a ConfigMap in the cluster). Never a secret. */
export interface AdminConfig {
  environment: string
  portalUrl: string
  /** The Kubernetes namespace of this deployment, to write the CLI commands (demote) out in full. */
  kubernetesNamespace: string
}

const fallback: AdminConfig = { environment: 'unknown', portalUrl: '', kubernetesNamespace: '' }
let loading: Promise<AdminConfig> | undefined

export function loadConfig(): Promise<AdminConfig> {
  loading ??= fetch('/config.json', { cache: 'no-store' })
    .then((r) => (r.ok ? r.json() : {}))
    .catch(() => ({}))
    .then((raw: Partial<AdminConfig>) => ({ ...fallback, ...raw }))
  return loading
}
