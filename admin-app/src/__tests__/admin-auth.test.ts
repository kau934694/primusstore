import { describe, expect, it } from 'vitest'
import { ApiError } from '../api/client'
import { isAdmin } from '../store/auth'
import type { SessionUser } from '../api/modules'

const admin: SessionUser = { id: 1, name: 'Admin', email: 'admin@primus.id', role: 'admin' }

describe('admin auth', () => {
  it('hanya mengizinkan admin yang punya token', () => {
    expect(isAdmin('token', admin)).toBe(true)
    expect(isAdmin(null, admin)).toBe(false)
    expect(isAdmin('token', { ...admin, role: 'customer' })).toBe(false)
  })

  it('menyimpan kode dan status error API', () => {
    const error = new ApiError('AUTH_LOCKED', 'Akun terkunci.', 423)
    expect(error.code).toBe('AUTH_LOCKED')
    expect(error.status).toBe(423)
    expect(error.message).toBe('Akun terkunci.')
  })
})
