import { useEffect, useState } from 'react'
import { ApiError } from '../api/client'
import { reportApi, type DashboardData, type DashboardPeriod } from '../api/modules'
import {
  barWidth,
  chartGeometry,
  formatRupiah,
  periodLabels,
  statusLabels,
} from '../lib/dashboard'

type ViewState = {
  data: DashboardData | null
  loading: boolean
  error: string | null
}

function KpiCard({ label, value, note, detail, warning }: {
  label: string
  value: string
  note: string
  detail?: string
  warning?: boolean
}) {
  return (
    <article className={`kpi-card${warning ? ' kpi-warning' : ''}`}>
      <div className="kpi-top">
        <span>{label}</span>
        <span className="kpi-note">{note}</span>
      </div>
      <strong className="kpi-value font-price">{value}</strong>
      {detail && <span className="kpi-detail">{detail}</span>}
    </article>
  )
}

export default function DashboardPage() {
  const [period, setPeriod] = useState<DashboardPeriod>('all')
  const [view, setView] = useState<ViewState>({ data: null, loading: true, error: null })
  const [retry, setRetry] = useState(0)

  useEffect(() => {
    const controller = new AbortController()

    reportApi.dashboard(period, controller.signal)
      .then((data) => {
        if (!controller.signal.aborted) setView({ data, loading: false, error: null })
      })
      .catch((cause: unknown) => {
        if (controller.signal.aborted) return
        setView({
          data: null,
          loading: false,
          error: cause instanceof ApiError ? cause.message : 'Tidak dapat memuat dashboard.',
        })
      })

    return () => controller.abort()
  }, [period, retry])

  const changePeriod = (next: DashboardPeriod) => {
    setPeriod(next)
    setView({ data: null, loading: true, error: null })
  }

  const retryNow = () => {
    setView({ data: null, loading: true, error: null })
    setRetry((value) => value + 1)
  }

  const { data, loading, error } = view
  const geometry = chartGeometry(data?.trend ?? [])
  const totalOrders = data?.statuses.reduce((sum, item) => sum + item.count, 0) ?? 0
  const maxUnits = Math.max(...(data?.topProducts.map((item) => item.units) ?? [0]), 1)

  return (
    <section className="page dashboard-page">
      <header className="dashboard-head">
        <div>
          <h1>Dashboard</h1>
          <p className="muted">Ringkasan aktivitas toko</p>
          {loading && data && <p className="refresh-note" role="status">Memperbarui data...</p>}
        </div>
        <label className="period-field">
          <span>Periode</span>
          <select
            aria-label="Periode dashboard"
            value={period}
            onChange={(event) => changePeriod(event.target.value as DashboardPeriod)}
          >
            {(Object.keys(periodLabels) as DashboardPeriod[]).map((key) => (
              <option key={key} value={key}>{periodLabels[key]}</option>
            ))}
          </select>
        </label>
      </header>

      {loading && !data && <p className="state-panel" role="status">Memuat ringkasan dashboard...</p>}

      {error && (
        <div className="error-panel" role="alert">
          <p>{error}</p>
          <button type="button" className="btn btn-primary" onClick={retryNow}>
            Coba lagi
          </button>
        </div>
      )}

      {data && (
        <>
          <section className="kpi-grid" aria-label="Ringkasan metrik utama">
            <KpiCard
              label="Omzet"
              value={formatRupiah(data.kpi.revenue)}
              note="Dibayar"
              detail={`Margin ${formatRupiah(data.kpi.margin)}`}
            />
            <KpiCard label="Order baru" value={String(data.kpi.newOrders)} note="Baru" />
            <KpiCard label="Telat SLA" value={String(data.kpi.lateOrders)} note="Perlu cek" warning />
            <KpiCard label="Tiket CS terbuka" value={String(data.kpi.openTickets)} note="Terbuka" />
          </section>

          <section className="dashboard-grid">
            <article className="panel">
              <header className="panel-head">
                <h2>Omzet per hari</h2>
                <strong className="font-price">{formatRupiah(data.kpi.revenue)}</strong>
              </header>
              {geometry.points ? (
                <div className="chart-scroll">
                  <svg viewBox="0 0 760 220" className="revenue-chart" role="img" aria-label={`Grafik omzet ${periodLabels[period]}`}>
                    {[20, 105, 190].map((y, index) => (
                      <g key={y}>
                        <line x1="64" y1={y} x2="740" y2={y} stroke="var(--color-border)" strokeWidth="1" />
                        <text x="56" y={y + 4} textAnchor="end" className="chart-label">{geometry.yLabels[index]}</text>
                      </g>
                    ))}
                    <polyline
                      fill="none"
                      stroke="var(--color-primary)"
                      strokeWidth="2"
                      strokeLinejoin="round"
                      points={geometry.points}
                    />
                    {geometry.coordinates.map((point, index) => (
                      <circle
                        key={index}
                        cx={point.x}
                        cy={point.y}
                        r={index === geometry.coordinates.length - 1 ? 5 : 3}
                        fill={index === geometry.coordinates.length - 1 ? 'var(--color-accent)' : 'var(--color-primary)'}
                        stroke="var(--color-surface)"
                        strokeWidth="2"
                      />
                    ))}
                    {geometry.xLabels.map((label, index) => (
                      <text
                        key={index}
                        x={label.x}
                        y="210"
                        textAnchor={index === geometry.xLabels.length - 1 ? 'end' : 'middle'}
                        className={index === geometry.xLabels.length - 1 ? 'chart-label chart-label-accent' : 'chart-label'}
                      >
                        {label.label}
                      </text>
                    ))}
                  </svg>
                </div>
              ) : (
                <p className="empty-panel">Belum ada pembayaran pada rentang ini. Pilih periode lain untuk melihat omzet.</p>
              )}
            </article>

            <article className="panel">
              <header className="panel-head">
                <h2>Status order</h2>
                <span className="font-price">Total: {totalOrders}</span>
              </header>
              {totalOrders > 0 ? (
                <div className="status-bar" aria-hidden="true">
                  {data.statuses.filter((item) => item.count > 0).map((item) => (
                    <span
                      key={item.status}
                      className={`status-segment status-${item.status}`}
                      style={{ width: barWidth(item.count, totalOrders) }}
                      title={`${statusLabels[item.status]}: ${item.count}`}
                    />
                  ))}
                </div>
              ) : (
                <p className="empty-panel">Belum ada order pada rentang ini.</p>
              )}
              <ul className="status-list">
                {data.statuses.map((item) => (
                  <li key={item.status}>
                    <span className={`status-badge status-${item.status}`}>{statusLabels[item.status]}</span>
                    <strong className="font-price">{item.count}</strong>
                  </li>
                ))}
              </ul>
              <p className="card-note">Dalam pengiriman: {data.kpi.inTransit} order via Primus Send.</p>
            </article>
          </section>

          <section className="dashboard-grid dashboard-grid-lower">
            <article className="panel">
              <header className="panel-head">
                <h2>Produk terlaris</h2>
                <span>Unit terjual</span>
              </header>
              {data.topProducts.length ? (
                <ul className="product-bars">
                  {data.topProducts.map((product) => (
                    <li key={product.name}>
                      <div className="product-line">
                        <span>{product.name}</span>
                        <strong className="font-price">{product.units}</strong>
                      </div>
                      <span className="product-track" aria-hidden="true">
                        <span className="product-fill" style={{ width: barWidth(product.units, maxUnits) }} />
                      </span>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="empty-panel">Belum ada produk terjual pada periode ini.</p>
              )}
            </article>

            <article className="panel">
              <header className="panel-head">
                <h2>Stok rendah</h2>
                <span>Ambang batas 5 unit</span>
              </header>
              {data.lowStock.length ? (
                <ul className="stock-list">
                  {data.lowStock.map((item) => (
                    <li key={item.code}>
                      <span className="stock-code font-price">{item.code}</span>
                      <span>{item.name}</span>
                      <strong className="font-price">{item.stock}</strong>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="empty-panel">Semua SKU aktif memiliki stok di atas ambang batas.</p>
              )}
            </article>
          </section>
        </>
      )}
    </section>
  )
}
