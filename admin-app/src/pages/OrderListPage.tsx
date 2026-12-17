import { useEffect, useMemo, useRef, useState, type RefObject } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { ORDER_STATUS } from '../../../shared/status'
import { ApiError } from '../api/client'
import { orderApi, type OrderListResponse, type OrderListRow } from '../api/modules'
import { activeOrderFilterCount, currentMonthRange, hasActiveOrderFilters, nextOrderStep, orderListQuery, orderSlaState } from '../lib/orders'
import type { OrderStatus } from '../../../shared/status'
import '../styles/order-admin.css'

const STATUS_LABEL: Record<OrderStatus, string> = {
  new: 'Baru',
  processing: 'Diproses',
  ready: 'Siap-pickup',
  shipped: 'Dikirim',
  delivered: 'Diterima',
  cancelled: 'Dibatalkan',
  refunded: 'Refund',
}
const TABS = [
  ['all', 'Semua'],
  ...ORDER_STATUS.filter((status) => status !== 'refunded').map((status) => [status, STATUS_LABEL[status]] as const),
] as const

const formatRupiah = (value: number) => `Rp${new Intl.NumberFormat('id-ID').format(value)}`
const displayOrderNo = (value: string) => `#${value.replace(/^PS-/, 'PRM-')}`
const formatDate = (value: string | null) => {
  if (!value) return 'Belum tercatat'
  const date = new Date(value)
  const dayMonth = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', timeZone: 'Asia/Jakarta' }).format(date)
  const time = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(date)
  return `${dayMonth} ${time}`
}
const formatTime = (value: string | null) => value
  ? new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(new Date(value))
  : '-'
const methodLabel = (method: OrderListRow['method']) => method === 'transfer' ? 'Transfer Bank' : method?.toUpperCase() ?? 'Belum tercatat'
const formatCountdown = (seconds: number) =>
  `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`

function PaymentBadge({ order }: { order: OrderListRow }) {
  if (order.payment_status === 'paid') {
    return <span className="order-badge is-success">{order.is_verified_api ? <><span className="material-symbols-outlined" aria-hidden="true">verified</span> Terverifikasi otomatis (API)</> : 'Lunas'}</span>
  }
  if (order.payment_status === 'refunded') return <span className="order-badge is-error">Refund</span>
  if (order.payment_status === 'pending') {
    return <span className="order-badge is-warning">
      {order.method === 'transfer' && order.api_verification_failed ? <><span className="material-symbols-outlined" aria-hidden="true">warning</span> Verifikasi API gagal — cek manual</> : 'Pending'}
    </span>
  }
  return <span className="order-badge is-neutral">Dibatalkan</span>
}

function slaElapsed(order: OrderListRow, now: number): number | null {
  if (!order.created_at || !order.sla) return null
  return ['new', 'processing'].includes(order.status)
    ? Math.max(0, Math.floor((now - new Date(order.created_at).getTime()) / 1000))
    : order.sla.elapsed_seconds
}

function useSlaClock(order: OrderListRow): number {
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    if (!order.created_at || !['new', 'processing'].includes(order.status)) return
    const timer = window.setInterval(() => setNow(Date.now()), 1000)
    return () => window.clearInterval(timer)
  }, [order.created_at, order.status])

  return now
}

function SlaBadge({ order, now }: { order: OrderListRow; now: number }) {
  const elapsed = slaElapsed(order, now)
  if (elapsed === null) return <span className="sla-badge">-</span>
  const state = orderSlaState(order.status, elapsed)
  if (state === 'none') return <span className="sla-badge">-</span>
  if (state === 'late') {
    const lateBy = Math.max(1, elapsed - 900)
    return <span className="sla-badge is-late"><span aria-hidden="true">!</span> Telat +{formatCountdown(lateBy)}</span>
  }
  if (state === 'done') {
    return <span className="sla-badge is-good">Tepat</span>
  }
  return <span className="sla-badge is-countdown">{formatCountdown(Math.max(0, 900 - elapsed))}</span>
}

