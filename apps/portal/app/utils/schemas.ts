import { z } from 'zod'

// The same rules as the Console API (spec/console.yaml), so that most mistakes are caught before a request. The API
// checks again and has the last word.
export const email = z
  .string()
  .trim()
  .min(1, 'Enter your e-mail address.')
  .max(254)
  .email('Enter a valid e-mail address.')
export const newPassword = z.string().min(10, 'Use at least 10 characters.').max(128, 'Use at most 128 characters.')
export const name = z.string().trim().min(1, 'Enter your name.').max(100, 'Use at most 100 characters.')

export const loginSchema = z.object({ email, password: z.string().min(1, 'Enter your password.') })
export const registerSchema = z.object({ name, email, password: newPassword })
export const forgotSchema = z.object({ email })
export const resetSchema = z.object({ password: newPassword })
export const projectSchema = z.object({ name: z.string().trim().min(1, 'Name the project.').max(100) })
export const nameSchema = z.object({ name })
export const passwordChangeSchema = z
  .object({ current: z.string().min(1, 'Enter your current password.'), next: newPassword, repeat: z.string() })
  .refine((v) => v.next === v.repeat, { path: ['repeat'], message: 'The two new passwords are not the same.' })
