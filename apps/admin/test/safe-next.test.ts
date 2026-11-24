import { describe, expect, it } from 'vitest'
import { safeNext } from '../src/safe-next'

describe('safeNext', () => {
  it('keeps a path of this app', () => {
    expect(safeNext('/accounts')).toBe('/accounts')
    expect(safeNext('/projects?x=1')).toBe('/projects?x=1')
  })
  it('never sends anyone to another site', () => {
    for (const bad of [
      'https://evil.test',
      '//evil.test',
      '/\\evil.test',
      'javascript:alert(1)',
      undefined,
      42,
      ['/a'],
    ])
      expect(safeNext(bad)).toBe('/')
  })
})
