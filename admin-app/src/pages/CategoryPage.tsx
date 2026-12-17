import { useEffect, useState } from 'react'
import { ApiError } from '../api/client'
import { categoryApi, productApi, tagApi, type Category, type Tag } from '../api/modules'
import { categoryTree, productCounts } from '../lib/catalog'

type Tab = 'category' | 'tag'

interface CategoryForm {
  name: string
  parentId: string
  isActive: boolean
}

const emptyForm: CategoryForm = { name: '', parentId: '', isActive: true }
const tagGroups: Array<{ type: Tag['type']; label: string }> = [
  { type: 'difficulty', label: 'Level kesulitan' },
  { type: 'material', label: 'Bahan' },
  { type: 'other', label: 'Lainnya' },
]

export default function CategoryPage() {
  const [categories, setCategories] = useState<Category[]>([])
  const [tags, setTags] = useState<Tag[]>([])
  const [counts, setCounts] = useState<Record<number, number>>({})
  const [tab, setTab] = useState<Tab>('category')
  const [form, setForm] = useState<CategoryForm>(emptyForm)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [formError, setFormError] = useState<string | null>(null)
  const [reload, setReload] = useState(0)

  useEffect(() => {
    let canceled = false
    const timer = window.setTimeout(() => {
      setLoading(true)
      setError(null)
      Promise.all([
        categoryApi.list(),
        tagApi.list(),
        productApi.list({ active_only: 0, per_page: 100 }),
      ]).then(([categoryList, tagList, products]) => {
        if (canceled) return
        setCategories(categoryList)
        setTags(tagList)
        setCounts(productCounts(products.data))
        setLoading(false)
      }).catch((cause: unknown) => {
        if (canceled) return
        setError(cause instanceof ApiError ? cause.message : 'Tidak dapat memuat taksonomi katalog.')
        setLoading(false)
      })
    }, 0)
    return () => {
      canceled = true
      window.clearTimeout(timer)
    }
  }, [reload])

  const tree = categoryTree(categories)
  const parentOptions = categories.filter(
    (category) => category.parent_id === null && category.id !== editingId,
  )

  const totalFor = (parentId: number) => {
    const children = categories.filter((category) => category.parent_id === parentId)
    return children.reduce((sum, child) => sum + (counts[child.id] ?? 0), counts[parentId] ?? 0)
  }

  const startEdit = (category: Category) => {
    setEditingId(category.id)
    setForm({ name: category.name, parentId: category.parent_id ? String(category.parent_id) : '', isActive: category.is_active })
    setFormError(null)
  }

  const resetForm = () => {
    setEditingId(null)
    setForm(emptyForm)
  }

  const save = async (event: React.FormEvent) => {
    event.preventDefault()
    if (!form.name.trim()) {
      setFormError('Nama kategori wajib diisi.')
      return
    }
    setSaving(true)
    setFormError(null)
    try {
      const payload = {
        name: form.name.trim(),
        parent_id: form.parentId ? Number(form.parentId) : null,
        is_active: form.isActive,
      }
      if (editingId) await categoryApi.update(editingId, payload)
      else await categoryApi.create(payload)
      resetForm()
      setReload((value) => value + 1)
    } catch (cause) {
      setFormError(cause instanceof ApiError ? cause.message : 'Gagal menyimpan kategori.')
    } finally {
      setSaving(false)
    }
  }

  const remove = async (category: Category) => {
    if (!window.confirm(`Hapus kategori ${category.name}?`)) return
    setFormError(null)
    try {
      await categoryApi.remove(category.id)
      if (editingId === category.id) resetForm()
      setReload((value) => value + 1)
    } catch (cause) {
      setFormError(cause instanceof ApiError ? cause.message : 'Gagal menghapus kategori.')
    }
  }

  return (
    <section className="page catalog-page category-page">
      <header className="catalog-head">
        <div>
          <h1>Kategori &amp; Tag</h1>
          <p className="muted">Struktur katalog maksimal 2 tingkat. Tag dipakai sebagai filter varian.</p>
        </div>
      </header>

      <div className="category-tabs" role="tablist" aria-label="Tab kategori dan tag">
        <button
          type="button"
          role="tab"
          aria-selected={tab === 'category'}
          onClick={() => setTab('category')}
        >
          Kategori
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={tab === 'tag'}
          onClick={() => setTab('tag')}
        >
          Tag
        </button>
      </div>

      {error && (
        <div className="error-panel" role="alert">
          <p>{error}</p>
          <button type="button" className="btn btn-primary" onClick={() => setReload((value) => value + 1)}>
            Coba lagi
          </button>
        </div>
      )}
      {formError && <p className="alert-error category-form-error" role="alert">{formError}</p>}
      {loading && <p className="state-panel" role="status">Memuat kategori dan tag...</p>}

      {!loading && !error && tab === 'category' && (
        <div className="category-grid">
          <article className="panel category-tree">
            <div className="panel-head">
              <h2>Struktur kategori</h2>
              <strong>{categories.length} kategori</strong>
            </div>
            {tree.length === 0 ? (
              <div className="state-panel empty-state">
                <p>Belum ada kategori. Tambahkan kategori pertama lewat formulir di samping.</p>
              </div>
            ) : (
              <ul className="category-list">
                {tree.map(({ parent, children }) => (
                  <li key={parent.id}>
                    <div className="category-row">
                      <div className="category-label">
                        <strong>{parent.name}</strong>
                        <span className="font-price">{totalFor(parent.id)} produk</span>
                        <span className={`status-pill${parent.is_active ? ' is-active' : ''}`}>
                          {parent.is_active ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </div>
                      <div className="row-actions">
                        <button type="button" className="btn btn-small" onClick={() => startEdit(parent)}>Ubah</button>
                        <button
                          type="button"
                          className="btn btn-small btn-danger"
                          disabled={totalFor(parent.id) > 0}
                          title={totalFor(parent.id) > 0 ? 'Kategori masih punya produk' : undefined}
                          onClick={() => remove(parent)}
                        >
                          Hapus
                        </button>
                      </div>
                    </div>
                    {children.length > 0 && (
                      <ul className="category-children">
                        {children.map((child) => {
                          const total = counts[child.id] ?? 0
                          return (
                            <li className="category-row" key={child.id}>
                              <div className="category-label">
                                <span>{child.name}</span>
                                <span className="font-price">{total} produk</span>
                                <span className={`status-pill${child.is_active ? ' is-active' : ''}`}>
                                  {child.is_active ? 'Aktif' : 'Nonaktif'}
                                </span>
                              </div>
                              <div className="row-actions">
                                <button type="button" className="btn btn-small" onClick={() => startEdit(child)}>Ubah</button>
                                <button
                                  type="button"
                                  className="btn btn-small btn-danger"
                                  disabled={total > 0}
                                  title={total > 0 ? 'Kategori masih punya produk' : undefined}
                                  onClick={() => remove(child)}
                                >
                                  Hapus
                                </button>
                              </div>
                            </li>
                          )
                        })}
                      </ul>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </article>

          <form className="panel category-form" onSubmit={save}>
            <div className="panel-head">
              <h2>{editingId ? 'Ubah kategori' : 'Tambah kategori'}</h2>
              {editingId && (
                <button type="button" className="btn btn-small" onClick={resetForm}>Batal ubah</button>
              )}
            </div>
            <label className="field">
              <span>Nama kategori</span>
              <input value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
            </label>
            <label className="field">
              <span>Kategori induk</span>
              <select
                value={form.parentId}
                onChange={(event) => setForm({ ...form, parentId: event.target.value })}
              >
                <option value="">Tidak ada, kategori utama</option>
                {parentOptions.map((category) => (
                  <option key={category.id} value={category.id}>{category.name}</option>
                ))}
              </select>
            </label>
            <label className="check-field">
              <input
                type="checkbox"
                checked={form.isActive}
                onChange={(event) => setForm({ ...form, isActive: event.target.checked })}
              />
              Kategori aktif
            </label>
            <p className="muted">Kategori anak tidak bisa dipakai sebagai induk. Maksimal 2 tingkat.</p>
            <button type="submit" className="btn btn-primary" disabled={saving}>
              {saving ? 'Menyimpan...' : 'Simpan kategori'}
            </button>
          </form>
        </div>
      )}

      {!loading && !error && tab === 'tag' && (
        <div className="tag-overview">
          {tagGroups.map((group) => {
            const options = tags.filter((tag) => tag.type === group.type)
            if (!options.length) return null
            return (
              <article className="panel" key={group.type}>
                <div className="panel-head"><h2>{group.label}</h2></div>
                <div className="tag-list">
                  {options.map((tag) => (
                    <span className={`status-pill${tag.is_active ? ' is-active' : ''}`} key={tag.id}>
                      {tag.name}
                    </span>
                  ))}
                </div>
              </article>
            )
          })}
          {tags.length === 0 && (
            <div className="state-panel empty-state">
              <p>Belum ada tag. Tag dibuat lewat backend katalog dan dipakai pada varian produk.</p>
            </div>
          )}
        </div>
      )}
    </section>
  )
}
