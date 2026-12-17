import { describe, expect, it } from 'vitest'
import { barWidth, chartGeometry, formatRupiah } from '../lib/dashboard'

describe('admin dashboard', () => {
  it('memetakan omzet nyata ke titik grafik', () => {
    const geometry = chartGeometry([
      { date: '2026-12-16', revenue: 100000 },
      { date: '2026-12-17', revenue: 200000 },
    ], new Date('2026-12-17T12:00:00Z'))

    expect(geometry.max).toBe(200000)
    expect(geometry.points).toBe('64.0,105.0 740.0,20.0')
    expect(geometry.coordinates).toHaveLength(2)
    expect(geometry.xLabels.at(-1)?.label).toBe('Hari ini')
  })

  it('tidak membuat titik saat tidak ada pembayaran', () => {
    const geometry = chartGeometry([])
    expect(geometry.points).toBe('')
    expect(geometry.coordinates).toEqual([])
    expect(geometry.yLabels).toEqual(['Rp0'])
  })

  it('menampilkan rupiah bulat dan lebar batang proporsional', () => {
    expect(formatRupiah(725000).replace(/\u00a0/g, ' ')).toBe('Rp 725.000')
    expect(barWidth(1, 4)).toBe('25%')
    expect(barWidth(0, 4)).toBe('0%')
  })
})
