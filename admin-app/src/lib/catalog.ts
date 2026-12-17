import type { Category, Product, ProductImage, Variant } from '../api/modules'
import { formatRupiah } from './dashboard'

export interface DraftImage extends ProductImage {
  key: string
}

export interface DraftSku {
  key: string
  id?: number
  code: string
  stock_qty: string
  hpp: string
  is_active: boolean
}

export interface DraftVariant {
  key: string
  id?: number
  name: string
  price: string
  is_active: boolean
  tag_ids: number[]
  skus: DraftSku[]
}

export function priceRange(product: Product): string {
  const prices = product.variants
    ?.filter((variant) => variant.is_active)
    .map((variant) => Number(variant.price))
    .filter((price) => Number.isFinite(price)) ?? []
  const values = prices.length ? prices : [Number(product.price)]
  const low = Math.min(...values)
  const high = Math.max(...values)
  return low === high ? formatRupiah(low) : `${formatRupiah(low)} - ${formatRupiah(high)}`
}

export function stockTotal(product: Product): number {
  return product.variants?.reduce(
    (sum, variant) => sum + (variant.skus ?? []).reduce((total, sku) => total + sku.stock_qty, 0),
    0,
  ) ?? 0
}

export function stockLabel(total: number): string {
  if (total === 0) return 'Habis'
  if (total <= 5) return `${total} Rendah`
  return String(total)
}

export function categoryTree(categories: Category[]) {
  const roots = categories.filter((category) => category.parent_id === null)
  return roots.map((parent) => ({
    parent,
    children: categories.filter((category) => category.parent_id === parent.id),
  }))
}

export function productCounts(products: Product[]): Record<number, number> {
  return products.reduce<Record<number, number>>((counts, product) => {
    counts[product.category_id] = (counts[product.category_id] ?? 0) + 1
    return counts
  }, {})
}

export function validateDraft(input: {
  name: string
  categoryId: number
  price: string
  weight: string
  images: DraftImage[]
  variants: DraftVariant[]
}): string | null {
  if (!input.name.trim()) return 'Nama produk wajib diisi.'
  if (!input.categoryId) return 'Kategori wajib dipilih.'
  if (!Number.isInteger(Number(input.price)) || Number(input.price) < 0) return 'Harga harus bilangan bulat Rp.'
  if (!Number.isInteger(Number(input.weight)) || Number(input.weight) < 0) return 'Berat harus bilangan bulat gram.'
  if (!input.images.length || input.images.some((image) => !image.url.trim())) return 'Produk wajib memiliki minimal 1 gambar dengan URL.'

  const names = input.variants.map((variant) => variant.name.trim())
  if (names.some((name) => !name)) return 'Nama varian wajib diisi.'
  if (new Set(names).size !== names.length) return 'Nama varian tidak boleh sama.'
  if (input.variants.some((variant) => !Number.isInteger(Number(variant.price)) || Number(variant.price) < 0)) {
    return 'Harga varian harus bilangan bulat Rp.'
  }

  const codes = input.variants.flatMap((variant) => variant.skus.map((sku) => sku.code.trim()))
  if (codes.some((code) => !code)) return 'Kode SKU wajib diisi.'
  if (new Set(codes).size !== codes.length) return 'Kode SKU tidak boleh sama.'
  if (input.variants.some((variant) => variant.skus.some((sku) => !Number.isInteger(Number(sku.stock_qty)) || Number(sku.stock_qty) < 0))) {
    return 'Stok SKU harus bilangan bulat dan tidak negatif.'
  }
  return null
}

export function toVariantPayload(variant: DraftVariant) {
  return {
    name: variant.name.trim(),
    price: Number(variant.price),
    is_active: variant.is_active,
    tag_ids: variant.tag_ids,
  }
}

export function toSkuPayload(sku: DraftSku, variantId: number) {
  return {
    code: sku.code.trim(),
    variant_id: variantId,
    stock_qty: Number(sku.stock_qty),
    hpp: sku.hpp.trim() === '' ? null : Number(sku.hpp),
    is_active: sku.is_active,
  }
}

export function emptyVariant(key: string): DraftVariant {
  return { key, name: '', price: '0', is_active: true, tag_ids: [], skus: [] }
}

export function emptySku(key: string): DraftSku {
  return { key, code: '', stock_qty: '0', hpp: '', is_active: true }
}

export function mapImages(images: ProductImage[] | undefined): DraftImage[] {
  return (images ?? []).map((image, index) => ({
    ...image,
    key: image.id ? `image-${image.id}` : `image-new-${index}`,
    is_primary: Boolean(image.is_primary),
    sort_order: image.sort_order ?? index,
  }))
}

export function mapVariants(variants: Variant[] | undefined): DraftVariant[] {
  return (variants ?? []).map((variant, index) => ({
    key: `variant-${variant.id ?? `new-${index}`}`,
    id: variant.id,
    name: variant.name,
    price: String(variant.price),
    is_active: variant.is_active,
    tag_ids: (variant.tags ?? []).map((tag) => tag.id),
    skus: (variant.skus ?? []).map((sku, skuIndex) => ({
      key: `sku-${sku.id ?? `new-${skuIndex}`}`,
      id: sku.id,
      code: sku.code,
      variant_id: sku.variant_id,
      stock_qty: String(sku.stock_qty),
      hpp: sku.hpp === null ? '' : String(sku.hpp),
      is_active: sku.is_active,
    })),
  }))
}
