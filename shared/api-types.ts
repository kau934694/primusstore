/**
 * shared/api-types.ts — tipe respons API (di-import user-app & admin-app).
 * Mirrors desain.md §3 (endpoint /api/v1) & §4.8 (error codes).
 */
import type {
  OrderStatus,
  PaymentStatus,
  PaymentMethod,
  ShipmentStatus,
  VoucherType,
  OrderErrorCode,
} from './status';

export type Role = 'customer' | 'admin';

export interface User {
  id: number;
  name: string;
  email: string;
  role: Role;
  created_at: string;
}

export interface Category {
  id: number;
  name: string;
  parent_id: number | null;
}

export interface Tag {
  id: number;
  name: string;
  type: 'difficulty' | 'material' | 'other';
}

export interface Sku {
  id: number;
  code: string;
  stock_qty: number;
  is_active: boolean;
  hpp?: number;
}

export interface ProductVariant {
  id: number;
  name: string;
  price: number;
  tags: Tag[];
  skus: Sku[];
}

export interface Product {
  id: number;
  name: string;
  description?: string;
  price: number;
  weight_grams: number;
  is_active: boolean;
  category: Category;
  images: { url: string; is_primary: boolean; sort_order: number }[];
  variants: ProductVariant[];
}

export interface ProductListItem {
  id: number;
  name: string;
  price: number;
  weight_grams: number;
  category: Category;
  images: { url: string; is_primary: boolean }[];
  in_stock: boolean;
}

export interface PaginationMeta {
  total: number;
  page: number;
  per_page: number;
  last_page: number;
}

export interface ApiResponse<T> {
  data: T;
  meta?: PaginationMeta;
}

export interface ApiError {
  error: {
    code: OrderErrorCode | string;
    message: string;
    details?: Record<string, unknown>[];
  };
}

export interface CartItem {
  sku: Sku;
  variant: ProductVariant;
  qty: number;
  price: number;
  subtotal: number;
}

export interface CartTotal {
  subtotal: number;
  shipping_cost: number;
  discount: number;
  total: number;
}

export interface Cart {
  items: CartItem[];
  voucher?: { code: string; type: VoucherType; discount: number } | null;
  total: CartTotal;
}

export interface CheckoutRequest {
  address_id: number;
  payment_method: PaymentMethod;
  voucher_code?: string;
}

export interface OrderItem {
  sku_code: string;
  qty: number;
  unit_price: number;
  subtotal: number;
}

export interface Order {
  id: number;
  order_no: string;
  status: OrderStatus;
  subtotal: number;
  shipping_cost: number;
  discount: number;
  total: number;
  payment_method: PaymentMethod;
  payment_status: PaymentStatus;
  created_at: string;
  items: OrderItem[];
}

export interface OrderDetail extends Order {
  address: Address;
  shipping: Shipment;
  history: OrderStatusTransition[];
}

export interface OrderStatusTransition {
  from: OrderStatus | null;
  to: OrderStatus;
  at: string;
  note?: string;
}

export interface Address {
  id: number;
  label: string;
  recipient: string;
  phone: string;
  address_line: string;
  zone_id: number;
  zone_name: string;
  is_default: boolean;
  is_active: boolean;
}

export interface Zone {
  id: number;
  name: string;
  base_rate: number;
  per_gram_rate: number;
  is_cod_area: boolean;
}

export interface Courier {
  id: number;
  name: string;
  region: string;
  phone: string;
  is_active: boolean;
}

export interface Shipment {
  id: number;
  order_no: string;
  status: ShipmentStatus;
  courier: Courier;
  updates: ShipmentUpdate[];
}

export interface ShipmentUpdate {
  status: ShipmentStatus;
  note?: string;
  at: string;
}

export interface Voucher {
  id: number;
  code: string;
  type: VoucherType;
  value: number;
  min_purchase?: number;
  min_items?: number;
  usage_limit?: number;
  used_count: number;
  valid_from: string;
  valid_until: string;
  is_active: boolean;
}

export interface Review {
  id: number;
  product_id: number;
  user_name: string;
  rating: number;
  comment?: string;
  created_at: string;
}

export interface CsTicket {
  id: number;
  user_name: string;
  order_no?: string;
  subject: string;
  status: 'open' | 'in_progress' | 'resolved';
  created_at: string;
  updated_at: string;
}

export interface DashboardKpi {
  omzet: number;
  margin: number;
  best_seller: string;
  order_status_counts: Record<OrderStatus, number>;
  cs_ticket_counts: { open: number; in_progress: number; resolved: number };
  courier_counts: Record<string, number>;
}

export interface AuthResponse {
  user: User;
  token: string;
}

export type { OrderStatus, PaymentStatus, PaymentMethod, ShipmentStatus, VoucherType, OrderErrorCode };
