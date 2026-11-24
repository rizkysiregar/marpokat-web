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
export interface FormOptions {
  /** API field name -> form field, when they differ (`{ new_password: 'next' }`). */
  fields?: Record<string, string>
  /** API error code -> the form field it is about, and what to say there (`{ wrong_password: { field, message } }`). */
  codes?: Record<string, { field: string; message: string }>
}

export function useForm<S extends z.ZodType<Record<string, unknown>>>(
  schema: S,
  initial: z.input<S>,
  options: FormOptions = {},
) {
  const values = reactive({ ...(initial as Record<string, unknown>) }) as z.input<S>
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

  /** Shows an error from the API: on the field it is about when the form has it, else above the form. */
  function showError(e: unknown) {
    if (e instanceof ConsoleError) {
      const byCode = options.codes?.[e.code]
      if (byCode && byCode.field in (values as object)) {
        errors[byCode.field] = byCode.message
        return
      }
      const known = Object.entries(e.fields)
        .map(([k, v]) => [options.fields?.[k] ?? k, v] as const)
        .filter(([k]) => k in (values as object))
      if (known.length) {
        for (const [k, v] of known) errors[k] = sentence(v)
        return
      }
    }
    formError.value = errorMessage(e)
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
