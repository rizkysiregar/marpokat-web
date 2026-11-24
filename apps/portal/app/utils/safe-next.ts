/** Where to go after signing in: only a path of the signed-in area of this site, never another site. */
export function safeNext(next: unknown): string {
  if (typeof next !== 'string') return '/app'
  if (!next.startsWith('/app') || next.startsWith('//') || next.includes('\\')) return '/app'
  return next
}
