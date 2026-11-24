import { describe, expect, it } from 'vitest'
import { safeNext } from '../app/utils/safe-next'

describe('safeNext', () => {
  it('goes back to a page of the signed-in area', () => {
    expect(safeNext('/app')).toBe('/app')
    expect(safeNext('/app/projects/new')).toBe('/app/projects/new')
  })
  it('never leaves the signed-in area of this site', () => {
    for (const bad of ['https://evil.test', '//evil.test', '/app\\..\\x', '/docs', '/\\evil.test', undefined, ['/app']])
      expect(safeNext(bad)).toBe('/app')
  })
})
