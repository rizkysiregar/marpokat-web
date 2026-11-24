import { describe, expect, it } from 'vitest'
import { avatarTone, initials } from '../src/avatar'

describe('avatar', () => {
  it('takes the first letters of the first and last word', () => {
    expect(initials('Sari Wulandari')).toBe('SW')
    expect(initials('  ani  ')).toBe('A')
    expect(initials('Rizky Ananda Siregar')).toBe('RS')
    expect(initials('')).toBe('?')
    expect(initials('Élodie Ñúñez')).toBe('ÉÑ')
  })

  it('gives a name the same tone every time, in 1..5', () => {
    expect(avatarTone('Sari')).toBe(avatarTone('sari'))
    for (const n of ['a', 'b', 'Sari Wulandari', 'x'.repeat(500)]) expect([1, 2, 3, 4, 5]).toContain(avatarTone(n))
  })
})
