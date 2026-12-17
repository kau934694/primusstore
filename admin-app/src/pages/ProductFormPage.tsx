import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { ApiError } from '../api/client'
import {
  categoryApi,
  imageApi,
  productApi,
  skuApi,
  tagApi,
  variantApi,
  type Tag,
} from '../api/modules'
import {
  emptySku,
  emptyVariant,
  mapImages,
  mapVariants,
  toSkuPayload,
  toVariantPayload,
  validateDraft,
  type DraftImage,
  type DraftSku,
  type DraftVariant,
} from '../lib/catalog'

interface Draft {
  name: string
  description: string
  categoryId: number
  price: string
  weight: string
  status: 'active' | 'inactive'
  images: DraftImage[]
  variants: DraftVariant[]
}

const tagGroups: Array<{ type: Tag['type']; label: string }> = [
  { type: 'difficulty', label: 'Level' },
  { type: 'material', label: 'Bahan' },
  { type: 'other', label: 'Lainnya' },
]

export default function ProductFormPage() {
  const { id } = useParams()
  const productId = id && id !== 'new' ? Number(id) : null
  const navigate = useNavigate()
  const [draft, setDraft] = useState<Draft>({
    name: '',
    description: '',
    categoryId: 0,
    price: '0',
    weight: '0',
    status: 'active',
    images: [{ key: 'image-new-0', url: '', is_primary: true, sort_order: 0 }],
    variants: [],
  })
  const [categories, setCategories] = useState<{ id: number; name: string }[]>([])
  const [tags, setTags] = useState<Tag[]>([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [imageError, setImageError] = useState<string | null>(null)
  const [uploading, setUploading] = useState(false)
  const [loadRetry, setLoadRetry] = useState(0)

  useEffect(() => {
    let canceled = false
    const timer = window.setTimeout(() => {
      setLoading(true)
      setError(null)
      Promise.all([
        categoryApi.list(),
        tagApi.list(),
        productId ? productApi.get(productId, true) : Promise.resolve(null),
      ]).then(([cats, tagList, product]) => {
        if (canceled) return
        setCategories(cats)
        setTags(tagList.filter((tag) => tag.is_active))
        if (product) {
          setDraft({
            name: product.name,
            description: product.description ?? '',
            categoryId: product.category_id,
            price: String(product.price),
            weight: String(product.weight_grams),
            status: product.status,
            images: mapImages(product.images),
            variants: mapVariants(product.variants),
          })
        }
        setLoading(false)
      }).catch((cause: unknown) => {
        if (canceled) return
        setError(cause instanceof ApiError ? cause.message : 'Tidak dapat memuat formulir produk.')
        setLoading(false)
      })
    }, 0)
    return () => {
      canceled = true
      window.clearTimeout(timer)
    }
  }, [productId, loadRetry])

  const setField = <K extends keyof Draft>(key: K, value: Draft[K]) => {
    setDraft((current) => ({ ...current, [key]: value }))
  }

  const patchImage = (key: string, patch: Partial<DraftImage>) => {
    setDraft((current) => ({
      ...current,
      images: current.images.map((image) => image.key === key ? { ...image, ...patch } : image),
    }))
  }

  const uploadFirstImage = async (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    event.target.value = ''
    if (!file) return
    setUploading(true)
    setImageError(null)
    try {
      const url = await imageApi.upload(file)
      setDraft((current) => {
        if (!current.images.length) {
          return { ...current, images: [{ key: `image-new-${Date.now()}`, url, is_primary: true, sort_order: 0 }] }
        }
        return {
          ...current,
          images: current.images.map((image, index) => index === 0
            ? { ...image, url, is_primary: true }
            : { ...image, is_primary: false }),
        }
      })
    } catch (cause) {
      setImageError(cause instanceof ApiError ? cause.message : 'Gagal mengunggah gambar.')
    } finally {
      setUploading(false)
    }
  }

  const patchVariant = (key: string, patch: Partial<DraftVariant>) => {
    setDraft((current) => ({
      ...current,
      variants: current.variants.map((variant) => variant.key === key ? { ...variant, ...patch } : variant),
    }))
  }

  const patchSku = (variantKey: string, skuKey: string, patch: Partial<DraftSku>) => {
    setDraft((current) => ({
      ...current,
      variants: current.variants.map((variant) => variant.key === variantKey ? {
        ...variant,
        skus: variant.skus.map((sku) => sku.key === skuKey ? { ...sku, ...patch } : sku),
      } : variant),
    }))
  }

  const addSku = (variantKey: string) => {
    const sku = emptySku(`sku-new-${Date.now()}`)
    setDraft((current) => ({
      ...current,
      variants: current.variants.map((variant) => variant.key === variantKey
        ? { ...variant, skus: [...variant.skus, sku] }
        : variant),
    }))
  }

  const save = async (event: React.FormEvent) => {
    event.preventDefault()
    const problem = validateDraft(draft)
    if (problem) {
      setError(problem)
      return
    }
    setSaving(true)
    setError(null)
    try {
      const payload = {
        name: draft.name.trim(),
        description: draft.description,
        category_id: draft.categoryId,
        price: Number(draft.price),
        weight_grams: Number(draft.weight),
        status: draft.status,
        is_active: draft.status === 'active',
        images: draft.images.map((image) => ({
          url: image.url.trim(),
          is_primary: image.is_primary,
          sort_order: image.sort_order,
        })),
      }
      const savedId = productId ?? (await productApi.create(payload)).id
      if (productId) await productApi.update(productId, payload)

      for (const variant of draft.variants) {
        const body = toVariantPayload(variant)
        let variantId = variant.id
        if (variantId) {
          await variantApi.update(savedId, variantId, body)
        } else {
          variantId = (await variantApi.create(savedId, body)).id
          if (!variantId) throw new Error('Varian baru tidak memiliki id.')
        }
        for (const sku of variant.skus) {
          const skuBody = toSkuPayload(sku, variantId)
          if (sku.id) await skuApi.update(savedId, sku.id, skuBody)
          else await skuApi.create(savedId, skuBody)
        }
      }
      navigate('/products')
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : 'Gagal menyimpan produk.')
    } finally {
      setSaving(false)
    }
  }

  if (loading) return <section className="page catalog-page"><p className="state-panel" role="status">Memuat formulir produk...</p></section>

  return (
    <section className="page catalog-page form-page">
      <header className="catalog-head">
        <div>
          <h1>{productId ? 'Ubah Produk' : 'Tambah Produk'}</h1>
          <p className="muted">{productId ? draft.name : 'Isi informasi, gambar, varian, dan SKU.'}</p>
        </div>
        <span className={`status-pill${draft.status === 'active' ? ' is-active' : ''}`}>
          {draft.status === 'active' ? 'Aktif' : 'Nonaktif'}
        </span>
      </header>

      {error && (
        <div className="error-panel" role="alert">
          <p>{error}</p>
          <button type="button" className="btn btn-primary" onClick={() => setLoadRetry((value) => value + 1)}>
            Coba lagi
          </button>
        </div>
      )}

      <form id="product-form" className="form-stack" onSubmit={save}>
        <details className="form-card" open>
          <summary>Informasi Produk</summary>
          <div className="form-card-body">
            <label className="field">
              <span>Nama produk</span>
              <input value={draft.name} onChange={(event) => setField('name', event.target.value)} />
            </label>
            <label className="field">
              <span>Deskripsi</span>
              <textarea rows={4} value={draft.description} onChange={(event) => setField('description', event.target.value)} />
            </label>
            <div className="field-row">
              <label className="field">
                <span>Kategori</span>
                <select value={draft.categoryId} onChange={(event) => setField('categoryId', Number(event.target.value))}>
                  <option value={0}>Pilih kategori</option>
                  {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
                </select>
              </label>
              <label className="field">
                <span>Harga dasar (Rp)</span>
                <input className="font-price" inputMode="numeric" value={draft.price} onChange={(event) => setField('price', event.target.value)} />
              </label>
              <label className="field">
                <span>Berat (gram)</span>
                <input className="font-price" inputMode="numeric" value={draft.weight} onChange={(event) => setField('weight', event.target.value)} />
              </label>
            </div>
          </div>
        </details>

        <details className="form-card" open>
          <summary>Gambar, minimal 1</summary>
          <div className="form-card-body">
            <div className="upload-zone">
              <label className="field upload-field">
                <span>Unggah gambar utama</span>
                <input type="file" accept="image/*" onChange={uploadFirstImage} />
              </label>
              <p className="muted">File disimpan di storage publik. URL gambar juga bisa diisi manual.</p>
              {uploading && <p role="status">Mengunggah gambar...</p>}
              {imageError && <p className="alert-error" role="alert">{imageError}</p>}
            </div>
            {draft.images.map((image) => (
              <div className="image-row" key={image.key}>
                {image.url ? <img className="image-preview" src={image.url} alt="Pratinjau gambar produk" width={64} height={64} /> : <span className="image-placeholder" aria-hidden="true" />}
                <label className="field grow">
                  <span>URL gambar</span>
                  <input value={image.url} placeholder="https://...(atau /storage/...)" onChange={(event) => patchImage(image.key, { url: event.target.value })} />
                </label>
                <label className="field compact">
                  <span>Urutan</span>
                  <input className="font-price" inputMode="numeric" value={image.sort_order} onChange={(event) => patchImage(image.key, { sort_order: Number(event.target.value) })} />
                </label>
                <label className="check-field">
                  <input type="radio" name="primary-image" checked={image.is_primary} onChange={() => {
                    setDraft((current) => ({
                      ...current,
                      images: current.images.map((item) => ({ ...item, is_primary: item.key === image.key })),
                    }))
                  }} />
                  Utama
                </label>
                <button
                  type="button"
                  className="btn btn-small"
                  onClick={() => setDraft((current) => ({ ...current, images: current.images.filter((item) => item.key !== image.key) }))}
                >
                  Hapus
                </button>
              </div>
            ))}
            <button
              type="button"
              className="btn btn-small"
              onClick={() => setDraft((current) => ({
                ...current,
                images: [...current.images, {
                  key: `image-new-${Date.now()}`,
                  url: '',
                  is_primary: current.images.length === 0,
                  sort_order: current.images.length,
                }],
              }))}
            >
              Tambah gambar
            </button>
          </div>
        </details>

        <details className="form-card" open>
          <summary>Varian dan SKU</summary>
          <div className="form-card-body">
            {draft.variants.length === 0 && <p className="muted">Belum ada varian. Tambahkan varian dan SKU agar produk memiliki stok.</p>}
            {draft.variants.map((variant) => (
              <article className="variant-card" key={variant.key}>
                <div className="field-row">
                  <label className="field">
                    <span>Nama varian</span>
                    <input value={variant.name} onChange={(event) => patchVariant(variant.key, { name: event.target.value })} />
                  </label>
                  <label className="field">
                    <span>Harga (Rp)</span>
                    <input className="font-price" inputMode="numeric" value={variant.price} onChange={(event) => patchVariant(variant.key, { price: event.target.value })} />
                  </label>
                  <label className="check-field">
                    <input type="checkbox" checked={variant.is_active} onChange={(event) => patchVariant(variant.key, { is_active: event.target.checked })} />
                    Aktif
                  </label>
                </div>
                <fieldset className="tag-fieldset">
                  <legend>Tag</legend>
                  {tagGroups.map((group) => {
                    const options = tags.filter((tag) => tag.type === group.type)
                    if (!options.length) return null
                    return (
                      <div className="tag-group" key={group.type}>
                        <span>{group.label}</span>
                        <div>
                          {options.map((tag) => (
                            <label className="tag-option" key={tag.id}>
                              <input
                                type="checkbox"
                                checked={variant.tag_ids.includes(tag.id)}
                                onChange={(event) => patchVariant(variant.key, {
                                  tag_ids: event.target.checked
                                    ? [...variant.tag_ids, tag.id]
                                    : variant.tag_ids.filter((value) => value !== tag.id),
                                })}
                              />
                              {tag.name}
                            </label>
                          ))}
                        </div>
                      </div>
                    )
                  })}
                </fieldset>

                <h3>SKU</h3>
                {variant.skus.map((sku) => (
                  <div className="sku-row" key={sku.key}>
                    <label className="field">
                      <span>Kode SKU</span>
                      <input className="font-price" value={sku.code} onChange={(event) => patchSku(variant.key, sku.key, { code: event.target.value })} />
                    </label>
                    <label className="field compact">
                      <span>Stok</span>
                      <input className="font-price" inputMode="numeric" value={sku.stock_qty} onChange={(event) => patchSku(variant.key, sku.key, { stock_qty: event.target.value })} />
                    </label>
                    <label className="field compact">
                      <span>HPP (Rp)</span>
                      <input className="font-price" inputMode="numeric" value={sku.hpp} onChange={(event) => patchSku(variant.key, sku.key, { hpp: event.target.value })} />
                    </label>
                    <label className="check-field">
                      <input type="checkbox" checked={sku.is_active} onChange={(event) => patchSku(variant.key, sku.key, { is_active: event.target.checked })} />
                      Aktif
                    </label>
                  </div>
                ))}
                <button type="button" className="btn btn-small" onClick={() => addSku(variant.key)}>Tambah SKU</button>
              </article>
            ))}
            <button
              type="button"
              className="btn btn-small"
              onClick={() => setDraft((current) => ({
                ...current,
                variants: [...current.variants, emptyVariant(`variant-new-${Date.now()}`)],
              }))}
            >
              Tambah varian
            </button>
          </div>
        </details>

        <details className="form-card" open>
          <summary>Status</summary>
          <div className="form-card-body">
            <label className="field">
              <span>Status produk</span>
              <select value={draft.status} onChange={(event) => setField('status', event.target.value as Draft['status'])}>
                <option value="active">Aktif, tampil di katalog</option>
                <option value="inactive">Nonaktif</option>
              </select>
            </label>
          </div>
        </details>
      </form>

      <div className="form-actions">
        <Link className="btn" to="/products">Batal</Link>
        <button type="submit" form="product-form" className="btn btn-accent" disabled={saving}>
          {saving ? 'Menyimpan...' : 'Simpan'}
        </button>
      </div>
    </section>
  )
}
