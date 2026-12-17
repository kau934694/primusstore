import { useState, type FormEvent } from 'react'
import { Navigate, useLocation, useNavigate } from 'react-router-dom'
import { ApiError } from '../api/client'
import { authApi } from '../api/modules'
import { isAdmin, useAuthStore } from '../store/auth'

export default function LoginPage() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const setSession = useAuthStore((s) => s.setSession)
  const token = useAuthStore((s) => s.token)
  const user = useAuthStore((s) => s.user)
  const navigate = useNavigate()
  const location = useLocation()
  const from = (location.state as { from?: string } | null)?.from ?? '/'

  if (isAdmin(token, user)) return <Navigate to={from} replace />

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    setError(null)
    setBusy(true)
    try {
      const result = await authApi.login(email.trim(), password)
      if (result.user.role !== 'admin') {
        setError('Akun ini bukan admin.')
        return
      }
      setSession(result.token, result.user)
      navigate(from, { replace: true })
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : 'Tidak dapat terhubung ke server.')
    } finally {
      setBusy(false)
    }
  }

  return (
    <main className="login-page">
      <section className="login-card" aria-labelledby="login-heading">
        <header className="login-header">
          <div className="login-brand">
            <span className="brand-mark" aria-hidden="true">P</span>
            <strong>Primus Store</strong>
            <span className="brand-badge">Admin Panel</span>
          </div>
          <h1 id="login-heading">Masuk Admin</h1>
        </header>

        {error && (
          <p className="alert-error" role="alert">
            {error}
          </p>
        )}

        <form className="login-form" onSubmit={submit}>
          <label className="field">
            <span>Email</span>
            <input
              type="email"
              inputMode="email"
              autoComplete="username"
              placeholder="nama@primus.id"
              required
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              aria-invalid={Boolean(error)}
            />
          </label>

          <label className="field">
            <span>Kata Sandi</span>
            <span className="password-wrap">
              <input
                type={showPassword ? 'text' : 'password'}
                autoComplete="current-password"
                placeholder="Masukkan kata sandi"
                required
                value={password}
                onChange={(event) => setPassword(event.target.value)}
                aria-invalid={Boolean(error)}
              />
              <button
                type="button"
                className="password-toggle"
                aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                onClick={() => setShowPassword((visible) => !visible)}
              >
                {showPassword ? 'Sembunyikan' : 'Tampilkan'}
              </button>
            </span>
          </label>

          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? 'Memeriksa…' : 'Masuk'}
          </button>
        </form>

        <footer className="login-footer">Aktivitas login dicatat di audit log.</footer>
      </section>
    </main>
  )
}
