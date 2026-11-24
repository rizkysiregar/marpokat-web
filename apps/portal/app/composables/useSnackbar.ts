/** Short messages at the bottom of the screen after an action ("Saved", "Secret rotated"), Workspace style. */
export interface Snack {
  id: number
  text: string
  tone: 'info' | 'error'
}

let next = 0

export function useSnackbar() {
  const snacks = useState<Snack[]>('snackbar', () => [])

  function show(text: string, tone: Snack['tone'] = 'info', ms = 4000) {
    const id = ++next
    snacks.value = [...snacks.value, { id, text, tone }]
    if (import.meta.client) setTimeout(() => dismiss(id), ms)
  }

  function dismiss(id: number) {
    snacks.value = snacks.value.filter((s) => s.id !== id)
  }

  return { snacks, show, dismiss }
}
