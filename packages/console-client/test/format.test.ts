import { describe, expect, it } from 'vitest'
import { auditIsWarning, auditLabel, describeUserAgent, relativeTime, shortDate } from '../src/format'

describe('format', () => {
  const now = new Date('2026-11-24T12:00:00Z')
  it('says how long ago', () => {
    expect(relativeTime('2026-11-24T11:59:30Z', now)).toBe('just now')
    expect(relativeTime('2026-11-24T11:55:00Z', now)).toBe('5 minutes ago')
    expect(relativeTime('2026-11-23T12:00:00Z', now)).toBe('yesterday')
    expect(relativeTime('2026-10-24T12:00:00Z', now)).toBe('last month')
    expect(relativeTime('not a date', now)).toBe('')
  })
  it('writes a short date', () => {
    expect(shortDate('2026-11-24T12:00:00Z')).toBe('24 Nov 2026')
  })
  it('names a browser and its system', () => {
    expect(
      describeUserAgent(
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Safari/537.36',
      ),
    ).toBe('Chrome on macOS')
    expect(
      describeUserAgent(
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1',
      ),
    ).toBe('Safari on iOS')
    expect(describeUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edg/141.0')).toBe('Edge on Windows')
    expect(describeUserAgent('curl/8.7.1')).toBe('A script')
    expect(describeUserAgent('')).toBe('Unknown device')
  })
  it('puts audit events in words and flags the suspicious ones', () => {
    expect(auditLabel('secret_rotated')).toBe('Rotated an API secret')
    expect(auditLabel('something_new')).toBe('something new')
    expect(auditIsWarning('login_failed')).toBe(true)
    expect(auditIsWarning('login')).toBe(false)
  })
})

describe('labels and commands', () => {
  it('names the project labels', async () => {
    const { environmentName, environmentOptions } = await import('../src/format')
    expect(environmentName('staging')).toBe('Staging')
    expect(environmentName(null)).toBe('')
    expect(environmentName('')).toBe('')
    expect(environmentOptions.map((o) => o.value)).toEqual(['', 'development', 'staging', 'production'])
  })
  it('writes the demote command', async () => {
    const { demoteCommand } = await import('../src/format')
    expect(demoteCommand('a@b.co', 'marpokat')).toBe(
      'kubectl -n marpokat exec deploy/marpokat-api -- marpokat account demote --email a@b.co',
    )
    expect(demoteCommand('a@b.co')).toContain('-n <namespace>')
  })
})
