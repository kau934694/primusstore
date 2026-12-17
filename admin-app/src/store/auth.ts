import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import type { SessionUser } from '../api/modules'

type AuthState = {
  token: string | null
  user: SessionUser | null
  setSession: (token: string, user: SessionUser) => void
  clear: () => void
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      token: null,
      user: null,
      setSession: (token, user) => set({ token, user }),
      clear: () => set({ token: null, user: null }),
    }),
    { name: 'primus-admin-auth' },
  ),
)

export const isAdmin = (token: string | null, user: SessionUser | null): boolean =>
  Boolean(token && user?.role === 'admin')
