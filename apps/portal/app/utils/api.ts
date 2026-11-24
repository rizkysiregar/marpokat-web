import { createConsoleClient, type ConsoleClient } from '@marpokat/console-client'

let client: ConsoleClient | undefined

/** The Console API client of this page (same origin, /console/v1). Browser only: nothing is fetched at build time. */
export function useApi(): ConsoleClient {
  client ??= createConsoleClient({
    // the session ended elsewhere (sign out, password change, admin): forget it here; the page decides where to go
    onUnauthenticated: () => useSessionStore().forget(),
  })
  return client
}
