import type { BrandQuestion } from './types'

export function optionLabel(question: BrandQuestion | undefined, key: unknown): string {
  if (!question?.options || typeof key !== 'string') return String(key ?? '')
  return question.options[key] ?? key
}

export function displayAnswer(question: BrandQuestion | undefined, value: unknown): string {
  if (value === null || value === undefined) return '—'

  if (question?.type === 'text_with_status' && typeof value === 'object' && value !== null) {
    const data = value as { status?: string; text?: string }
    const status = data.status ? question.status_options?.[data.status] ?? data.status : ''
    return [data.text, status].filter(Boolean).join(' — ')
  }

  if (Array.isArray(value)) {
    return value.map((item) => optionLabel(question, item)).join('، ')
  }

  return optionLabel(question, value)
}

export function statusText(status: string): string {
  return (
    {
      in_progress: 'در حال تکمیل',
      ready: 'آمادهٔ تحلیل',
      analyzing: 'در حال تحلیل',
      proposals: 'پیشنهادها آماده‌اند',
      completed: 'تکمیل‌شده',
      draft: 'پیش‌نویس',
      approved: 'تأییدشده',
      archived: 'آرشیو',
    }[status] ?? status
  )
}

export function statusTone(status: string): string {
  if (['approved', 'completed'].includes(status)) return 'success'
  if (['ready', 'proposals', 'analyzing'].includes(status)) return 'info'
  if (status === 'archived') return 'muted'
  return 'warning'
}

export function faNum(value: number | string): string {
  const digits = '۰۱۲۳۴۵۶۷۸۹'
  return String(value).replace(/\d/g, (digit) => digits[Number(digit)] ?? digit)
}

