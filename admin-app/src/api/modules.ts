import { api } from './client'

export type Role = 'admin' | 'customer' | 'cs' | 'finance'

export interface SessionUser {
  id: number
  name: string
  email: string
  role: Role
}

export interface LoginResult {
  user: SessionUser
  token: string
  ttl: number
}

export const authApi = {
  login: (email: string, password: string) =>
    api.post<LoginResult>('/auth/login', { email, password }).then((r) => r.data),
  me: () => api.get<{ data: SessionUser }>('/auth/me').then((r) => r.data.data),
  logout: () => api.post('/auth/logout'),
}

export interface Tag {
  id: number
  name: string
  type: 'difficulty' | 'material' | 'other'
  is_active: boolean
}

export interface ProductImage {
  id?: number
  url: string
  is_primary: boolean
  sort_order: number
}

export interface Sku {
  id?: number
  code: string
  variant_id: number
  stock_qty: number
  hpp: number | null
  is_active: boolean
  variant?: { id: number; name: string; price: number }
}

export interface Variant {
  id?: number
  name: string
  price: number
  is_active: boolean
  tags?: Tag[]
  tag_ids?: number[]
  skus?: Sku[]
}

export interface Product {
  id: number
  name: string
  description: string | null
  category_id: number
  price: number
  weight_grams: number
  status: 'active' | 'inactive'
  is_active: boolean
  category?: { id: number; name: string }
  images?: ProductImage[]
  variants?: Variant[]
}

export interface Category {
  id: number
  name: string
  parent_id: number | null
  is_active: boolean
  parent?: { id: number; name: string } | null
}

export interface Pagination {
  page: number
  per_page: number
  total: number
  last_page: number
}

export interface ProductList {
  data: Product[]
  meta: { pagination: Pagination }
}

export interface ProductPayload {
  name: string
  description: string
  category_id: number
  price: number
  weight_grams: number
  status: 'active' | 'inactive'
  is_active: boolean
  images: Array<{ url: string; is_primary: boolean; sort_order: number }>
}

export const productApi = {
  list: (params: Record<string, unknown>) =>
    api.get<ProductList>('/products', { params }).then((r) => r.data),
  get: (id: number, includeInactive = false) =>
    api.get<{ data: Product }>(`/products/${id}`, {
      params: { active_only: includeInactive ? 0 : 1 },
    }).then((r) => r.data.data),
  create: (payload: ProductPayload) =>
    api.post<{ data: Product }>('/admin/products', payload).then((r) => r.data.data),
  update: (id: number, payload: ProductPayload) =>
    api.patch<{ data: Product }>(`/admin/products/${id}`, payload).then((r) => r.data.data),
  setActive: (id: number, isActive: boolean) =>
    api.patch(`/admin/products/${id}`, { is_active: isActive, status: isActive ? 'active' : 'inactive' }),
  remove: (id: number) => api.delete(`/admin/products/${id}`),
}

export const categoryApi = {
  list: () => api.get<{ data: Category[] }>('/categories').then((r) => r.data.data),
  create: (payload: { name: string; parent_id: number | null; is_active: boolean }) =>
    api.post<{ data: Category }>('/admin/categories', payload).then((r) => r.data.data),
  update: (id: number, payload: { name: string; parent_id: number | null; is_active: boolean }) =>
    api.patch<{ data: Category }>(`/admin/categories/${id}`, payload).then((r) => r.data.data),
  remove: (id: number) => api.delete(`/admin/categories/${id}`),
}

export const variantApi = {
  create: (productId: number, payload: { name: string; price: number; is_active: boolean; tag_ids: number[] }) =>
    api.post<{ data: Variant }>(`/admin/products/${productId}/variants`, payload).then((r) => r.data.data),
  update: (productId: number, id: number, payload: { name: string; price: number; is_active: boolean; tag_ids: number[] }) =>
    api.patch<{ data: Variant }>(`/admin/products/${productId}/variants/${id}`, payload).then((r) => r.data.data),
}

export const skuApi = {
  create: (productId: number, payload: { code: string; variant_id: number; stock_qty: number; hpp: number | null; is_active: boolean }) =>
    api.post<{ data: Sku }>(`/admin/products/${productId}/skus`, payload).then((r) => r.data.data),
  update: (productId: number, id: number, payload: { code: string; variant_id: number; stock_qty: number; hpp: number | null; is_active: boolean }) =>
    api.patch<{ data: Sku }>(`/admin/products/${productId}/skus/${id}`, payload).then((r) => r.data.data),
}

export const imageApi = {
  upload: (file: File) => {
    const body = new FormData()
    body.append('image', file)
    return api.post<{ data: { url: string } }>('/admin/products/images', body).then((r) => r.data.data.url)
  },
}

export const tagApi = {
  list: () => api.get<{ data: Tag[] }>('/tags').then((r) => r.data.data),
}

