import { createConsoleClient } from '@marpokat/console-client'
import { useSessionStore } from './stores/session'

/**
 * The Console API on this host (/console/v1). Signing in here gives an admin session (the server knows this app by its
 * origin, CONSOLE_ADMIN_ORIGINS) and only works for platform administrators.
 */
export const api = createConsoleClient({
  onUnauthenticated: () => useSessionStore().forget(),
})
