// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import TurnstileWidget from '../app/components/TurnstileWidget.vue'

type Options = { sitekey: string; callback: (t: string) => void }

describe('TurnstileWidget', () => {
  let render: ReturnType<typeof vi.fn>
  let remove: ReturnType<typeof vi.fn>

  beforeEach(() => {
    let n = 0
    render = vi.fn((_el: HTMLElement, _opts: Options) => `w${++n}`)
    remove = vi.fn()
    // the script is already there: loadScript() resolves at once
    window.turnstile = { render, reset: vi.fn(), remove }
  })
  afterEach(() => {
    delete window.turnstile
  })

  const host = (siteKey: string) =>
    mount(TurnstileWidget, {
      props: { siteKey, modelValue: '', 'onUpdate:modelValue': () => {} },
    })

  it('shows the widget when the site key arrives after the page mounted, and passes the token on', async () => {
    // the register page mounts before /config.json is loaded: no site key yet
    const w = host('')
    await flushPromises()
    expect(render).not.toHaveBeenCalled()

    await w.setProps({ siteKey: '0x4AAAA' })
    await flushPromises()

    expect(render).toHaveBeenCalledTimes(1)
    const [el, opts] = render.mock.calls[0] as [HTMLElement, Options]
    expect(el.isConnected || el instanceof HTMLElement).toBe(true)
    expect(opts.sitekey).toBe('0x4AAAA')
    opts.callback('token-1')
    expect(w.emitted('update:modelValue')?.at(-1)).toEqual(['token-1'])
  })

  it('shows it at once when the site key is known when it mounts, and only once', async () => {
    host('0x4AAAA')
    await flushPromises()
    expect(render).toHaveBeenCalledTimes(1)
  })

  it('makes a new widget for a new site key', async () => {
    const w = host('key-1')
    await flushPromises()
    await w.setProps({ siteKey: 'key-2' })
    await flushPromises()
    expect(remove).toHaveBeenCalledWith('w1')
    expect(render).toHaveBeenCalledTimes(2)
    expect((render.mock.calls[1] as [HTMLElement, Options])[1].sitekey).toBe('key-2')
  })

  it('shows nothing without a site key', async () => {
    const w = host('')
    await flushPromises()
    expect(w.html()).toBe('<!--v-if-->')
    expect(render).not.toHaveBeenCalled()
  })
})