function ConfirmPaymentDialog({
  order,
  onClose,
  onSuccess,
  onRecheckFailure,
  returnFocusRef,
}: {
  order: OrderListRow | null
  onClose: () => void
  onSuccess: (message: string) => void
  onRecheckFailure: () => void
  returnFocusRef: RefObject<HTMLElement | null>
}) {
  const ref = useRef<HTMLDialogElement>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [apiFailed, setApiFailed] = useState(false)

  useEffect(() => {
    if (order && ref.current && !ref.current.open) {
      setError('')
      setApiFailed(order.api_verification_failed)
      ref.current.showModal()
    }
    if (!order) {
      if (ref.current?.open) ref.current.close()
      returnFocusRef.current?.focus()
    }
  }, [order, returnFocusRef])

  const markPaid = async () => {
    if (!order) return
    setBusy(true)
    setError('')
    try {
      await orderApi.markPaid(order.order_no)
      onClose()
      onSuccess('Pembayaran ditandai lunas.')
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : 'Pembayaran gagal diverifikasi.')
    } finally {
      setBusy(false)
    }
  }

  const recheckPayment = async () => {
    if (!order) return
    setBusy(true)
    setError('')
    try {
      await orderApi.recheckPayment(order.order_no)
      onClose()
      onSuccess('Status pembayaran berhasil diperbarui.')
    } catch (cause) {
      setApiFailed(true)
      setError(cause instanceof ApiError ? cause.message : 'Cek ulang API pembayaran gagal.')
      onRecheckFailure()
    } finally {
      setBusy(false)
    }
  }

  const canMarkPaid = Boolean(order && order.payment_status === 'pending' && (
    order.method === 'qris'
    || (order.method === 'cod' && order.status === 'delivered')
    || (order.method === 'transfer' && apiFailed)
  ))

  return (
    <dialog
      ref={ref}
      className="order-dialog"
      aria-labelledby="payment-dialog-title"
      aria-modal="true"
      onCancel={(event) => { event.preventDefault(); onClose() }}
      onKeyDown={(event) => {
        if (event.key !== 'Escape') return
        event.preventDefault()
        onClose()
      }}
    >
      {order && (
        <div className="dialog-content">
          <div className="dialog-title-row">
            <h2 id="payment-dialog-title"><span className="dialog-status-dot" aria-hidden="true" />Tandai Lunas?</h2>
            <span className="order-badge is-warning">{methodLabel(order.method)} Pending</span>
          </div>
          <div className="payment-summary">
            <span className="mono">{methodLabel(order.method)} #PRM-…{order.order_no.slice(-4)}</span>
            <strong className="mono">{formatRupiah(order.total)}</strong>
          </div>
          <p>{order.method === 'qris'
            ? 'Pastikan dana telah masuk ke rekening QRIS Primus Store sebelum menandai pesanan ini lunas.'
            : order.method === 'transfer'
              ? 'Periksa status pembayaran melalui API bank. Jika verifikasi gagal, pastikan dana telah masuk sebelum menandai pesanan ini lunas.'
              : 'Pastikan pembayaran COD telah diterima setelah pesanan diserahkan.'}</p>
          {error && <p className="order-inline-error" role="alert">{error}</p>}
          <div className="dialog-actions">
            <button type="button" className="order-button is-outline" disabled={busy} onClick={onClose}>Batal</button>
            {order.method === 'transfer' && <button type="button" className="order-button is-outline" disabled={busy} onClick={recheckPayment}>
              {busy ? 'Memeriksa...' : 'Cek Ulang API'}
            </button>}
            {canMarkPaid && <button type="button" className="order-button is-primary" disabled={busy} onClick={markPaid}>
              {busy ? 'Menyimpan...' : 'Tandai Lunas'}
            </button>}
          </div>
        </div>
      )}
    </dialog>
  )
}

