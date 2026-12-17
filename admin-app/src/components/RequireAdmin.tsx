import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { isAdmin, useAuthStore } from '../store/auth'

export default function RequireAdmin() {
  const token = useAuthStore((s) => s.token)
  const user = useAuthStore((s) => s.user)
  const location = useLocation()

  if (!isAdmin(token, user)) {
    return <Navigate to="/login" replace state={{ from: location.pathname + location.search }} />
  }
  return <Outlet />
}
