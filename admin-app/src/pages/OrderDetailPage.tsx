import { useEffect, useRef, useState } from 'react'
import type { FormEvent, ReactNode } from 'react'
import { Link, useParams } from 'react-router-dom'
import type { OrderStatus } from '../../../shared/status'
import { ApiError } from '../api/client'
import { orderApi, type OrderDetail, type OrderStatusValue } from '../api/modules'
import { canAdvanceOrderStatus, nextOrderStep, ORDER_STEP_STATUSES, orderSlaState, refundValidationMessage } from '../lib/orders'
import '../styles/order-admin.css'

const ORDER_LABEL: Record<OrderStatus, string> = {
  new: 'Baru',
  processing: 'Diproses',
  ready: 'Siap-pickup',
  shipped: 'Dikirim',
  delivered: 'Diterima',
  cancelled: 'Dibatalkan',
  refunded: 'Refund',
}
const PAYMENT_LABEL = { pending: 'Pending', paid: 'Lunas', refunded: 'Refund', cancelled: 'Dibatalkan' } as const
const METHOD_LABEL = { qris: 'QRIS', transfer: 'Transfer Bank', cod: 'COD' } as const

const ACTION_LABEL: Partial<Record<OrderStatus, string>> = {
  new: 'Tandai Diproses',
  processing: 'Tandai Siap-pickup',
  ready: 'Tandai Dikirim',
  shipped: 'Tandai Diterima',
}

const currency = (amount: number) => `Rp${new Intl.NumberFormat('id-ID').format(amount)}`
const dateTime = (value: string | null) => {
  if (!value) return 'Belum tercatat'
  const date = new Date(value)
  const dayMonth = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', timeZone: 'Asia/Jakarta' }).format(date)
  const time = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(date)
  return `${dayMonth} ${time}`
}
const monoClock = (value: string) =>
  `${new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(new Date(value))} WIB`
function StatusBadge({ status, label }: { status: string; label?: string }) {
  const text = label ?? (status in ORDER_LABEL ? ORDER_LABEL[status as OrderStatus] : status)
  return <span className={`order-badge is-status-${status}`}>{text}</span>
}

function SlaClock({ order }: { order: OrderDetail }) {
  const [now, setNow] = useState(() => Date.now())
  useEffect(() => {
    if (!order.created_at || order.ready_at || !['new', 'processing', 'ready'].includes(order.status)) return
    const timer = window.setInterval(() => setNow(Date.now()), 1000)
    return () => window.clearInterval(timer)
  }, [order.created_at, order.ready_at, order.status])
  if (!order.created_at) return <span className="sla-badge">-</span>
  const elapsed = Math.floor(((order.ready_at ? new Date(order.ready_at).getTime() : now) - new Date(order.created_at).getTime()) / 1000)
  const state = orderSlaState(order.status, elapsed)
  if (state === 'none') return <span className="sla-badge">-</span>
  if (state === 'late') {
    const lateBy = Math.max(1, elapsed - 900)
    const minutes = String(Math.floor(lateBy / 60)).padStart(2, '0')
    const seconds = String(lateBy % 60).padStart(2, '0')
    return <span className="sla-badge is-late">Telat +{minutes}:{seconds}</span>
  }
  if (state === 'done') return <span className="sla-badge is-good">Tepat</span>
  const remainingSeconds = Math.max(0, 900 - elapsed)
  const remaining = `${String(Math.floor(remainingSeconds / 60)).padStart(2, '0')}:${String(remainingSeconds % 60).padStart(2, '0')}`
  return <span className="sla-badge is-countdown">Sisa {remaining}</span>
}

function Accordion({
  title,
  badge,
  children,
  defaultOpen = false,
}: {
  title: string
  badge?: string
  children: ReactNode
  defaultOpen?: boolean
}) {
  return (
    <details className="order-accordion" open={defaultOpen}>
      <summary><span className="accordion-title">{title}</span>{badge && <span className="order-badge is-info">{badge}</span>}<span className="accordion-chevron" aria-hidden="true">⌄</span></summary>
      <div className="accordion-body">{children}</div>
    </details>
  )
}

