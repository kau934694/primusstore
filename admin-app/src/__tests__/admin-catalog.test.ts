import { describe, expect, it } from 'vitest'
import type { Category, Product } from '../api/modules'
import {
  categoryTree,
  emptySku,
  emptyVariant,
  priceRange,
  stockLabel,
  stockTotal,
  toSkuPayload,
  validateDraft,
} from '../lib/catalog'

const product = (overrides: Partial<Product> = {}): Product => ({
  id: 1,
  name: 'Megaminx',
  description: null,
  category_id: 2,
  price: 150000,
  weight_grams: 90,
  status: 'active',
  is_active: true,
  variants: [],
  ...overrides,
})

const validDraft = () => ({
  name: 'Megaminx',
  categoryId: 2,
  price: '150000',
  weight: '90',
  images: [{ key: 'image-1', url: '/storage/cube.jpg', is_primary: true, sort_order: 0 }],
  variants: [{
    ...emptyVariant('variant-1'),
    name: 'Standar',
    price: '150000',
    skus: [{ ...emptySku('sku-1'), code: 'MEGA-01', stock_qty: '7', hpp: '120000' }],
  }],
})

describe('admin catalog', () => {
  it('menghitung rentang harga dan total stok dari varian nyata', () => {
    const item = product({
      variants: [
        { id: 1, name: 'Standar', price: 150000, is_active: true, skus: [{ id: 1, code: 'A', variant_id: 1, stock_qty: 7, hpp: null, is_active: true }] },
        { id: 2, name: 'Mahir', price: 219000, is_active: true, skus: [{ id: 2, code: 'B', variant_id: 2, stock_qty: 2, hpp: null, is_active: true }] },
      ],
    })

    expect(priceRange(item).replace(/\u00a0/g, ' ')).toBe('Rp 150.000 - Rp 219.000')
    expect(stockTotal(item)).toBe(9)
    expect(stockLabel(9)).toBe('9')
    expect(stockLabel(2)).toBe('2 Rendah')
    expect(stockLabel(0)).toBe('Habis')
  })

  it('memetakan kategori menjadi dua tingkat', () => {
    const categories: Category[] = [
      { id: 1, name: 'Speedcube', parent_id: null, is_active: true },
      { id: 2, name: '3x3', parent_id: 1, is_active: true },
    ]
    const tree = categoryTree(categories)
    expect(tree).toHaveLength(1)
    expect(tree[0].children.map((child) => child.name)).toEqual(['3x3'])
  })

  it('menolak formulir tanpa gambar dan SKU ganda', () => {
    expect(validateDraft({ ...validDraft(), images: [] })).toBe('Produk wajib memiliki minimal 1 gambar dengan URL.')
    const duplicate = validDraft()
    duplicate.variants[0].skus.push({ ...emptySku('sku-2'), code: 'MEGA-01', stock_qty: '1', hpp: '' })
    expect(validateDraft(duplicate)).toBe('Kode SKU tidak boleh sama.')
    expect(validateDraft(validDraft())).toBeNull()
  })

  it('mengirim HPP kosong sebagai null', () => {
    const sku = { ...emptySku('sku-1'), code: 'MEGA-01', stock_qty: '7', hpp: '' }
    expect(toSkuPayload(sku, 4)).toEqual({
      code: 'MEGA-01', variant_id: 4, stock_qty: 7, hpp: null, is_active: true,
    })
  })
})
