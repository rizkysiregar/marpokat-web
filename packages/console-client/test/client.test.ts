import { describe, expect, it, vi } from 'vitest'
import { ConsoleError, createConsoleClient, errorMessage, unwrap } from '../src'

function answer(status: number, body?: unknown, headers: Record<string, string> = {}) {
  return vi.fn(async (input: RequestInfo | URL) => {
    const req = input as Request
    answer.last = req
    return new Response(body === undefined ? null : JSON.stringify(body), {
      status,
      headers: { 'Content-Type': 'application/json', ...headers },
    })
  })
}
answer.last = undefined as Request | undefined

describe('console client', () => {
  it('calls the API on the same origin with the cookie and returns the data', async () => {
    const fetch = answer(200, { id: 'a', email: 'ani@example.com' })
    const api = createConsoleClient({ baseUrl: 'https://portal.test/console/v1', fetch })
    const me = await unwrap(api.GET('/me'))
    expect(me.email).toBe('ani@example.com')
    expect(answer.last!.url).toBe('https://portal.test/console/v1/me')
    expect(answer.last!.credentials).toBe('same-origin')
  })

  it('sends JSON bodies and gives undefined for 204', async () => {
    const fetch = answer(204)
    const api = createConsoleClient({ baseUrl: 'https://portal.test/console/v1', fetch })
    await expect(
      unwrap(api.POST('/auth/forgot-password', { body: { email: 'a@b.co', turnstile_token: 't' } })),
    ).resolves.toBeUndefined()
    expect(answer.last!.headers.get('Content-Type')).toBe('application/json')
    expect(await answer.last!.json()).toEqual({ email: 'a@b.co', turnstile_token: 't' })
  })

  it('turns the error body into a ConsoleError with fields and retry time', async () => {
    const api = createConsoleClient({
      baseUrl: 'https://portal.test/console/v1',
      fetch: answer(400, {
        error: {
          code: 'validation_failed',
          message: 'invalid',
          details: { fields: { email: 'is not an e-mail address' } },
        },
      }),
    })
    const e = await unwrap(api.POST('/auth/register', { body: { email: 'x', password: 'p', name: 'n' } })).catch(
      (x) => x,
    )
    expect(e).toBeInstanceOf(ConsoleError)
    expect(e.status).toBe(400)
    expect(e.fields).toEqual({ email: 'is not an e-mail address' })

    const limited = createConsoleClient({
      baseUrl: 'https://portal.test/console/v1',
      fetch: answer(429, {
        error: { code: 'rate_limited', message: 'too many attempts', details: { retry_after_ms: 120000 } },
      }),
    })
    const l = await unwrap(limited.POST('/auth/login', { body: { email: 'a', password: 'b' } })).catch((x) => x)
    expect(l.retryAfterMs).toBe(120000)
    expect(errorMessage(l)).toBe('Too many attempts. Try again in 2 minutes.')
  })

  it('reports a body that is not the API error shape, and a network failure, without leaking details', async () => {
    const odd = createConsoleClient({
      baseUrl: 'https://portal.test/console/v1',
      fetch: answer(502, '<html>bad gateway</html>'),
    })
    const e = await unwrap(odd.GET('/me')).catch((x) => x)
    expect([e.status, e.code]).toEqual([502, 'unexpected'])

    const down = createConsoleClient({
      baseUrl: 'https://portal.test/console/v1',
      fetch: vi.fn(async () => {
        throw new TypeError('Failed to fetch')
      }),
    })
    const n = await unwrap(down.GET('/me')).catch((x) => x)
    expect([n.status, n.code]).toEqual([0, 'network'])
    expect(errorMessage(n)).toMatch(/could not be reached/)
  })

  it('says when the session is gone, except for a failed sign in', async () => {
    const onUnauthenticated = vi.fn()
    const fetch = answer(401, { error: { code: 'unauthenticated', message: 'sign in first' } })
    const api = createConsoleClient({ baseUrl: 'https://portal.test/console/v1', fetch, onUnauthenticated })
    await unwrap(api.GET('/projects')).catch(() => {})
    expect(onUnauthenticated).toHaveBeenCalledWith('/projects')
    await unwrap(api.POST('/auth/login', { body: { email: 'a', password: 'b' } })).catch(() => {})
    expect(onUnauthenticated).toHaveBeenCalledTimes(1)
  })
})
