import { errorMessage } from '@marpokat/console-client'

// Pages of the signed-in area: without a session, to the sign in page and back here afterwards.
export default defineNuxtRouteMiddleware(async (to) => {
  if (import.meta.server) return
  const session = useSessionStore()
  try {
    await session.load()
  } catch (e) {
    // not "no session" but the API out of reach or failing: say so instead of pretending the person is signed out
    return abortNavigation(createError({ statusCode: 503, statusMessage: errorMessage(e), fatal: true }))
  }
  if (!session.signedIn) return navigateTo({ path: '/login', query: { next: to.fullPath } })
})
