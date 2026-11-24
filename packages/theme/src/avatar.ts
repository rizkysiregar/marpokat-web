/** The initials of a name for the avatar drop: first and last word, upper case. */
export function initials(name: string): string {
  const words = name.trim().split(/\s+/).filter(Boolean)
  if (words.length === 0) return '?'
  const first = [...words[0]!][0] ?? ''
  const last = words.length > 1 ? ([...words[words.length - 1]!][0] ?? '') : ''
  return (first + last).toUpperCase()
}

/** One of the five avatar tones, chosen from the name so that a person always gets the same one. */
export function avatarTone(name: string): 1 | 2 | 3 | 4 | 5 {
  let h = 0
  for (const ch of name.toLowerCase()) h = (Math.imul(h, 31) + ch.codePointAt(0)!) | 0
  return ((Math.abs(h) % 5) + 1) as 1 | 2 | 3 | 4 | 5
}