function OrderTableRow({
  order,
  working,
  onOpen,
  onVerify,
  onAdvance,
}: {
  order: OrderListRow
  working: boolean
  onOpen: (order: OrderListRow) => void
  onVerify: (order: OrderListRow, trigger: HTMLElement) => void
  onAdvance: (order: OrderListRow) => void
}) {
  const now = useSlaClock(order)
  const elapsed = slaElapsed(order, now)
  const isLate = elapsed !== null && orderSlaState(order.status, elapsed) === 'late'
  const canVerify = order.payment_status === 'pending' && (
    order.method === 'qris'
    || order.method === 'transfer'
    || (order.method === 'cod' && order.status === 'delivered')
  )
  const next = nextOrderStep(order.status)

  return (
    <tr
      className={isLate ? 'order-row-late' : ''}
      tabIndex={0}
      aria-label={`Buka order ${order.order_no}`}
      onClick={(event) => {
        if (event.target instanceof Element && event.target.closest('a, button')) return
        onOpen(order)
      }}
      onKeyDown={(event) => {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault()
          onOpen(order)
        }
      }}
    >
      <td><Link className="mono order-number" to={`/orders/${encodeURIComponent(order.order_no)}`}>{displayOrderNo(order.order_no)}</Link></td>
      <td>{formatDate(order.created_at)}</td>
      <td>{order.customer}</td>
      <td>{order.items_count}</td>
      <td className="numeric mono">{formatRupiah(order.total)}</td>
      <td>{order.method ? methodLabel(order.method) : '-'}</td>
      <td><PaymentBadge order={order} /></td>
      <td><span className={`order-badge is-status-${order.status}`}>{STATUS_LABEL[order.status]}</span></td>
      <td><SlaBadge order={order} now={now} /></td>
      <td className="sticky-action">
        <div className="order-row-actions">
          {canVerify && <button type="button" className="order-button is-primary is-small" disabled={working} onClick={(event) => onVerify(order, event.currentTarget)}>{working ? 'Memeriksa...' : 'Verifikasi'}</button>}
          {next && <button type="button" className="order-button is-outline is-small" disabled={working} onClick={() => onAdvance(order)}>{working ? 'Menyimpan...' : 'Proses'}</button>}
        </div>
      </td>
    </tr>
  )
}

function OrderCard({
  order,
  working,
  onVerify,
  onAdvance,
}: {
  order: OrderListRow
  working: boolean
  onVerify: (order: OrderListRow, trigger: HTMLElement) => void
  onAdvance: (order: OrderListRow) => void
}) {
  const now = useSlaClock(order)
  const elapsed = slaElapsed(order, now)
  const isLate = elapsed !== null && orderSlaState(order.status, elapsed) === 'late'
  const canVerify = order.payment_status === 'pending' && (
    order.method === 'qris'
    || order.method === 'transfer'
    || (order.method === 'cod' && order.status === 'delivered')
  )
  const next = nextOrderStep(order.status)

  return (
    <article className={`order-card ${isLate ? 'order-row-late' : ''}`}>
      <Link className="order-card-link" to={`/orders/${encodeURIComponent(order.order_no)}`}>
        <div className="order-card-top"><span className="mono">{displayOrderNo(order.order_no)}</span><time>{formatTime(order.created_at)}</time><SlaBadge order={order} now={now} /></div>
        <div className="order-card-summary"><strong>{order.customer}</strong><strong className="mono">{formatRupiah(order.total)}</strong></div>
        <p>{order.items_count} item · {methodLabel(order.method)}</p>
        <div className="order-card-badges"><PaymentBadge order={order} /><span className={`order-badge is-status-${order.status}`}>{STATUS_LABEL[order.status]}</span></div>
      </Link>
      {(canVerify || next) && <div className="order-card-actions">
        {canVerify
          ? <button type="button" className="order-button is-primary" disabled={working} onClick={(event) => onVerify(order, event.currentTarget)}>{working ? 'Memeriksa...' : 'Verifikasi'}</button>
          : next && <button type="button" className="order-button is-outline" disabled={working} onClick={() => onAdvance(order)}>{working ? 'Menyimpan...' : 'Proses'}</button>}
      </div>}
    </article>
  )
}