function Dialog({
  open,
  title,
  onClose,
  children,
  className = '',
}: {
  open: boolean
  title: string
  onClose: () => void
  children: ReactNode
  className?: string
}) {
  const ref = useRef<HTMLDialogElement>(null)
  useEffect(() => {
    if (open && ref.current && !ref.current.open) ref.current.showModal()
    if (!open && ref.current?.open) ref.current.close()
  }, [open])
  return (
    <dialog
      ref={ref}
      className={`order-dialog ${className}`}
      aria-label={title}
      onKeyDown={(event) => {
        if (event.key === 'Escape') {
          event.preventDefault()
          onClose()
        }
      }}
      onCancel={(event) => { event.preventDefault(); onClose() }}
    >
      {children}
    </dialog>
  )
}

function RefundForm({
  busy,
  error,
  onCancel,
  onSubmit,
}: {
  busy: boolean
  error: string
  onCancel: () => void
  onSubmit: (category: string, detail: string) => void
}) {
  return (
    <form className="refund-form" onSubmit={(event) => {
      event.preventDefault()
      const form = new FormData(event.currentTarget)
      onSubmit(String(form.get('category')), String(form.get('detail')))
    }}>
      <label className="order-field"><span>Kategori Alasan <b>*</b></span>
        <select name="category" required defaultValue="">
          <option value="" disabled>Pilih kategori</option>
          <option value="stok">Stok varian kosong</option>
          <option value="pelanggan">Permintaan pelanggan</option>
          <option value="kualitas">Masalah kualitas</option>
          <option value="lainnya">Lainnya</option>
        </select>
      </label>
      <label className="order-field"><span>Detail Alasan <b>*</b></span>
        <textarea name="detail" required minLength={5} maxLength={1000} placeholder="Jelaskan alasan refund" />
      </label>
      {error && <p className="order-inline-error" role="alert">{error}</p>}
      <div className="dialog-actions">
        <button type="button" className="order-button is-outline" disabled={busy} onClick={onCancel}>Batal</button>
        <button type="submit" className="order-button is-danger" disabled={busy}>{busy ? 'Menyimpan...' : 'Konfirmasi Refund'}</button>
      </div>
    </form>
  )
}

