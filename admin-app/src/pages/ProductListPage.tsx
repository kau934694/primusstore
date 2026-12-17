import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { ApiError } from '../api/client'
import { categoryApi, productApi, type Category, type Pagination, type Product } from '../api/modules'
import { priceRange, stockLabel, stockTotal } from '../lib/catalog'

export default function ProductListPage() {
  const [products, setProducts] = useState<Product[]>([])
  const [categories, setCategories] = useState<Category[]>([])
  const [pagination, setPagination] = useState<Pagination | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [query, setQuery] = useState('')
  const [categoryId, setCategoryId] = useState('')
  const [status, setStatus] = useState('')
  const [stockFilter, setStockFilter] = useState('')
  const [page, setPage] = useState(1)
  const [retry, setRetry] = useState(0)
  const [busyId, setBusyId] = useState<number | null>(null)

  useEffect(() => {
    categoryApi.list().then(setCategories).catch(() => setCategories([]))
  }, [])

  useEffect(() => {
    let canceled = false
    const timer = window.setTimeout(() => {
      setLoading(true)
      setError(null)
      productApi.list({
        q: query,
        category_id: categoryId,
        status,
        active_only: 0,
        page,
        per_page: 24,
      }).then((list) => {
        if (canceled) return
        setProducts(list.data)
        setPagination(list.meta.pagination)
        setLoading(false)
      }).catch((cause: unknown) => {
        if (canceled) return
        setError(cause instanceof ApiError ? cause.message : 'Tidak dapat memuat daftar produk.')
        setLoading(false)
      })
    }, 200)
    return () => {
      canceled = true
      window.clearTimeout(timer)
    }
  }, [query, categoryId, status, page, retry])

  const visible = products.filter((product) => {
    const total = stockTotal(product)
    if (stockFilter === 'low') return total > 0 && total <= 5
    if (stockFilter === 'out') return total === 0
    return true
  })
  const filtered = Boolean(query || categoryId || status || stockFilter)
  const lastPage = pagination?.last_page ?? 1

  const resetPage = (change: () => void) => {
    change()
    setPage(1)
  }

  const toggleActive = async (product: Product) => {
    const next = !product.is_active
    if (!window.confirm(next ? 'Aktifkan produk ini?' : 'Nonaktifkan produk ini?')) return
    setBusyId(product.id)
    try {
      await productApi.setActive(product.id, next)
      setRetry((value) => value + 1)
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : 'Gagal mengubah status produk.')
    } finally {
      setBusyId(null)
    }
  }

  const actionCell = (product: Product) => (
    <div className="row-actions">
      <Link className="btn btn-small" to={`/products/${product.id}`}>Ubah</Link>
      <button
        type="button"
        className="btn btn-small"
        disabled={busyId === product.id}
        onClick={() => toggleActive(product)}
      >
        {product.is_active ? 'Nonaktifkan' : 'Aktifkan'}
      </button>
    </div>
  )

  return (
    <section className="page catalog-page">
      <header className="catalog-head">
        <div>
          <h1>Produk</h1>
          <p className="muted">Kelola katalog, varian, harga Rupiah, dan ketersediaan stok.</p>
        </div>
        <Link className="btn btn-accent" to="/products/new">Tambah Produk</Link>
      </header>

      <section className="filter-bar" aria-label="Filter produk">
        <label className="filter-field filter-search">
          <span>Cari</span>
          <input
            type="search"
            value={query}
            placeholder="Cari nama atau kode SKU"
            onChange={(event) => resetPage(() => setQuery(event.target.value))}
          />
        </label>
        <label className="filter-field">
          <span>Kategori</span>
          <select value={categoryId} onChange={(event) => resetPage(() => setCategoryId(event.target.value))}>
            <option value="">Semua kategori</option>
            {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
          </select>
        </label>
        <label className="filter-field">
          <span>Status</span>
          <select value={status} onChange={(event) => resetPage(() => setStatus(event.target.value))}>
            <option value="">Semua status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
          </select>
        </label>
        <label className="filter-field">
          <span>Stok</span>
          <select value={stockFilter} onChange={(event) => setStockFilter(event.target.value)}>
            <option value="">Semua stok</option>
            <option value="low">Rendah, maksimal 5</option>
            <option value="out">Habis</option>
          </select>
        </label>
      </section>

      {error && (
        <div className="error-panel" role="alert">
          <p>{error}</p>
          <button type="button" className="btn btn-primary" onClick={() => setRetry((value) => value + 1)}>
            Coba lagi
          </button>
        </div>
      )}

      {loading && <p className="state-panel" role="status">Memuat daftar produk...</p>}

      {!loading && !error && (
        <>
          <p className="result-count">
            Halaman {pagination?.page ?? 1} dari {lastPage}. Total {pagination?.total ?? 0} produk.
          </p>

          {visible.length === 0 ? (
            <div className="state-panel empty-state">
              <p>{filtered ? 'Tidak ada produk yang cocok dengan filter ini.' : 'Belum ada produk. Tambahkan produk pertama untuk mulai berjualan.'}</p>
              {filtered ? (
                <button
                  type="button"
                  className="btn btn-primary"
                  onClick={() => {
                    setQuery('')
                    setCategoryId('')
                    setStatus('')
                    setStockFilter('')
                    setPage(1)
                  }}
                >
                  Hapus filter
                </button>
              ) : (
                <Link className="btn btn-accent" to="/products/new">Tambah Produk</Link>
              )}
            </div>
          ) : (
            <>
              <div className="table-scroll">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th scope="col">Produk</th>
                      <th scope="col" className="num">Varian</th>
                      <th scope="col" className="num">Rentang harga</th>
                      <th scope="col" className="num">Total stok</th>
                      <th scope="col">Status</th>
                      <th scope="col" className="num">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    {visible.map((product) => (
                      <tr key={product.id}>
                        <td>
                          <span className="row-title">{product.name}</span>
                          <span className="row-sub">{product.category?.name ?? 'Tanpa kategori'}</span>
                        </td>
                        <td className="num font-price">{product.variants?.length ?? 0}</td>
                        <td className="num font-price">{priceRange(product)}</td>
                        <td className="num font-price">{stockLabel(stockTotal(product))}</td>
                        <td><span className={`status-pill${product.is_active ? ' is-active' : ''}`}>{product.is_active ? 'Aktif' : 'Nonaktif'}</span></td>
                        <td className="num">{actionCell(product)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              <div className="product-cards">
                {visible.map((product) => (
                  <article className="panel product-card" key={product.id}>
                    <h2>{product.name}</h2>
                    <p className="muted">{product.category?.name ?? 'Tanpa kategori'} · {product.variants?.length ?? 0} varian</p>
                    <p className="font-price card-price">{priceRange(product)}</p>
                    <div className="product-card-foot">
                      <span className="font-price">{stockLabel(stockTotal(product))}</span>
                      <span className={`status-pill${product.is_active ? ' is-active' : ''}`}>{product.is_active ? 'Aktif' : 'Nonaktif'}</span>
                    </div>
                    {actionCell(product)}
                  </article>
                ))}
              </div>

              <nav className="pagination" aria-label="Halaman daftar produk">
                <button
                  type="button"
                  className="btn btn-small"
                  disabled={page <= 1}
                  onClick={() => setPage((value) => Math.max(1, value - 1))}
                >
                  Sebelumnya
                </button>
                <span>Halaman {page} dari {lastPage}</span>
                <button
                  type="button"
                  className="btn btn-small"
                  disabled={page >= lastPage}
                  onClick={() => setPage((value) => value + 1)}
                >
                  Berikutnya
                </button>
              </nav>
            </>
          )}
        </>
      )}
    </section>
  )
}