export default function OrderListPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const [result, setResult] = useState<OrderListResponse | null>(null)
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [error, setError] = useState('')
  const [retry, setRetry] = useState(0)
  const [paymentOrder, setPaymentOrder] = useState<OrderListRow | null>(null)
  const [workingOrderId, setWorkingOrderId] = useState<number | null>(null)
  const [exporting, setExporting] = useState(false)
  const [toast, setToast] = useState('')
  const [filtersOpen, setFiltersOpen] = useState(false)
  const [defaultRange] = useState(() => currentMonthRange())
  const navigate = useNavigate()
  const filterDialog = useRef<HTMLDialogElement>(null)
  const filterWasOpen = useRef(false)
  const appendNextPage = useRef(false)
  const paymentTrigger = useRef<HTMLElement | null>(null)
  const queryString = searchParams.toString()
  const activeStatus = searchParams.get('status') ?? 'all'
  const query = searchParams.get('q') ?? ''
  const filters = useMemo(() => new URLSearchParams(queryString), [queryString])
  const filterTrigger = useRef<HTMLButtonElement>(null)

  useEffect(() => {
    if (searchParams.has('from') || searchParams.has('to')) return
    const next = new URLSearchParams(searchParams)
    next.set('from', defaultRange.from)
    next.set('to', defaultRange.to)
    setSearchParams(next, { replace: true })
  }, [defaultRange, queryString, searchParams, setSearchParams])

  useEffect(() => {
    let active = true
    const append = appendNextPage.current
    appendNextPage.current = false
    const timer = window.setTimeout(() => {
      if (append) setLoadingMore(true)
      else setLoading(true)
      setError('')
      const params = orderListQuery(filters)
      orderApi.list(params).then((response) => {
        if (!active) return
        setResult((previous) => append && previous
          ? { ...response, data: [...previous.data, ...response.data] }
          : response)
        setLoading(false)
        setLoadingMore(false)
      }).catch((cause: unknown) => {
        if (!active) return
        if (append) appendNextPage.current = true
        setError(cause instanceof ApiError ? cause.message : 'Daftar order tidak dapat dimuat.')
        setLoading(false)
        setLoadingMore(false)
      })
    }, 300)
    return () => {
      active = false
      window.clearTimeout(timer)
    }
  }, [filters, retry])

  useEffect(() => {
    if (filtersOpen) {
      filterWasOpen.current = true
      if (filterDialog.current && !filterDialog.current.open) filterDialog.current.showModal()
    } else {
      if (filterDialog.current?.open) filterDialog.current.close()
      if (filterWasOpen.current) filterTrigger.current?.focus()
      filterWasOpen.current = false
    }
  }, [filtersOpen])

  const setFilter = (key: string, value: string) => {
    appendNextPage.current = false
    setLoading(true)
    const next = new URLSearchParams(searchParams)
    if (value) next.set(key, value)
    else next.delete(key)
    next.delete('page')
    setSearchParams(next, { replace: true })
  }

  const setTab = (status: string) => {
    appendNextPage.current = false
    setLoading(true)
    const next = new URLSearchParams(searchParams)
    if (status === 'all') next.delete('status')
    else next.set('status', status)
    next.delete('page')
    setSearchParams(next)
  }

  const exportCsv = async () => {
    setExporting(true)
    try {
      const params = new URLSearchParams(searchParams)
      params.delete('page')
      params.delete('per_page')
      const blob = await orderApi.export(orderListQuery(params))
      const href = URL.createObjectURL(blob)
      const anchor = document.createElement('a')
      anchor.href = href
      anchor.download = 'primus-orders.csv'
      anchor.click()
      window.setTimeout(() => URL.revokeObjectURL(href), 1000)
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : 'Ekspor CSV gagal.')
    } finally {
      setExporting(false)
    }
  }

  const actOnOrder = async (order: OrderListRow) => {
    const next = nextOrderStep(order.status)
    if (!next) return
    setWorkingOrderId(order.id)
    try {
      await orderApi.updateStatus(order.order_no, { status: next })
      setRetry((value) => value + 1)
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : 'Status order gagal diperbarui.')
    } finally {
      setWorkingOrderId(null)
    }
  }

  const openOrder = (order: OrderListRow) => navigate(`/orders/${encodeURIComponent(order.order_no)}`)

  const selectPage = (page: number) => {
    appendNextPage.current = false
    setLoading(true)
    const next = new URLSearchParams(searchParams)
    if (page > 1) next.set('page', String(page))
    else next.delete('page')
    setSearchParams(next)
  }

  const tabCount = (status: string) => {
    if (!result) return 0
    return status === 'all' ? result.meta.status_counts.all : result.meta.status_counts[status as keyof typeof result.meta.status_counts]
  }
  const page = result?.meta.pagination.page ?? 1
  const lastPage = result?.meta.pagination.last_page ?? 1
  const total = result?.meta.pagination.total ?? 0
  const perPage = result?.meta.pagination.per_page ?? 20
  const rangeStart = total ? (page - 1) * perPage + 1 : 0
  const rangeEnd = Math.min(page * perPage, total)
  const activeFilters = activeOrderFilterCount(searchParams, defaultRange)
  const hasFilters = hasActiveOrderFilters(searchParams, defaultRange)

  const verifyOrder = (order: OrderListRow, trigger: HTMLElement) => {
    paymentTrigger.current = trigger
    setPaymentOrder(order)
  }

  const loadMore = () => {
    appendNextPage.current = true
    setLoadingMore(true)
    const next = new URLSearchParams(searchParams)
    next.set('page', String(page + 1))
    setSearchParams(next)
  }

  const resetAllFilters = () => {
    appendNextPage.current = false
    setLoading(true)
    setSearchParams({ from: defaultRange.from, to: defaultRange.to })
  }

  return (
    <section className="page order-page">
      <header className="order-page-head">
        <div>
          <h1>Order</h1>
          <p className="muted">Tinjau pembayaran dan lanjutkan pesanan ke tahap berikutnya.</p>
        </div>
        <button type="button" className="order-button is-outline desktop-only" disabled={exporting} onClick={exportCsv}>{exporting ? 'Mengekspor...' : 'Ekspor CSV'}</button>
      </header>

      <div className="order-mobile-tools">
        <label className="order-search">
          <span className="visually-hidden">Cari nomor order</span>
          <input value={query} type="search" placeholder="Cari #PRM-..." onChange={(event) => setFilter('q', event.target.value)} />
        </label>
        <button ref={filterTrigger} type="button" className="order-button is-outline" onClick={() => setFiltersOpen(true)}>
          Filter{activeFilters > 0 && <span className="filter-count" aria-label={`${activeFilters} filter aktif`}>{activeFilters}</span>}
        </button>
      </div>

      <div className="order-tabs" role="tablist" aria-label="Filter status order">
        {TABS.map(([status, label]) => (
          <button
            key={status}
            type="button"
            role="tab"
            aria-selected={activeStatus === status}
            className={activeStatus === status ? 'is-selected' : ''}
            onClick={() => setTab(status)}
            onKeyDown={(event) => {
              if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return
              event.preventDefault()
              const tabs = Array.from(event.currentTarget.closest('[role="tablist"]')?.querySelectorAll<HTMLButtonElement>('[role="tab"]') ?? [])
              const index = tabs.indexOf(event.currentTarget)
              tabs[(index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length]?.focus()
            }}
          >
            {label}<span className={`tab-count status-${status}`}>{tabCount(status)}</span>
          </button>
        ))}
      </div>

      <div className="order-filter-bar desktop-only">
        <label className="order-field order-search-field">
          <span>Cari no. order</span>
          <input value={query} type="search" placeholder="Cari no. order (#PRM-...)" onChange={(event) => setFilter('q', event.target.value)} />
        </label>
        <div className="order-field order-date-range">
          <span>Rentang tanggal</span>
          <div>
            <label><span className="visually-hidden">Dari tanggal</span><input aria-label="Dari tanggal" type="date" value={filters.get('from') ?? ''} onChange={(event) => setFilter('from', event.target.value)} /></label>
            <label><span className="visually-hidden">Sampai tanggal</span><input aria-label="Sampai tanggal" type="date" value={filters.get('to') ?? ''} onChange={(event) => setFilter('to', event.target.value)} /></label>
          </div>
        </div>
        <label className="order-field"><span>Pembayaran</span>
          <select value={filters.get('payment_status') ?? ''} onChange={(event) => setFilter('payment_status', event.target.value)}>
            <option value="">Semua</option><option value="pending">Pending</option><option value="verification_failed">Verifikasi gagal</option><option value="paid">Lunas</option><option value="refunded">Refund</option>
          </select>
        </label>
        <label className="order-field"><span>Metode</span>
          <select value={filters.get('method') ?? ''} onChange={(event) => setFilter('method', event.target.value)}>
            <option value="">Semua</option><option value="qris">QRIS</option><option value="transfer">Transfer Bank</option><option value="cod">COD</option>
          </select>
        </label>
        <label className="order-field"><span>Pengiriman</span><select value={filters.get('shipping') ?? ''} onChange={(event) => setFilter('shipping', event.target.value)}>
          <option value="">Semua pengiriman</option><option value="primus">Primus Send</option>
        </select></label>
      </div>

      {error && <div className="order-error" role="alert"><span>{error}</span><button type="button" className="order-button is-outline" onClick={() => setRetry((value) => value + 1)}>Coba lagi</button></div>}
      {toast && <div className="order-toast" role="status">{toast}<button type="button" aria-label="Tutup notifikasi" onClick={() => setToast('')}>Tutup</button></div>}
      {loading && <>
        <div className="order-loading desktop-only" role="status" aria-label="Memuat daftar order">{[1, 2, 3].map((item) => <span key={item} />)}</div>
        <div className="order-loading-cards mobile-only" role="status" aria-label="Memuat daftar order">{[1, 2, 3].map((item) => <span key={item} />)}</div>
      </>}
      {!loading && !error && (
        <>
          {!!result?.data.length && <div className="order-table-scroll">
            <table className="order-table">
              <thead><tr>
                <th>No. Order</th><th>Tanggal</th><th>Pelanggan</th><th>Item</th><th className="numeric">Total</th>
                <th>Metode</th><th>Pembayaran</th><th>Status Order</th><th>SLA</th><th className="sticky-action">Aksi</th>
              </tr></thead>
              <tbody>
                {result?.data.map((order) => <OrderTableRow
                  key={order.id}
                  order={order}
                  working={workingOrderId === order.id}
                  onOpen={openOrder}
                  onVerify={verifyOrder}
                  onAdvance={actOnOrder}
                />)}
              </tbody>
            </table>
          </div>}
          <div className="order-cards">
            {result?.data.map((order) => <OrderCard
              key={order.id}
              order={order}
              working={workingOrderId === order.id}
              onVerify={verifyOrder}
              onAdvance={actOnOrder}
            />)}
          </div>
          {!result?.data.length && <div className="order-empty">
            <strong>{hasFilters ? 'Tidak ada order yang cocok' : 'Belum ada order'}</strong>
            <span>{hasFilters ? 'Hapus filter untuk melihat order lain.' : 'Order akan muncul di sini saat pelanggan membuat pesanan.'}</span>
            {hasFilters && <button type="button" className="order-button is-outline" onClick={resetAllFilters}>Reset filter</button>}
          </div>}
          {!!result?.data.length && <nav className="order-pagination desktop-only" aria-label="Paginasi order">
            <button type="button" className="order-button is-outline" disabled={page <= 1} onClick={() => selectPage(page - 1)}>Sebelumnya</button>
            <span>{rangeStart}–{rangeEnd} dari {total}</span>
            <button type="button" className="order-button is-outline" disabled={page >= lastPage} onClick={() => selectPage(page + 1)}>Berikutnya</button>
          </nav>}
          {!!result?.data.length && page < lastPage && <button type="button" className="order-button is-outline order-load-more mobile-only" disabled={loadingMore} onClick={loadMore}>
            {loadingMore ? 'Memuat...' : 'Muat lagi'}
          </button>}
        </>
      )}

      <dialog
        key={queryString}
        ref={filterDialog}
        className="order-dialog order-filter-sheet"
        aria-labelledby="order-filter-title"
        aria-modal="true"
        onCancel={(event) => { event.preventDefault(); setFiltersOpen(false) }}
        onKeyDown={(event) => {
          if (event.key !== 'Escape') return
          event.preventDefault()
          setFiltersOpen(false)
        }}
      >
        <form className="dialog-content" onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          const next = new URLSearchParams(searchParams)
          for (const key of ['from', 'to', 'payment_status', 'method', 'shipping']) {
            const value = String(form.get(key) ?? '')
            if (value) next.set(key, value)
            else next.delete(key)
          }
          next.delete('page')
          setLoading(true)
          setSearchParams(next)
          setFiltersOpen(false)
        }}>
          <div className="dialog-heading"><h2 id="order-filter-title">Filter order</h2><button type="button" className="order-button is-outline" onClick={() => setFiltersOpen(false)}>Tutup</button></div>
          <div className="order-field order-date-range">
            <span>Rentang tanggal</span>
            <div>
              <label><span>Dari tanggal</span><input name="from" type="date" defaultValue={filters.get('from') ?? defaultRange.from} /></label>
              <label><span>Sampai tanggal</span><input name="to" type="date" defaultValue={filters.get('to') ?? defaultRange.to} /></label>
            </div>
          </div>
          <label className="order-field"><span>Pembayaran</span><select name="payment_status" defaultValue={filters.get('payment_status') ?? ''}>
            <option value="">Semua</option><option value="pending">Pending</option><option value="verification_failed">Verifikasi gagal</option><option value="paid">Lunas</option><option value="refunded">Refund</option>
          </select></label>
          <label className="order-field"><span>Metode</span><select name="method" defaultValue={filters.get('method') ?? ''}>
            <option value="">Semua</option><option value="qris">QRIS</option><option value="transfer">Transfer Bank</option><option value="cod">COD</option>
          </select></label>
          <label className="order-field"><span>Pengiriman</span><select name="shipping" defaultValue={filters.get('shipping') ?? ''}>
            <option value="">Semua pengiriman</option><option value="primus">Primus Send</option>
          </select></label>
          <div className="dialog-actions">
            <button type="button" className="order-button is-outline" onClick={() => {
              const next = new URLSearchParams()
              if (activeStatus !== 'all') next.set('status', activeStatus)
              next.set('from', defaultRange.from)
              next.set('to', defaultRange.to)
              setLoading(true)
              setSearchParams(next)
              setFiltersOpen(false)
            }}>Reset</button>
            <button type="submit" className="order-button is-primary">Terapkan</button>
          </div>
        </form>
      </dialog>
      <ConfirmPaymentDialog
        order={paymentOrder}
        returnFocusRef={paymentTrigger}
        onClose={() => setPaymentOrder(null)}
        onSuccess={(message) => { setRetry((value) => value + 1); setToast(message) }}
        onRecheckFailure={() => setRetry((value) => value + 1)}
      />
    </section>
  )
}
