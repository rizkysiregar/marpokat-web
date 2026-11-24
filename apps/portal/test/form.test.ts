import { describe, expect, it } from 'vitest'
import { ConsoleError } from '@marpokat/console-client'
import { useForm } from '../app/utils/form'
import { loginSchema, registerSchema } from '../app/utils/schemas'

describe('useForm', () => {
  it('checks the values in the browser before anything is sent', async () => {
    const form = useForm(registerSchema, { name: ' ', email: 'nope', password: 'short' })
    let sent = false
    expect(await form.submit(async () => void (sent = true))).toBe(false)
    expect(sent).toBe(false)
    expect(form.errors).toEqual({
      name: 'Enter your name.',
      email: 'Enter a valid e-mail address.',
      password: 'Use at least 10 characters.',
    })
  })

  it('sends the parsed values (trimmed) and clears the old errors', async () => {
    const form = useForm(loginSchema, { email: '  ani@example.com ', password: '' })
    await form.submit(async () => {})
    expect(form.errors.password).toBeDefined()
    form.values.password = 'secret'
    let got: unknown
    expect(await form.submit(async (d) => void (got = d))).toBe(true)
    expect(got).toEqual({ email: 'ani@example.com', password: 'secret' })
    expect(form.errors).toEqual({})
  })

  it('puts field errors of the API on the fields, and anything else above the form', async () => {
    const form = useForm(registerSchema, { name: 'Ani', email: 'ani@example.com', password: 'a-good-password' })
    await form.submit(async () => {
      throw new ConsoleError(400, 'validation_failed', 'invalid', { fields: { email: 'is not an e-mail address' } })
    })
    expect(form.errors.email).toBe('Is not an e-mail address.')
    expect(form.formError.value).toBe('')

    await form.submit(async () => {
      throw new ConsoleError(400, 'captcha_failed', 'the robot check did not pass, try again')
    })
    expect(form.formError.value).toBe('The robot check did not pass, try again')
    expect(form.errors).toEqual({})
  })

  it('sends one request at a time', async () => {
    const form = useForm(loginSchema, { email: 'ani@example.com', password: 'x' })
    let release!: () => void
    const first = form.submit(() => new Promise<void>((r) => (release = r)))
    expect(form.busy.value).toBe(true)
    expect(await form.submit(async () => {})).toBe(false)
    release()
    expect(await first).toBe(true)
    expect(form.busy.value).toBe(false)
  })
})

describe('useForm options', () => {
  it('maps API field names and error codes onto the form fields', async () => {
    const { passwordChangeSchema } = await import('../app/utils/schemas')
    const form = useForm(
      passwordChangeSchema,
      { current: 'old', next: 'a-new-password', repeat: 'a-new-password' },
      {
        fields: { new_password: 'next' },
        codes: { wrong_password: { field: 'current', message: 'Not your password.' } },
      },
    )
    await form.submit(async () => {
      throw new ConsoleError(403, 'wrong_password', 'the password is not right')
    })
    expect(form.errors).toEqual({ current: 'Not your password.' })
    await form.submit(async () => {
      throw new ConsoleError(400, 'validation_failed', 'invalid', {
        fields: { new_password: 'must not be your e-mail' },
      })
    })
    expect(form.errors).toEqual({ next: 'Must not be your e-mail.' })
  })

  it('checks that the two new passwords match', async () => {
    const { passwordChangeSchema } = await import('../app/utils/schemas')
    const form = useForm(passwordChangeSchema, { current: 'x', next: 'a-new-password', repeat: 'a-new-passwork' })
    expect(await form.submit(async () => {})).toBe(false)
    expect(form.errors.repeat).toBe('The two new passwords are not the same.')
  })
})
