import { reactive, ref } from 'vue'
import type { z } from 'zod'
import { ConsoleError, errorMessage } from '@marpokat/console-client'

/**
 * A form: its values, a Zod schema checked in the browser before sending (for comfort only: the Console API decides),
 * and the errors to show, from the schema or from the API's answer. One request at a time.
 *
 *   const form = useForm(schema, { email: '', password: '' })
 *   form.submit(async (data) => { await session.login(data.email, data.password) })
 */
export function useForm<S extends z.ZodObject>(schema: S, initial: z.input<S>) {
  const values = reactive({ ...initial }) as z.input<S>
  const errors = reactive<Record<string, string>>({})
  const formError = ref('')
  const busy = ref(false)

  function clearErrors() {
    for (const k of Object.keys(errors)) delete errors[k]
    formError.value = ''
  }

  function validate(): z.output<S> | null {
    clearErrors()
    const result = schema.safeParse(values)
    if (result.success) return result.data
    for (const issue of result.error.issues) {
      const key = String(issue.path[0] ?? '')
      if (key && !errors[key]) errors[key] = issue.message
      else if (!key && !formError.value) formError.value = issue.message
    }
    return null
  }

  /** Shows an error from the API: per field when it names fields this form has, else above the form. */
  function showError(e: unknown) {
    const fields = e instanceof ConsoleError ? e.fields : {}
    const known = Object.entries(fields).filter(([k]) => k in (values as object))
    if (known.length) {
      for (const [k, v] of known) errors[k] = sentence(v)
    } else {
      formError.value = errorMessage(e)
    }
  }

  async function submit(send: (data: z.output<S>) => Promise<void>): Promise<boolean> {
    if (busy.value) return false
    const data = validate()
    if (!data) return false
    busy.value = true
    try {
      await send(data)
      return true
    } catch (e) {
      showError(e)
      return false
    } finally {
      busy.value = false
    }
  }

  return { values, errors, formError, busy, submit, showError, clearErrors }
}

function sentence(s: string): string {
  const t = s.charAt(0).toUpperCase() + s.slice(1)
  return /[.!?]$/.test(t) ? t : `${t}.`
}
