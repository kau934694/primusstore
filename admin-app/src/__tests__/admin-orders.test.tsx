import { renderToStaticMarkup } from 'react-dom/server'
import { MemoryRouter } from 'react-router-dom'
import { describe, expect, it } from 'vitest'
import { activeOrderFilterCount, canAdvanceOrderStatus, currentMonthRange, hasActiveOrderFilters, nextOrderStep, orderListQuery, orderSlaState, refundValidationMessage } from '../lib/orders'
import OrderListPage from '../pages/OrderListPage'

describe('admin orders', () => {
  it('renders the order list and keeps filters in the URL query', () => {
    const markup = renderToStaticMarkup(
      <MemoryRouter initialEntries={['/orders?status=processing&method=qris&from=2026-12-01']}>
        <OrderListPage />
      </MemoryRouter>,
    )
    expect(markup).toContain('role="tablist"')
    expect(markup).toContain('Cari no. order')
    expect(markup).toContain('Filter')
    expect(markup).toContain('aria-selected="true"')
    expect(orderListQuery(new URLSearchParams('status=processing&method=qris&from=2026-12-01'))).toEqual({
      status: 'processing',
      method: 'qris',
      from: '2026-12-01',
    })
  })

  it('permits one forward status step only', () => {
    expect(nextOrderStep('new')).toBe('processing')
    expect(canAdvanceOrderStatus('processing', 'ready')).toBe(true)
    expect(canAdvanceOrderStatus('new', 'ready')).toBe(false)
    expect(nextOrderStep('cancelled')).toBeNull()
  })

  it('uses the current WIB month as the default date range and counts custom filters', () => {
    const range = currentMonthRange(new Date('2026-12-31T17:30:00.000Z'))
    expect(range).toEqual({ from: '2027-01-01', to: '2027-01-01' })
    expect(activeOrderFilterCount(new URLSearchParams(`from=${range.from}&to=${range.to}`), range)).toBe(0)
    const filters = new URLSearchParams(`status=processing&payment_status=verification_failed&method=cod&from=2026-12-01&to=${range.to}`)
    expect(activeOrderFilterCount(filters, range)).toBe(3)
    expect(hasActiveOrderFilters(filters, range)).toBe(true)
    expect(hasActiveOrderFilters(new URLSearchParams(`from=${range.from}&to=${range.to}`), range)).toBe(false)
  })

  it('requires both refund fields and a useful detail', () => {
    expect(refundValidationMessage('', 'Alasan cukup')).toBe('Pilih kategori alasan refund.')
    expect(refundValidationMessage('pelanggan', '  ')).toBe('Detail alasan refund minimal 5 karakter.')
    expect(refundValidationMessage('pelanggan', 'Pembeli batal')).toBeNull()
  })

  it('marks an order late after 15 minutes and ignores terminal orders', () => {
    expect(orderSlaState('processing', 900)).toBe('active')
    expect(orderSlaState('processing', 901)).toBe('late')
    expect(orderSlaState('ready', 900)).toBe('done')
    expect(orderSlaState('cancelled', 1800)).toBe('none')
  })
})
