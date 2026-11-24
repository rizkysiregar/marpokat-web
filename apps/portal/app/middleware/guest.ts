// Sign in and sign up: someone already signed in goes to their projects.
export default defineNuxtRouteMiddleware(async () => {
  if (import.meta.server) return
  const session = useSessionStore()
  const go = async () => {
    await session.load().catch(() => {})
    if (session.signedIn) await navigateTo('/app')
  }
  // opening the page directly: it was built signed out, so let it hydrate as built and move on afterwards
  if (useNuxtApp().isHydrating) {
    onNuxtReady(go)
    return
  }
  await session.load().catch(() => {})
  if (session.signedIn) return navigateTo('/app')
})