export default function OrderDetailPage() {
  const { orderNo = '' } = useParams()
  const [order, setOrder] = useState<OrderDetail | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [actionError, setActionError] = useState('')
  const [retry, setRetry] = useState(0)
  const [busy, setBusy] = useState(false)
  const [note, setNote] = useState('')
  const [trackingOpen, setTrackingOpen] = useState(false)
  const [refundOpen, setRefundOpen] = useState(false)
  const [cancelOpen, setCancelOpen] = useState(false)
  const [paymentOpen, setPaymentOpen] = useState(false)
  const [recheckMessage, setRecheckMessage] = useState('')
  const [refundError, setRefundError] = useState('')
  const [mobileViewport, setMobileViewport] = useState(() =>
    typeof window !== 'undefined' && window.matchMedia('(max-width: 760px)').matches,
  )

  useEffect(() => {
    let active = true
    orderApi.get(orderNo).then((data) => {
      if (!active) return
      setOrder(data)
      setError('')
      setLoading(false)
    }).catch((cause: unknown) => {
      if (!active) return
      setError(cause instanceof ApiError ? cause.message : 'Detail order tidak dapat dimuat.')
      setLoading(false)
    })
    return () => { active = false }
  }, [orderNo, retry])

  useEffect(() => {
    const media = window.matchMedia('(max-width: 760px)')
    const update = (event: MediaQueryListEvent) => setMobileViewport(event.matches)
    media.addEventListener('change', update)
    return () => media.removeEventListener('change', update)
  }, [])

  if (error) return <section className="page order-page"><div className="order-error" role="alert"><span>{error}</span><button type="button" className="order-button is-outline" onClick={() => { setError(''); setLoading(true); setRetry((value) => value + 1) }}>Coba lagi</button></div></section>
  if (loading || !order || order.order_no !== orderNo) return <section className="page order-page"><p className="state-panel" role="status">Memuat detail order...</p></section>

  const currentStep = ORDER_STEP_STATUSES.indexOf(order.status)
  const nextStatus = nextOrderStep(order.status)
  const canCancel = ['new', 'processing', 'ready'].includes(order.status) && order.payment?.status !== 'paid'
  const canRefund = order.payment?.status === 'paid' && !['cancelled', 'refunded'].includes(order.status)
  const shortNo = order.order_no.replace(/^PS-/, 'PRM-')
  const totalItems = order.items.reduce((total, item) => total + item.qty, 0)
  const totalWeight = order.items.reduce((total, item) => total + item.weight_grams * item.qty, 0)
  const statusTimestamp = (status: OrderStatus) => status === 'new'
    ? order.created_at
    : order.audit.find((entry) => entry.action === 'status_changed' && entry.after?.status === status)?.at

  const refresh = () => setRetry((value) => value + 1)
  const showError = (cause: unknown, fallback: string) =>
    setActionError(cause instanceof ApiError ? cause.message : fallback)

  const updateStatus = async (target: OrderStatusValue) => {
    setBusy(true)
    setActionError('')
    try {
      await orderApi.updateStatus(order.order_no, { status: target, note })
      setNote('')
      refresh()
    } catch (cause) {
      showError(cause, 'Status order gagal diperbarui.')
    } finally {
      setBusy(false)
    }
  }

  const markPaid = async () => {
    setBusy(true)
    setActionError('')
    try {
      await orderApi.markPaid(order.order_no)
      setPaymentOpen(false)
      refresh()
    } catch (cause) {
      showError(cause, 'Pembayaran gagal diverifikasi.')
    } finally {
      setBusy(false)
    }
  }

  const recheckPayment = async () => {
    setBusy(true)
    setRecheckMessage('')
    try {
      await orderApi.recheckPayment(order.order_no)
      setRecheckMessage('Status pembayaran berhasil diperbarui.')
      refresh()
    } catch (cause) {
      setRecheckMessage(cause instanceof ApiError ? cause.message : 'Verifikasi API gagal.')
      if (cause instanceof ApiError && cause.code === 'PAYMENT_API_UNAVAILABLE') refresh()
    } finally {
      setBusy(false)
    }
  }

  const submitRefund = async (category: string, detail: string) => {
    const validationMessage = refundValidationMessage(category, detail)
    if (validationMessage) {
      setRefundError(validationMessage)
      return
    }
    setBusy(true)
    setRefundError('')
    try {
      await orderApi.refund(order.order_no, { category, detail })
      setRefundOpen(false)
      refresh()
    } catch (cause) {
      setRefundError(cause instanceof ApiError ? cause.message : 'Refund gagal diproses.')
    } finally {
      setBusy(false)
    }
  }

  const submitCancel = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    setBusy(true)
    setActionError('')
    try {
      await orderApi.cancel(order.order_no, {
        reason: String(form.get('reason')),
        detail: String(form.get('detail')),
      })
      setCancelOpen(false)
      refresh()
    } catch (cause) {
      showError(cause, 'Order gagal dibatalkan.')
    } finally {
      setBusy(false)
    }
  }

  const submitTracking = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    setBusy(true)
    setActionError('')
    try {
      await orderApi.addTracking(order.order_no, {
        note: String(form.get('note')),
        location: String(form.get('location') ?? ''),
        courier_id: form.get('courier_id') ? Number(form.get('courier_id')) : undefined,
      })
      setTrackingOpen(false)
      refresh()
    } catch (cause) {
      showError(cause, 'Update tracking gagal disimpan.')
    } finally {
      setBusy(false)
    }
  }

  const paymentIsPending = order.payment?.status === 'pending'
  const paymentPanel = (
    <section className="order-side-card">
      <header className="order-card-heading"><h2>Pembayaran</h2>{order.payment && <StatusBadge status={order.payment.status} label={order.payment.api_verification_failed ? 'Verifikasi API gagal, cek manual' : PAYMENT_LABEL[order.payment.status]} />}</header>
      <dl className="order-definition-list">
        <div><dt>Metode</dt><dd>{order.payment ? METHOD_LABEL[order.payment.method] : 'Belum tercatat'}</dd></div>
        <div><dt>Dibayar pada</dt><dd className="mono">{dateTime(order.payment?.paid_at ?? null)}</dd></div>
      </dl>
      <div className="order-inline-actions">
        <button type="button" className="order-button is-outline" disabled={!paymentIsPending || order.payment?.method === 'cod' || (order.payment?.method === 'transfer' && !order.payment.api_verification_failed) || busy} onClick={() => setPaymentOpen(true)}>Tandai Lunas</button>
        {order.payment?.method === 'transfer' && <button type="button" className="order-button is-outline" disabled={busy || !paymentIsPending} onClick={recheckPayment}>Cek Ulang API</button>}
      </div>
      {recheckMessage && <p className="order-helper" role="status">{recheckMessage}</p>}
    </section>
  )

  const customerPanel = (
    <section className="order-side-card">
      <header className="order-card-heading"><h2>Pelanggan &amp; Alamat</h2><span className="order-badge is-info">{order.customer.zone ?? 'Zona belum tercatat'}</span></header>
      <strong>{order.customer.name ?? 'Pelanggan'}</strong>
      <p className="mono">{order.customer.phone ?? 'Telepon belum tercatat'}</p>
      <p>{[order.customer.address, order.customer.city].filter(Boolean).join(', ') || 'Alamat belum tersedia'}</p>
    </section>
  )

  const trackingPanel = (
    <section className="order-detail-card">
      <header className="order-card-heading">
        <h2>Tracking Primus Send</h2>
        <span className={`order-badge ${order.tracking_updates.length < 2 ? 'is-warning' : 'is-info'}`}>{order.tracking_updates.length} update</span>
        <button type="button" className="order-button is-outline desktop-only" onClick={() => setTrackingOpen((open) => !open)}>+ Tambah Update</button>
      </header>
      {order.tracking_updates.length < 2 && <p className="order-helper">Minimal 2 pembaruan tracking per order.</p>}
      <form className={`tracking-form ${trackingOpen ? 'is-open' : ''}`} onSubmit={submitTracking}>
        <label className="order-field"><span>Layanan Kurir</span><select name="courier_id" defaultValue={order.shipment?.courier_id ?? ''}>
          <option value="">Pilih kurir Primus Send</option>
          {order.couriers.map((courier) => <option key={courier.id} value={courier.id}>{courier.name}</option>)}
        </select></label>
        <label className="order-field"><span>Update tracking</span><input name="note" required minLength={3} maxLength={1000} placeholder="Contoh: Paket dikemas dan lolos QC" /></label>
        <label className="order-field"><span>Lokasi (opsional)</span><input name="location" maxLength={190} placeholder="Gudang / lokasi kurir" /></label>
        <div className="tracking-form-actions">
          <button type="button" className="order-button is-outline mobile-only" onClick={() => setTrackingOpen((open) => !open)}>Batal</button>
          <button type="submit" className="order-button is-outline" disabled={busy}>Simpan Update</button>
        </div>
      </form>
      <ol className="tracking-timeline">
        {order.tracking_updates.map((update, index) => (
          <li key={update.id} className={index === 0 ? 'is-latest' : ''}>
            <time className="mono">{dateTime(update.created_at)}</time>
            <strong>{update.note}</strong>
            <span>{[update.location, update.actor].filter(Boolean).join(' · ') || 'Primus Send'}</span>
          </li>
        ))}
        {!order.tracking_updates.length && <li className="tracking-empty">Belum ada pembaruan tracking.</li>}
      </ol>
      <button type="button" className="order-button is-outline tracking-add-mobile mobile-only" onClick={() => setTrackingOpen((open) => !open)}>+ Tambah Update</button>
    </section>
  )

  return (
    <section className="page order-page order-detail-page">
      <nav className="order-breadcrumb desktop-only" aria-label="Breadcrumb"><Link to="/orders">Order</Link><span aria-hidden="true">›</span><span className="mono">#{shortNo}</span></nav>
      <header className="order-detail-head">
        <div className="order-detail-heading">
          <Link className="order-back mobile-only" to="/orders" aria-label="Kembali ke daftar order">‹</Link>
          <div>
            <h1 className="mono">#{shortNo}</h1>
            <p>{dateTime(order.created_at)}{order.created_at ? ' WIB' : ''}</p>
          </div>
        </div>
        <div className="order-detail-statuses">
          <StatusBadge status={order.status} label={`Order: ${ORDER_LABEL[order.status]}`} />
          {order.payment &&           <StatusBadge status={order.payment.status} label={`Pembayaran: ${PAYMENT_LABEL[order.payment.status]}`} />}
          <SlaClock order={order} />
        </div>
        <div className="order-detail-actions desktop-only">
          <button type="button" className="order-button is-outline" onClick={() => window.print()}>Cetak Invoice</button>
          {canCancel && <button type="button" className="order-button is-danger-outline" onClick={() => setCancelOpen(true)}>Batalkan Order</button>}
        </div>
        <button type="button" className="order-button is-outline order-print-mobile mobile-only" aria-label="Cetak invoice" onClick={() => window.print()}>Cetak</button>
      </header>

      {actionError && <div className="order-error" role="alert"><span>{actionError}</span><button type="button" onClick={() => setActionError('')} aria-label="Tutup pesan">Tutup</button></div>}

      <div className="order-detail-grid">
        <div className="order-detail-main">
          <Accordion title="Status Order" defaultOpen>
            <div className="status-stepper">
              {ORDER_STEP_STATUSES.map((status, index) => {
                const isDone = currentStep >= 0 && index < currentStep
                const isCurrent = status === order.status
                const isNext = status === nextStatus
                const canAdvance = isNext && canAdvanceOrderStatus(order.status, status)
                const timestamp = statusTimestamp(status)
                return (
                  <div key={status} className={`status-step ${isDone ? 'is-done' : ''} ${isCurrent ? 'is-current' : ''} ${isNext ? 'is-next' : ''}`}>
                    <span className="step-marker">{isDone ? <span className="material-symbols-outlined" aria-hidden="true">check</span> : index + 1}</span>
                    <div className="step-copy"><strong>{index + 1}. {ORDER_LABEL[status]}</strong><span>{timestamp ? `${monoClock(timestamp)} · ${isCurrent ? 'Status saat ini' : isDone ? 'Order diperbarui' : 'Update status'}` : isCurrent ? 'Status saat ini' : isDone ? 'Selesai' : isNext ? 'Langkah berikutnya' : 'Menunggu langkah sebelumnya'}</span></div>
                    <span className={`step-state ${isDone ? 'is-done' : isCurrent ? 'is-current' : isNext ? 'is-next' : ''}`}>{isDone ? 'Selesai' : isCurrent ? 'Aktif' : isNext ? 'Berikutnya' : ''}</span>
                    {canAdvance && <button type="button" className="step-action mobile-only" disabled={busy} onClick={() => updateStatus(status)}>{ACTION_LABEL[order.status]}</button>}
                  </div>
                )
              })}
            </div>
            <p className="order-helper desktop-only">Hanya langkah berikutnya yang aktif.</p>
            <label className="order-field status-note"><span>Catatan status (opsional)</span><textarea value={note} onChange={(event) => setNote(event.target.value)} maxLength={1000} placeholder="Contoh: Paket sudah dicek QC dan disegel rapi." /></label>
            {nextStatus && <button type="button" className="order-button is-primary status-submit desktop-only" disabled={busy} onClick={() => updateStatus(nextStatus)}>{busy ? 'Menyimpan...' : ACTION_LABEL[order.status]}</button>}
          </Accordion>

          <Accordion title="Item Pesanan" badge={`${totalItems} item · ${totalWeight} g`} defaultOpen>
            <div className="order-items-desktop">
              <table className="order-item-table"><thead><tr><th>Produk</th><th>Varian</th><th>SKU</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody>{order.items.map((item) => <tr key={item.id}>
                  <td><span className="product-placeholder" aria-hidden="true">▦</span><strong>{item.product}</strong></td>
                  <td>{item.variant ?? 'Standar'}</td><td className="mono">{item.sku ?? 'SKU belum tercatat'}</td><td>{item.qty}</td>
                  <td className="mono">{currency(item.unit_price)}</td><td className="mono">{currency(item.subtotal)}</td>
                </tr>)}</tbody>
              </table>
            </div>
            <div className="order-items-mobile">{order.items.map((item) => <article className="mobile-order-item" key={item.id}>
              <span className="product-placeholder" aria-hidden="true">▦</span><div className="mobile-order-item-content">
                <strong>{item.product}</strong><span>{item.variant ?? 'Standar'}</span><span className="mono">{item.sku ?? 'SKU belum tercatat'}</span>
                <div><span className="mono">{item.qty} × {currency(item.unit_price)}</span><strong className="mono">{currency(item.subtotal)}</strong></div>
              </div>
            </article>)}</div>
            <dl className="order-totals">
              <div><dt>Subtotal</dt><dd className="mono">{currency(order.subtotal)}</dd></div>
              <div><dt>Ongkir (Primus Send)</dt><dd className="mono">{currency(order.shipping_cost)}</dd></div>
              <div><dt>Diskon voucher{order.voucher_code ? ` (${order.voucher_code})` : ''}</dt><dd className="mono is-discount">{order.discount ? `-${currency(order.discount)}` : currency(0)}</dd></div>
              <div className="total-line"><dt>Total</dt><dd className="mono">{currency(order.total)}</dd></div>
            </dl>
          </Accordion>

          <Accordion title="Tracking Primus Send" badge={`${order.tracking_updates.length} update`} defaultOpen>{trackingPanel}</Accordion>
          <div className="order-side-mobile mobile-only">
            <Accordion title="Pembayaran" badge={`${order.payment ? METHOD_LABEL[order.payment.method] : 'N/A'} · ${order.payment ? PAYMENT_LABEL[order.payment.status] : 'N/A'}`}>{paymentPanel}</Accordion>
            <Accordion title="Pelanggan & Alamat" badge={order.customer.zone ?? 'Zona belum tercatat'}>{customerPanel}</Accordion>
            <Accordion title="Riwayat Audit">{auditPanel(order)}</Accordion>
          </div>
        </div>

        <aside className="order-detail-side">
          {paymentPanel}
          {customerPanel}
          <section className="order-side-card">
            <header className="order-card-heading"><h2>Riwayat Audit</h2><span aria-hidden="true">◷</span></header>
            {auditPanel(order)}
          </section>
          {canRefund && <button type="button" className="order-button is-danger-outline refund-trigger" onClick={() => setRefundOpen(true)}>Refund</button>}
          {refundOpen && !mobileViewport && <section className="refund-panel desktop-only">
            <header className="order-card-heading"><h2>Alasan Refund Wajib</h2><span className="mono">#{shortNo}</span></header>
            <RefundForm busy={busy} error={refundError} onCancel={() => { setRefundOpen(false); setRefundError('') }} onSubmit={submitRefund} />
          </section>}
        </aside>
      </div>

      <div className="order-sticky-actions mobile-only">
        {canCancel && <button type="button" className="order-button is-danger-outline" onClick={() => setCancelOpen(true)}>Batalkan</button>}
        {nextStatus && <button type="button" className="order-button is-primary" disabled={busy} onClick={() => updateStatus(nextStatus)}>{busy ? 'Menyimpan...' : ACTION_LABEL[order.status]}</button>}
        {paymentIsPending && order.payment?.method === 'transfer' && !order.payment.api_verification_failed && <button type="button" className="order-button is-outline" disabled={busy} onClick={recheckPayment}>Cek Ulang API</button>}
        {paymentIsPending && order.payment?.method !== 'cod' && (order.payment?.method !== 'transfer' || order.payment.api_verification_failed) && <button type="button" className="order-button is-primary" onClick={() => setPaymentOpen(true)}>Tandai Lunas</button>}
        {canRefund && <button type="button" className="order-button is-danger" onClick={() => setRefundOpen(true)}>Refund</button>}
      </div>

      <Dialog open={paymentOpen} title="Konfirmasi pembayaran" onClose={() => setPaymentOpen(false)}>
        <div className="dialog-content"><h2>Tandai Lunas?</h2><span className="order-badge is-warning">{order.payment?.method === 'transfer' ? 'Transfer Bank' : order.payment?.method.toUpperCase()} Pending</span>
          <p className="mono">#{shortNo} / {currency(order.total)}</p>
          <p>Pastikan dana telah masuk ke rekening Primus Store sebelum menandai pesanan ini lunas.</p>
          {actionError && <p className="order-inline-error" role="alert">{actionError}</p>}
          <div className="dialog-actions"><button type="button" className="order-button is-outline" disabled={busy} onClick={() => setPaymentOpen(false)}>Batal</button><button type="button" className="order-button is-primary" disabled={busy} onClick={markPaid}>{busy ? 'Menyimpan...' : 'Tandai Lunas'}</button></div>
        </div>
      </Dialog>
      <Dialog open={cancelOpen} title="Batalkan order" onClose={() => setCancelOpen(false)}>
        <form className="dialog-content" onSubmit={submitCancel}><h2>Batalkan Order</h2>
          <label className="order-field"><span>Kategori alasan <b>*</b></span><select name="reason" required defaultValue=""><option value="" disabled>Pilih alasan</option><option value="stok">Stok</option><option value="pelanggan">Pelanggan</option><option value="sistem">Sistem</option></select></label>
          <label className="order-field"><span>Detail alasan <b>*</b></span><textarea name="detail" required minLength={5} maxLength={1000} /></label>
          {actionError && <p className="order-inline-error" role="alert">{actionError}</p>}
          <div className="dialog-actions"><button type="button" className="order-button is-outline" disabled={busy} onClick={() => setCancelOpen(false)}>Batal</button><button type="submit" className="order-button is-danger" disabled={busy}>{busy ? 'Menyimpan...' : 'Konfirmasi Pembatalan'}</button></div>
        </form>
      </Dialog>
      <Dialog open={refundOpen && mobileViewport} title="Konfirmasi refund" onClose={() => setRefundOpen(false)} className="mobile-refund-dialog">
        <div className="dialog-content"><h2>Alasan Refund Wajib</h2><p className="mono">#{shortNo}</p>
          <RefundForm busy={busy} error={refundError} onCancel={() => { setRefundOpen(false); setRefundError('') }} onSubmit={submitRefund} />
        </div>
      </Dialog>
    </section>
  )
}

function auditPanel(order: OrderDetail) {
  const actionLabel: Record<string, string> = {
    status_changed: 'Status order diperbarui',
    mark_paid: 'Pembayaran diverifikasi',
    refund: 'Refund diproses',
    cancel: 'Order dibatalkan',
    tracking_updated: 'Tracking diperbarui',
  }
  return order.audit.length ? (
    <ol className="audit-list">{order.audit.map((entry, index) => (
      <li key={`${entry.action}-${entry.at}-${index}`}>
        <span>{actionLabel[entry.action] ?? entry.action.replaceAll('_', ' ')} · {entry.actor}</span>
        <time className="mono">{dateTime(entry.at)}</time>
      </li>
    ))}</ol>
  ) : <p className="order-helper">Belum ada riwayat audit untuk order ini.</p>
}
