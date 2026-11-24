// How dates, browsers and the API's audit actions read on the pages of both apps. Plain functions, unit tested.

const units: [Intl.RelativeTimeFormatUnit, number][] = [
  ['year', 365 * 24 * 3600],
  ['month', 30 * 24 * 3600],
  ['week', 7 * 24 * 3600],
  ['day', 24 * 3600],
  ['hour', 3600],
  ['minute', 60],
]

/** "5 minutes ago", "yesterday", "just now". */
export function relativeTime(iso: string, now: Date = new Date()): string {
  const seconds = (new Date(iso).getTime() - now.getTime()) / 1000
  if (Number.isNaN(seconds)) return ''
  if (Math.abs(seconds) < 60) return 'just now'
  const rtf = new Intl.RelativeTimeFormat('en', { numeric: 'auto' })
  for (const [unit, size] of units) {
    if (Math.abs(seconds) >= size) return rtf.format(Math.round(seconds / size), unit)
  }
  return 'just now'
}

/** "24 Nov 2026". */
export function shortDate(iso: string): string {
  const d = new Date(iso)
  return Number.isNaN(d.getTime())
    ? ''
    : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

/** "24 Nov 2026, 09:14". */
export function dateTime(iso: string): string {
  const d = new Date(iso)
  return Number.isNaN(d.getTime())
    ? ''
    : d.toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

export function count(n: number | undefined): string {
  return new Intl.NumberFormat('en').format(n ?? 0)
}

/** "Chrome on macOS" from a User-Agent string, good enough to recognise one's own devices. */
export function describeUserAgent(ua: string): string {
  if (!ua) return 'Unknown device'
  const browser = /Edg\//.test(ua)
    ? 'Edge'
    : /OPR\/|Opera/.test(ua)
      ? 'Opera'
      : /Firefox\//.test(ua)
        ? 'Firefox'
        : /Chrome\/|CriOS\//.test(ua)
          ? 'Chrome'
          : /Safari\//.test(ua)
            ? 'Safari'
            : /curl|okhttp|python|go-http/i.test(ua)
              ? 'A script'
              : 'A browser'
  const os = /iPhone|iPad|iPod/.test(ua)
    ? 'iOS'
    : /Android/.test(ua)
      ? 'Android'
      : /Mac OS X|Macintosh/.test(ua)
        ? 'macOS'
        : /Windows/.test(ua)
          ? 'Windows'
          : /Linux/.test(ua)
            ? 'Linux'
            : ''
  return os ? `${browser} on ${os}` : browser
}

const auditText: Record<string, string> = {
  registered: 'Created the account',
  email_verified: 'Confirmed the e-mail address',
  login: 'Signed in',
  admin_login: 'Signed in to the admin',
  admin_login_refused: 'Sign in to the admin refused',
  login_failed: 'Failed sign in (wrong password)',
  logout: 'Signed out',
  password_changed: 'Changed the password',
  password_reset_requested: 'Asked for a password reset',
  password_reset: 'Reset the password',
  password_confirmation_failed: 'Wrong password when confirming an action',
  project_created: 'Created a project',
  project_updated: 'Changed project settings',
  secret_rotated: 'Rotated an API secret',
  push_set: 'Set push credentials',
  push_removed: 'Removed push credentials',
  project_disabled: 'Switched a project off',
  project_enabled: 'Switched a project on',
  project_deletion_scheduled: 'Deleted a project (can be restored for a while)',
  project_restored: 'Restored a deleted project',
  project_deleted: 'A deleted project was removed for good',
  session_ended: 'Signed out a session',
  promoted_to_admin: 'Became a platform administrator',
  demoted_from_admin: 'Stopped being a platform administrator',
  signed_out_by_admin: 'Signed out everywhere by an administrator',
  account_disabled_by_admin: 'Disabled an account',
  account_enabled_by_admin: 'Enabled an account',
  account_signed_out_by_admin: 'Signed an account out everywhere',
  project_disabled_by_admin: 'Switched a project off (admin)',
  project_enabled_by_admin: 'Switched a project on (admin)',
  project_suspended: 'A project was suspended by Marpokat',
  project_unsuspended: 'The suspension of a project was lifted',
  project_deleted_by_admin: 'A project was deleted by Marpokat',
  project_suspended_by_admin: 'Suspended a project',
  project_unsuspended_by_admin: 'Lifted the suspension of a project',
  project_deletion_scheduled_by_admin: 'Deleted a project (restorable for a while)',
  project_deleted_now_by_admin: 'Deleted a project now',
  project_restored_by_admin: 'Restored a deleted project',
  account_deletion_scheduled: 'Asked for the account to be deleted',
  account_restored: 'Restored the account',
  account_suspended: 'The account was suspended by Marpokat',
  account_unsuspended: 'The suspension of the account was lifted',
  account_deleted_by_admin: 'The account was deleted by Marpokat',
  account_suspended_by_admin: 'Suspended an account',
  account_unsuspended_by_admin: 'Lifted the suspension of an account',
  account_deletion_scheduled_by_admin: 'Deleted an account (restorable for a while)',
  account_deleted_now_by_admin: 'Deleted an account now',
  account_restored_by_admin: 'Restored a deleted account',
}

/** Every action the API is known to write, for filters. */
export const auditActions = Object.keys(auditText)

/** The audit action in words; an action this page does not know yet is shown as it is. */
export function auditLabel(action: string): string {
  return auditText[action] ?? action.replaceAll('_', ' ')
}

/** Actions a person should look at twice. */
export function auditIsWarning(action: string): boolean {
  return [
    'login_failed',
    'password_confirmation_failed',
    'admin_login_refused',
    'signed_out_by_admin',
    'project_suspended',
    'project_deleted_by_admin',
    'account_suspended',
    'account_deleted_by_admin',
    'account_deletion_scheduled',
  ].includes(action)
}

export type EnvironmentLabel = 'development' | 'staging' | 'production'

/** The project labels (marpokat PLAN D78). A label only: it changes nothing in how a project works. */
export const environmentOptions: { value: EnvironmentLabel | ''; label: string }[] = [
  { value: '', label: 'No label' },
  { value: 'development', label: 'Development' },
  { value: 'staging', label: 'Staging' },
  { value: 'production', label: 'Production' },
]

export function environmentName(env: string | null | undefined): string {
  return environmentOptions.find((o) => o.value === env && env)?.label ?? ''
}

/** The demote command an operator runs for an account (administrators are only made and unmade with the CLI). */
export function demoteCommand(email: string, namespace?: string): string {
  const ns = namespace?.trim() || '<namespace>'
  return `kubectl -n ${ns} exec deploy/marpokat-api -- marpokat account demote --email ${email}`
}
