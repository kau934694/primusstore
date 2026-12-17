import { ORDER_STATUS, ORDER_TRANSITIONS, type OrderStatus } from '../../../shared/status'

export const ORDER_STEP_STATUSES = ORDER_STATUS.slice(0, 5)

export function nextOrderStep(status: OrderStatus): OrderStatus | null {
  return ORDER_TRANSITIONS[status].find((candidate) => ORDER_STEP_STATUSES.includes(candidate)) ?? null
}

export function canAdvanceOrderStatus(from: OrderStatus, to: OrderStatus): boolean {
  return ORDER_TRANSITIONS[from].includes(to) && ORDER_STEP_STATUSES.includes(to)
}

export function orderListQuery(params: URLSearchParams): Record<string, string> {
  return Object.fromEntries(params.entries())
}

export function currentMonthRange(now = new Date()): { from: string; to: string } {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(now)
  const year = parts.find(({ type }) => type === 'year')?.value
  const month = parts.find(({ type }) => type === 'month')?.value
  const day = parts.find(({ type }) => type === 'day')?.value
  if (!year || !month || !day) throw new Error('Tanggal WIB tidak dapat dihitung.')
  return { from: `${year}-${month}-01`, to: `${year}-${month}-${day}` }
}

export function activeOrderFilterCount(params: URLSearchParams, defaultRange: { from: string; to: string }): number {
  const dateChanged = (params.get('from') ?? defaultRange.from) !== defaultRange.from
    || (params.get('to') ?? defaultRange.to) !== defaultRange.to
  return Number(dateChanged)
    + Number(Boolean(params.get('payment_status')))
    + Number(Boolean(params.get('method')))
    + Number(Boolean(params.get('shipping')))
}

export function hasActiveOrderFilters(params: URLSearchParams, defaultRange: { from: string; to: string }): boolean {
  return (params.get('status') !== null && params.get('status') !== 'all')
    || Boolean(params.get('q'))
    || activeOrderFilterCount(params, defaultRange) > 0
}

export function refundValidationMessage(category: string, detail: string): string | null {
  if (!category) return 'Pilih kategori alasan refund.'
  if (detail.trim().length < 5) return 'Detail alasan refund minimal 5 karakter.'
  return null
}

export function orderSlaState(status: OrderStatus, elapsedSeconds: number): 'late' | 'done' | 'active' | 'none' {
  if (status === 'cancelled' || status === 'refunded') return 'none'
  if (elapsedSeconds > 900) return 'late'
  if (status === 'ready' || status === 'shipped' || status === 'delivered') return 'done'
  return 'active'
}
