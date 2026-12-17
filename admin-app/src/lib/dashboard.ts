import type { DashboardData, TrendPoint } from '../api/modules'

export const statusLabels: Record<string, string> = {
  new: 'Baru',
  processing: 'Diproses',
  ready: 'Siap',
  shipped: 'Dikirim',
  delivered: 'Diterima',
  cancelled: 'Dibatalkan',
  refunded: 'Refund',
}

export const periodLabels: Record<DashboardData['period'], string> = {
  all: 'Semua data',
  today: 'Hari ini',
  '7d': '7 hari terakhir',
  '30d': '30 hari terakhir',
}

export function formatRupiah(value: number): string {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(value)
}

export function formatCompact(value: number): string {
  if (value >= 1_000_000) return `Rp${Math.round(value / 1_000_000)}jt`
  if (value >= 1_000) return `Rp${Math.round(value / 1_000)}rb`
  return `Rp${value}`
}

function shortDate(date: string): string {
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' })
    .format(new Date(`${date}T00:00:00`))
}

export interface ChartGeometry {
  points: string
  max: number
  yLabels: string[]
  xLabels: Array<{ x: number; label: string }>
  coordinates: Array<{ x: number; y: number }>
}

export function chartGeometry(trend: TrendPoint[], today = new Date()): ChartGeometry {
  const left = 64
  const right = 740
  const top = 20
  const bottom = 190

  if (trend.length === 0) {
    return { points: '', max: 0, yLabels: ['Rp0'], xLabels: [], coordinates: [] }
  }

  const max = Math.max(...trend.map((point) => point.revenue), 1)
  const xFor = (index: number) => (trend.length === 1 ? (left + right) / 2 : left + (index * (right - left)) / (trend.length - 1))
  const yFor = (value: number) => top + (1 - value / max) * (bottom - top)
  const coordinates = trend.map((point, index) => ({ x: xFor(index), y: yFor(point.revenue) }))
  const indices = [...new Set([0, Math.floor((trend.length - 1) / 2), trend.length - 1])]
  const todayKey = new Intl.DateTimeFormat('en-CA', {
    year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'Asia/Jakarta',
  }).format(today)

  return {
    points: coordinates.map(({ x, y }) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' '),
    max,
    yLabels: [max, max / 2, 0].map((value) => formatCompact(Math.round(value))),
    xLabels: indices.map((index) => ({
      x: xFor(index),
      label: trend[index].date === todayKey ? 'Hari ini' : shortDate(trend[index].date),
    })),
    coordinates,
  }
}

export function barWidth(value: number, max: number): string {
  if (max <= 0 || value <= 0) return '0%'
  return `${Math.max((value / max) * 100, 2)}%`
}
