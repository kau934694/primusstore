import { useEffect, useRef, useState } from 'react'
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { authApi } from '../api/modules'
import { useAuthStore } from '../store/auth'

function Brand() {
  return (
    <div className="brand">
      <span className="brand-mark" aria-hidden="true">P</span>
      <span>Primus Store</span>
      <span className="brand-badge">Admin Panel</span>
    </div>
  )
}

function NavItems({ onNavigate }: { onNavigate?: () => void }) {
  return (
    <nav aria-label="Navigasi admin" className="nav-items">
      <NavLink to="/" end onClick={onNavigate}>
        Dashboard
      </NavLink>
      <NavLink to="/products" onClick={onNavigate}>
        Produk
      </NavLink>
      <NavLink to="/categories" onClick={onNavigate}>
        Kategori
      </NavLink>
      <NavLink to="/orders" onClick={onNavigate}>
        Order
      </NavLink>
    </nav>
  )
}

export default function AdminLayout() {
  const [menuOpen, setMenuOpen] = useState(false)
  const [notificationsOpen, setNotificationsOpen] = useState(false)
  const toggleRef = useRef<HTMLButtonElement>(null)
  const notificationsRef = useRef<HTMLButtonElement>(null)
  const user = useAuthStore((s) => s.user)
  const clear = useAuthStore((s) => s.clear)
  const location = useLocation()
  const navigate = useNavigate()
  const isOrdersPage = location.pathname.startsWith('/orders')
  const isOrderListPage = location.pathname === '/orders'

  useEffect(() => {
    if (!menuOpen) return
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setMenuOpen(false)
        toggleRef.current?.focus()
      }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [menuOpen])

  useEffect(() => {
    if (!notificationsOpen) return
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setNotificationsOpen(false)
        notificationsRef.current?.focus()
      }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [notificationsOpen])

  const logout = async () => {
    try {
      await authApi.logout()
    } catch {
      // shortcut: sesi lokal tetap dihapus saat API logout gagal; token server kedaluwarsa sendiri
    }
    clear()
    navigate('/login', { replace: true })
  }

  return (
    <div className="admin-shell">
      <header className={`topbar ${isOrdersPage ? 'topbar-orders' : ''}`}>
        <button
          ref={toggleRef}
          type="button"
          className="menu-toggle"
          aria-label="Menu"
          aria-expanded={menuOpen}
          aria-controls="admin-nav-mobile"
          onClick={() => setMenuOpen((open) => !open)}
        >
          {isOrdersPage ? <span className="material-symbols-outlined" aria-hidden="true">menu</span> : 'Menu'}
        </button>
        <span className="topbar-title">
          {isOrdersPage
            ? <><span className="order-topbar-dot" aria-hidden="true" /><span className="order-topbar-mobile-title">Order</span><span className="order-topbar-desktop-title">Manajemen Pesanan</span></>
            : 'Panel Admin'}
        </span>
        {isOrdersPage && (
          <div className="order-notifications">
            <button
              ref={notificationsRef}
              type="button"
              className="order-notification-button"
              aria-label="Notifikasi"
              aria-expanded={notificationsOpen}
              aria-controls="order-notifications-panel"
              onClick={() => setNotificationsOpen((open) => !open)}
            >
              <span className="material-symbols-outlined" aria-hidden="true">notifications</span>
              {isOrderListPage && <span className="notification-label">Notifikasi</span>}
              <span className="order-notification-dot" aria-hidden="true" />
            </button>
            <div id="order-notifications-panel" className="order-notification-panel" role="status" hidden={!notificationsOpen}>Notifikasi belum tersedia.</div>
          </div>
        )}
        <div className="topbar-user">
          {isOrdersPage && <span className="order-topbar-avatar" aria-hidden="true">{user?.name?.slice(0, 1).toUpperCase()}</span>}
          <span>{isOrdersPage ? user?.name : user?.email}</span>
          <button type="button" onClick={logout}>
            Keluar
          </button>
        </div>
      </header>

      <div className="admin-body">
        <aside className="sidebar">
          <Brand />
          <NavItems />
        </aside>

        <main className="admin-content">
          <nav id="admin-nav-mobile" className="mobile-nav" hidden={!menuOpen}>
            <Brand />
            <NavItems onNavigate={() => setMenuOpen(false)} />
          </nav>
          <Outlet />
        </main>
      </div>
    </div>
  )
}
