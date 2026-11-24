import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { ConsoleError } from '@marpokat/console-client'

// Data from the Console API (projects, sessions, ...) is cached and refreshed by TanStack Query. A request the API
// refused (4xx) is not tried again: only network trouble and server errors are.
export default defineNuxtPlugin((nuxt) => {
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        refetchOnWindowFocus: false,
        staleTime: 30_000,
        retry: (count, error) =>
          count < 2 && !(error instanceof ConsoleError && error.status >= 400 && error.status < 500),
      },
    },
  })
  nuxt.vueApp.use(VueQueryPlugin, { queryClient })
})
