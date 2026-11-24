/**
 * The Marpokat Console API as the web apps use it (spec/console.yaml). The browser calls it on the app's own origin
 * (/console/v1, routed to the server by the ingress); the session is an HttpOnly cookie the server sets, so this code
 * never sees or stores a token. Every request that changes something carries Origin by itself (the browser adds it).
 */
import createClient, { type Client, type Middleware } from 'openapi-fetch'
import type { components, paths } from './schema'

export type { components, paths } from './schema'
export type Schemas = components['schemas']
export type Account = Schemas['Account']
export type Session = Schemas['Session']
export type SessionInfo = Schemas['SessionInfo']
export type AuditEvent = Schemas['AuditEvent']
export type Project = Schemas['Project']
export type ProjectWithSecret = Schemas['ProjectWithSecret']
export type ProjectDetail = Schemas['ProjectDetail']
export type PushStatus = Schemas['PushStatus']
export type AdminProject = Schemas['AdminProject']

export type ConsoleClient = Client<paths>

/** A failure the API answered with (`{ error: { code, message, details } }`), or a network failure (status 0). */
export class ConsoleError extends Error {
  readonly status: number
  readonly code: string
  readonly details: Record<string, unknown>

  constructor(status: number, code: string, message: string, details: Record<string, unknown> = {}) {
    super(message)
    this.name = 'ConsoleError'
    this.status = status
    this.code = code
    this.details = details
  }

  /** Per field messages of `validation_failed`, keyed by the JSON field name. */
  get fields(): Record<string, string> {
    const f = this.details['fields']
    return f && typeof f === 'object' ? (f as Record<string, string>) : {}
  }

  /** How long to wait after `rate_limited`, in milliseconds. */
  get retryAfterMs(): number | undefined {
    const ms = this.details['retry_after_ms']
    return typeof ms === 'number' ? ms : undefined
  }
}

export interface ConsoleClientOptions {
  /** Where the API is. The default is the app's own origin, which is how it is deployed. */
  baseUrl?: string
  /** Called when the API says there is no valid session (401), for example to go to the sign in page. */
  onUnauthenticated?: (path: string) => void
  fetch?: typeof globalThis.fetch
}

export function createConsoleClient(options: ConsoleClientOptions = {}): ConsoleClient {
  const client = createClient<paths>({
    baseUrl: options.baseUrl ?? '/console/v1',
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
    ...(options.fetch ? { fetch: options.fetch } : {}),
  })
  if (options.onUnauthenticated) {
    const notify = options.onUnauthenticated
    const watch: Middleware = {
      onResponse({ response, schemaPath }) {
        if (response.status === 401 && !schemaPath.startsWith('/auth/login')) notify(schemaPath)
      },
    }
    client.use(watch)
  }
  return client
}

type Answer<T> = { data?: T; error?: unknown; response: Response }

/**
 * Waits for a call and returns its data, or throws a ConsoleError: `await unwrap(api.GET('/me'))`. A 204 gives
 * `undefined`.
 */
export async function unwrap<T>(call: Promise<Answer<T>>): Promise<T> {
  let answer: Answer<T>
  try {
    answer = await call
  } catch (e) {
    throw new ConsoleError(0, 'network', 'The server could not be reached. Check your connection and try again.', {
      cause: String(e),
    })
  }
  if (answer.response.ok) return answer.data as T
  throw toConsoleError(answer.response.status, answer.error)
}

export function toConsoleError(status: number, body: unknown): ConsoleError {
  const e = (body as { error?: { code?: unknown; message?: unknown; details?: unknown } } | undefined)?.error
  if (e && typeof e.code === 'string' && typeof e.message === 'string') {
    const details = e.details && typeof e.details === 'object' ? (e.details as Record<string, unknown>) : {}
    return new ConsoleError(status, e.code, e.message, details)
  }
  return new ConsoleError(status, 'unexpected', 'Something went wrong on our side. Please try again in a moment.')
}

/** The message to show a person for any error thrown by unwrap (or anything else). */
export function errorMessage(e: unknown): string {
  if (e instanceof ConsoleError) {
    if (e.code === 'rate_limited' && e.retryAfterMs) {
      const s = Math.ceil(e.retryAfterMs / 1000)
      return s > 90
        ? `Too many attempts. Try again in ${Math.ceil(s / 60)} minutes.`
        : `Too many attempts. Try again in ${s} seconds.`
    }
    return capitalize(e.message)
  }
  return 'Something went wrong. Please try again.'
}

function capitalize(s: string): string {
  return s.length ? s[0]!.toUpperCase() + s.slice(1) : s
}
