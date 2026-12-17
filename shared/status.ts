/**
 * shared/status.ts — SATU SUMBER enum status order/payment/shipment.
 * Dipakai oleh user-app, admin-app, dan di-mirror ke rust-service (kontrak R3).
 * Lihat desain.md §2 (workspace 5) & tech_task.md T-BE-01 §4.
 */

/** Status order (state machine, rules §1.6 / S-BE-09). */
export const ORDER_STATUS = [
  'new',
  'processing',
  'ready',
  'shipped',
  'delivered',
  'cancelled',
  'refunded',
] as const;
export type OrderStatus = (typeof ORDER_STATUS)[number];

/** Status pembayaran (S-BE-12/13/14/15). */
export const PAYMENT_STATUS = ['pending', 'paid', 'refunded', 'cancelled'] as const;
export type PaymentStatus = (typeof PAYMENT_STATUS)[number];

/** Metode pembayaran (A2: 1 metode per order). */
export const PAYMENT_METHODS = ['qris', 'transfer', 'cod'] as const;
export type PaymentMethod = (typeof PAYMENT_METHODS)[number];

/** Status pengiriman Primus Send (S-BE-16, KPI O6 log ≥2). */
export const SHIPMENT_STATUS = ['ready', 'picked', 'in_transit', 'delivered'] as const;
export type ShipmentStatus = (typeof SHIPMENT_STATUS)[number];

/** Status voucher (T-BE-06, FR-039). */
export const VOUCHER_TYPES = ['percentage', 'fixed', 'free_shipping'] as const;
export type VoucherType = (typeof VOUCHER_TYPES)[number];

/**
 * Transisi sah OrderStateMachine (rules §1.6).
 * Dipakai admin untuk memvalidasi aksi & user untuk menampilkan timeline.
 */
export const ORDER_TRANSITIONS: Record<OrderStatus, OrderStatus[]> = {
  new: ['processing', 'cancelled'],
  processing: ['ready', 'cancelled'],
  ready: ['shipped', 'cancelled'],
  shipped: ['delivered'],
  delivered: ['refunded'],
  cancelled: [],
  refunded: [],
};

export type OrderErrorCode =
  | 'STOCK_INSUFFICIENT'
  | 'ORDER_STATE_INVALID'
  | 'VOUCHER_INVALID'
  | 'ZONE_NOT_FOUND'
  | 'AUTH_FAILED'
  | 'AUTH_LOCKED';