export const orderApi = {
  list: (params?: Record<string, unknown>) =>
    api.get<OrderListResponse>('/admin/orders', { params }).then((response) => response.data),
  get: (no: string) =>
    api.get<{ data: OrderDetail }>('/admin/orders/' + encodeURIComponent(no)).then((response) => response.data.data),
  updateStatus: (no: string, payload: { status: OrderStatusValue; note?: string }) =>
    api.post(`/admin/orders/${encodeURIComponent(no)}/status`, payload),
  markPaid: (no: string) => api.post(`/admin/orders/${encodeURIComponent(no)}/mark-paid`),
  recheckPayment: (no: string) => api.post(`/admin/orders/${encodeURIComponent(no)}/recheck-payment`),
  refund: (no: string, payload: { category: string; detail: string }) =>
    api.post(`/admin/orders/${encodeURIComponent(no)}/refund`, payload),
  cancel: (no: string, payload: { reason: string; detail: string }) =>
    api.post(`/admin/orders/${encodeURIComponent(no)}/cancel`, payload),
  addTracking: (no: string, payload: { note: string; location?: string; courier_id?: number }) =>
    api.post(`/admin/orders/${encodeURIComponent(no)}/tracking`, payload),
  export: (params?: Record<string, unknown>) =>
    api.get<Blob>('/admin/orders/export', { params, responseType: 'blob' }).then((response) => response.data),
}

export type OrderStatusValue = 'new' | 'processing' | 'ready' | 'shipped' | 'delivered' | 'cancelled' | 'refunded'

export interface OrderListRow {
  id: number
  order_no: string
  status: OrderStatusValue
  created_at: string | null
  customer: string
  items_count: number
  total: number
  method: 'qris' | 'transfer' | 'cod' | null
  payment_status: 'pending' | 'paid' | 'refunded' | 'cancelled' | null
  is_verified_api: boolean
  api_verification_failed: boolean
  sla: { elapsed_seconds: number; remaining_seconds: number; late: boolean } | null
}

export interface OrderListResponse {
  data: OrderListRow[]
  meta: {
    pagination: Pagination
    status_counts: Record<'all' | 'new' | 'processing' | 'ready' | 'shipped' | 'delivered' | 'cancelled', number>
  }
}

export interface OrderDetail {
  id: number
  order_no: string
  status: OrderStatusValue
  created_at: string | null
  ready_at: string | null
  sla: OrderListRow['sla']
  subtotal: number
  shipping_cost: number
  discount: number
  total: number
  voucher_code: string | null
  customer: { name: string | null; phone: string | null; address: string | null; city: string | null; zone: string | null }
  payment: { id: number; method: 'qris' | 'transfer' | 'cod'; status: 'pending' | 'paid' | 'refunded' | 'cancelled'; is_verified_api: boolean; api_verification_failed: boolean; paid_at: string | null } | null
  shipment: { id: number; status: string; courier_id: number | null; notes: string | null } | null
  items: Array<{ id: number; product: string; variant: string | null; sku: string | null; weight_grams: number; qty: number; unit_price: number; subtotal: number }>
  tracking_updates: Array<{ id: number; note: string; location: string | null; created_at: string; actor: string | null }>
  audit: Array<{ action: string; actor: string; at: string; after: Record<string, unknown> | null }>
  couriers: Array<{ id: number; name: string }>
}

export const paymentApi = {
  markPaid: (id: number, verifiedBy: number) =>
    api.post(`/admin/payments/${id}/mark-paid`, { verified_by: verifiedBy }),
  refund: (id: number, reason: string) => api.post(`/admin/payments/${id}/refund`, { reason }),
}

export const voucherApi = {
  list: () => api.get('/admin/vouchers'),
  create: (payload: unknown) => api.post('/admin/vouchers', payload),
  update: (id: number, payload: unknown) => api.patch(`/admin/vouchers/${id}`, payload),
}

export const userApi = {
  list: () => api.get('/admin/users'),
  get: (id: number) => api.get(`/admin/users/${id}`),
}

export type DashboardPeriod = 'all' | 'today' | '7d' | '30d'

export interface DashboardData {
  period: DashboardPeriod
  kpi: {
    revenue: number
    margin: number
    newOrders: number
    lateOrders: number
    openTickets: number
    inTransit: number
  }
  trend: Array<{ date: string; revenue: number }>
  statuses: Array<{ status: string; count: number }>
  topProducts: Array<{ name: string; units: number }>
  lowStock: Array<{ code: string; name: string; stock: number }>
}

export type TrendPoint = DashboardData['trend'][number]

export const reportApi = {
  dashboard: (period: DashboardPeriod, signal?: AbortSignal) =>
    api.get<{ data: DashboardData }>('/admin/dashboard', { params: { period }, signal }).then((r) => r.data.data),
  sales: (period: string) => api.get('/admin/reports/sales', { params: { period } }),
  stock: () => api.get('/admin/reports/stock'),
}
