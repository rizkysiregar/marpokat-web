import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { Dark, Dialog, Notify, Quasar } from 'quasar'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { ConsoleError } from '@marpokat/console-client'
import '@quasar/extras/material-icons/material-icons.css'
import 'quasar/src/css/index.sass'
import '@marpokat/theme/fonts.css'
import '@marpokat/theme/marpokat-theme.css'
import '@marpokat/theme/quasar.css'
import './app.css'
import App from './App.vue'
import { router } from './router'
import { syncQuasarDark } from './theme'

const app = createApp(App)
app.use(Quasar, { plugins: { Dark, Dialog, Notify } })
app.use(createPinia())
app.use(router)
app.use(VueQueryPlugin, {
  queryClient: new QueryClient({
    defaultOptions: {
      queries: {
        refetchOnWindowFocus: false,
        staleTime: 15_000,
        retry: (count, error) =>
          count < 2 && !(error instanceof ConsoleError && error.status >= 400 && error.status < 500),
      },
    },
  }),
})
syncQuasarDark()
app.mount('#app')
