<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Inventory</h1>
        <p class="page-subtitle">Manage products, vendors, and purchase orders</p>
      </div>
      <button class="btn btn-primary" @click="activeTab === 'vendors' ? openVendorModal() : activeTab === 'orders' ? openOrderModal() : openProductModal()">
        <PlusIcon class="btn-icon" /> Add {{ activeTab === 'vendors' ? 'Vendor' : activeTab === 'orders' ? 'Order' : 'Product' }}
      </button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(5, 1fr); margin-bottom: 1.5rem;">
      <div class="stat-card" :style="{ borderTop: s.key === 'low_stock' && (stats[s.key] ?? 0) > 0 ? '3px solid var(--danger)' : undefined }" v-for="s in statCards" :key="s.key">
        <div class="stat-value" :class="{ 'text-danger': s.key === 'low_stock' && (stats[s.key] ?? 0) > 0 }">
          {{ s.prefix }}{{ stats[s.key] ?? 0 }}
        </div>
        <div class="stat-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs-nav" style="margin-bottom: 1.5rem;">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Products Tab -->
    <div v-if="activeTab === 'products'">
      <div class="card">
        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; gap: 1rem;">
          <select v-model="productFilters.category_id" class="form-input" style="width: 160px;" @change="() => loadProducts()">
            <option value="">All Categories</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.875rem; cursor: pointer;">
            <input type="checkbox" v-model="productFilters.low_stock" @change="() => loadProducts()" />
            Low Stock Only
          </label>
          <input v-model="productFilters.search" class="form-input" placeholder="Search..." style="width: 200px;" @input="() => loadProducts()" />
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>Product</th><th>SKU</th><th>Category</th><th>Unit</th><th>Stock</th><th>Min Stock</th><th>Price</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <tr v-if="loadingProducts"><td colspan="8" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!products.length"><td colspan="8" class="text-center" style="padding: 2rem; color: var(--text-muted);">No products</td></tr>
              <tr v-for="p in products" :key="p.id">
                <td style="font-weight: 500;">{{ p.name }}</td>
                <td><span style="font-family: monospace; font-size: 0.8rem;">{{ p.sku || '—' }}</span></td>
                <td>{{ p.category?.name }}</td>
                <td>{{ p.unit }}</td>
                <td>
                  <span :class="{ 'text-danger': p.current_stock <= p.min_stock_level, 'text-warning': p.current_stock <= p.min_stock_level * 2 && p.current_stock > p.min_stock_level }">
                    {{ p.current_stock }}
                  </span>
                </td>
                <td>{{ p.min_stock_level }}</td>
                <td>₹{{ p.unit_price }}</td>
                <td>
                  <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-sm btn-ghost" @click="openProductModal(p)">Edit</button>
                    <button class="btn btn-sm btn-danger-ghost" @click="deleteProduct(p.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="productPagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="productPagination.current_page === 1" @click="loadProducts(productPagination.current_page - 1)">Prev</button>
          <span>Page {{ productPagination.current_page }} of {{ productPagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="productPagination.current_page === productPagination.last_page" @click="loadProducts(productPagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Vendors Tab -->
    <div v-if="activeTab === 'vendors'">
      <div class="card">
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>Vendor</th><th>Contact</th><th>Phone</th><th>Email</th><th>GST</th><th>Orders</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <tr v-if="loadingVendors"><td colspan="8" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!vendors.length"><td colspan="8" class="text-center" style="padding: 2rem; color: var(--text-muted);">No vendors</td></tr>
              <tr v-for="v in vendors" :key="v.id">
                <td style="font-weight: 500;">{{ v.name }}</td>
                <td>{{ v.contact_person || '—' }}</td>
                <td>{{ v.phone }}</td>
                <td>{{ v.email || '—' }}</td>
                <td><span style="font-family: monospace; font-size: 0.8rem;">{{ v.gst_number || '—' }}</span></td>
                <td>{{ v.purchase_orders_count ?? 0 }}</td>
                <td><span class="badge" :class="v.status === 'active' ? 'badge-success' : 'badge-secondary'">{{ v.status }}</span></td>
                <td>
                  <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-sm btn-ghost" @click="openVendorModal(v)">Edit</button>
                    <button class="btn btn-sm btn-danger-ghost" @click="deleteVendor(v.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="vendorPagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="vendorPagination.current_page === 1" @click="loadVendors(vendorPagination.current_page - 1)">Prev</button>
          <span>Page {{ vendorPagination.current_page }} of {{ vendorPagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="vendorPagination.current_page === vendorPagination.last_page" @click="loadVendors(vendorPagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Orders Tab -->
    <div v-if="activeTab === 'orders'">
      <div class="card">
        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border);">
          <select v-model="orderFilters.status" class="form-input" style="width: 160px;" @change="() => loadOrders()">
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="received">Received</option>
            <option value="partial">Partial</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>Order No.</th><th>Vendor</th><th>Date</th><th>Items</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <tr v-if="loadingOrders"><td colspan="7" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!orders.length"><td colspan="7" class="text-center" style="padding: 2rem; color: var(--text-muted);">No orders</td></tr>
              <tr v-for="o in orders" :key="o.id">
                <td><span style="font-family: monospace; font-weight: 600;">{{ o.order_number }}</span></td>
                <td>{{ o.vendor?.name }}</td>
                <td>{{ o.order_date }}</td>
                <td>{{ o.items?.length ?? 0 }}</td>
                <td>₹{{ fmtNum(o.total_amount) }}</td>
                <td><span class="badge" :class="orderStatusBadge(o.status)">{{ o.status }}</span></td>
                <td>
                  <button v-if="o.status === 'pending' || o.status === 'partial'" class="btn btn-sm btn-primary" @click="openReceiveModal(o)">Receive</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="orderPagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="orderPagination.current_page === 1" @click="loadOrders(orderPagination.current_page - 1)">Prev</button>
          <span>Page {{ orderPagination.current_page }} of {{ orderPagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="orderPagination.current_page === orderPagination.last_page" @click="loadOrders(orderPagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Product Modal -->
    <div class="modal-overlay" v-if="showProductModal" @click.self="showProductModal = false">
      <div class="modal" style="max-width: 520px;">
        <div class="modal-header">
          <h3>{{ editProduct ? 'Edit Product' : 'Add Product' }}</h3>
          <button class="modal-close" @click="showProductModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Name *</label>
              <input v-model="productForm.name" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Category *</label>
              <select v-model="productForm.category_id" class="form-input">
                <option value="">Select</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">SKU</label>
              <input v-model="productForm.sku" class="form-input" placeholder="Optional" />
            </div>
            <div class="form-group">
              <label class="form-label">Unit</label>
              <select v-model="productForm.unit" class="form-input">
                <option value="piece">Piece</option>
                <option value="box">Box</option>
                <option value="kg">KG</option>
                <option value="liter">Liter</option>
                <option value="meter">Meter</option>
                <option value="set">Set</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Unit Price (₹)</label>
              <input v-model="productForm.unit_price" type="number" step="0.01" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Current Stock</label>
              <input v-model="productForm.current_stock" type="number" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Min Stock Level</label>
              <input v-model="productForm.min_stock_level" type="number" class="form-input" />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showProductModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveProduct" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
        </div>
      </div>
    </div>

    <!-- Vendor Modal -->
    <div class="modal-overlay" v-if="showVendorModal" @click.self="showVendorModal = false">
      <div class="modal" style="max-width: 480px;">
        <div class="modal-header">
          <h3>{{ editVendor ? 'Edit Vendor' : 'Add Vendor' }}</h3>
          <button class="modal-close" @click="showVendorModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Company Name *</label>
              <input v-model="vendorForm.name" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Contact Person</label>
              <input v-model="vendorForm.contact_person" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Phone *</label>
              <input v-model="vendorForm.phone" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input v-model="vendorForm.email" type="email" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">GST Number</label>
              <input v-model="vendorForm.gst_number" class="form-input" />
            </div>
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Address</label>
              <textarea v-model="vendorForm.address" class="form-input" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showVendorModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveVendor" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
        </div>
      </div>
    </div>

    <!-- Create Order Modal -->
    <div class="modal-overlay" v-if="showOrderModal" @click.self="showOrderModal = false">
      <div class="modal" style="max-width: 640px;">
        <div class="modal-header">
          <h3>Create Purchase Order</h3>
          <button class="modal-close" @click="showOrderModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid" style="margin-bottom: 1rem;">
            <div class="form-group">
              <label class="form-label">Vendor *</label>
              <select v-model="orderForm.vendor_id" class="form-input">
                <option value="">Select vendor</option>
                <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Order Date *</label>
              <input v-model="orderForm.order_date" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Expected Delivery</label>
              <input v-model="orderForm.delivery_date" type="date" class="form-input" />
            </div>
          </div>
          <h4 style="margin-bottom: 0.75rem;">Order Items</h4>
          <table class="data-table" style="margin-bottom: 0.75rem;">
            <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Total</th><th></th></tr></thead>
            <tbody>
              <tr v-if="!orderForm.items.length"><td colspan="5" class="text-center" style="padding: 0.75rem; color: var(--text-muted);">No items added</td></tr>
              <tr v-for="(item, i) in orderForm.items" :key="i">
                <td>{{ products.find(p => p.id == item.product_id)?.name }}</td>
                <td>{{ item.quantity_ordered }}</td>
                <td>₹{{ item.unit_price }}</td>
                <td>₹{{ item.quantity_ordered * item.unit_price }}</td>
                <td><button class="btn btn-sm btn-danger-ghost" @click="orderForm.items.splice(i, 1)">✕</button></td>
              </tr>
            </tbody>
          </table>
          <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <select v-model="newOrderItem.product_id" class="form-input" style="width: 180px;">
              <option value="">Select product</option>
              <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <input v-model="newOrderItem.quantity_ordered" type="number" class="form-input" placeholder="Qty" style="width: 80px;" />
            <input v-model="newOrderItem.unit_price" type="number" step="0.01" class="form-input" placeholder="Price" style="width: 100px;" />
            <button class="btn btn-ghost" @click="addOrderItem">+ Add</button>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showOrderModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveOrder" :disabled="saving || !orderForm.items.length">{{ saving ? 'Saving...' : 'Create Order' }}</button>
        </div>
      </div>
    </div>

    <!-- Receive Order Modal -->
    <div class="modal-overlay" v-if="showReceiveModal" @click.self="showReceiveModal = false">
      <div class="modal" style="max-width: 560px;">
        <div class="modal-header">
          <h3>Receive — {{ activeOrder?.order_number }}</h3>
          <button class="modal-close" @click="showReceiveModal = false">✕</button>
        </div>
        <div class="modal-body">
          <table class="data-table">
            <thead><tr><th>Product</th><th>Ordered</th><th>Previously Received</th><th>Receiving Now</th></tr></thead>
            <tbody>
              <tr v-for="item in receiveItems" :key="item.id">
                <td>{{ item.product?.name }}</td>
                <td>{{ item.quantity_ordered }}</td>
                <td>{{ item.quantity_received }}</td>
                <td><input v-model="item._receiving" type="number" :max="item.quantity_ordered - item.quantity_received" min="0" class="form-input" style="width: 80px;" /></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showReceiveModal = false">Cancel</button>
          <button class="btn btn-primary" @click="confirmReceive" :disabled="saving">{{ saving ? 'Saving...' : 'Confirm Receipt' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { inventoryService } from '@/services/api'

const activeTab = ref('products')
const tabs = [
  { key: 'products', label: 'Products' },
  { key: 'vendors', label: 'Vendors' },
  { key: 'orders', label: 'Purchase Orders' },
]

const statCards = [
  { key: 'total_products', label: 'Products', prefix: '' },
  { key: 'low_stock', label: 'Low Stock', prefix: '' },
  { key: 'total_vendors', label: 'Vendors', prefix: '' },
  { key: 'pending_orders', label: 'Pending Orders', prefix: '' },
  { key: 'total_stock_value', label: 'Stock Value', prefix: '₹' },
]

const stats = ref<any>({})
const products = ref<any[]>([])
const vendors = ref<any[]>([])
const orders = ref<any[]>([])
const categories = ref<any[]>([])
const saving = ref(false)
const loadingProducts = ref(false)
const loadingVendors = ref(false)
const loadingOrders = ref(false)
const showProductModal = ref(false)
const showVendorModal = ref(false)
const showOrderModal = ref(false)
const showReceiveModal = ref(false)
const editProduct = ref<any>(null)
const editVendor = ref<any>(null)
const activeOrder = ref<any>(null)
const receiveItems = ref<any[]>([])

const productPagination = reactive({ current_page: 1, last_page: 1 })
const vendorPagination = reactive({ current_page: 1, last_page: 1 })
const orderPagination = reactive({ current_page: 1, last_page: 1 })
const productFilters = reactive({ category_id: '', low_stock: false, search: '' })
const orderFilters = reactive({ status: '' })

const productForm = reactive({ name: '', category_id: '', sku: '', unit: 'piece', unit_price: '', current_stock: 0, min_stock_level: 5 })
const vendorForm = reactive({ name: '', contact_person: '', phone: '', email: '', gst_number: '', address: '' })
const orderForm = reactive({ vendor_id: '', order_date: '', delivery_date: '', items: [] as any[] })
const newOrderItem = reactive({ product_id: '', quantity_ordered: '', unit_price: '' })

async function loadProducts(page = 1) {
  loadingProducts.value = true
  try {
    const res = await inventoryService.getProducts({ ...productFilters, page })
    products.value = res.data.data
    Object.assign(productPagination, res.data.pagination)
  } finally {
    loadingProducts.value = false
  }
}

async function loadVendors(page = 1) {
  loadingVendors.value = true
  try {
    const res = await inventoryService.getVendors({ page })
    vendors.value = res.data.data
    Object.assign(vendorPagination, res.data.pagination)
  } finally {
    loadingVendors.value = false
  }
}

async function loadOrders(page = 1) {
  loadingOrders.value = true
  try {
    const res = await inventoryService.getOrders({ ...orderFilters, page })
    orders.value = res.data.data
    Object.assign(orderPagination, res.data.pagination)
  } finally {
    loadingOrders.value = false
  }
}

async function loadStats() {
  try {
    const [statsRes, catRes] = await Promise.all([inventoryService.getStats(), inventoryService.getCategories()])
    stats.value = statsRes.data.data
    categories.value = catRes.data.data
  } catch {}
}

function openProductModal(item?: any) {
  editProduct.value = item || null
  if (item) {
    Object.assign(productForm, { name: item.name, category_id: item.category_id, sku: item.sku || '', unit: item.unit, unit_price: item.unit_price, current_stock: item.current_stock, min_stock_level: item.min_stock_level })
  } else {
    Object.assign(productForm, { name: '', category_id: '', sku: '', unit: 'piece', unit_price: '', current_stock: 0, min_stock_level: 5 })
  }
  showProductModal.value = true
}

async function saveProduct() {
  if (!productForm.name || !productForm.category_id) return
  saving.value = true
  try {
    if (editProduct.value) {
      await inventoryService.updateProduct(editProduct.value.id, productForm)
    } else {
      await inventoryService.createProduct(productForm)
    }
    showProductModal.value = false
    await Promise.all([loadProducts(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving product')
  } finally {
    saving.value = false
  }
}

async function deleteProduct(id: number) {
  if (!confirm('Delete this product?')) return
  await inventoryService.deleteProduct(id)
  await Promise.all([loadProducts(), loadStats()])
}

function openVendorModal(item?: any) {
  editVendor.value = item || null
  if (item) {
    Object.assign(vendorForm, { name: item.name, contact_person: item.contact_person || '', phone: item.phone, email: item.email || '', gst_number: item.gst_number || '', address: item.address || '' })
  } else {
    Object.assign(vendorForm, { name: '', contact_person: '', phone: '', email: '', gst_number: '', address: '' })
  }
  showVendorModal.value = true
}

async function saveVendor() {
  if (!vendorForm.name || !vendorForm.phone) return
  saving.value = true
  try {
    if (editVendor.value) {
      await inventoryService.updateVendor(editVendor.value.id, vendorForm)
    } else {
      await inventoryService.createVendor(vendorForm)
    }
    showVendorModal.value = false
    await Promise.all([loadVendors(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving vendor')
  } finally {
    saving.value = false
  }
}

async function deleteVendor(id: number) {
  if (!confirm('Delete this vendor?')) return
  await inventoryService.deleteVendor(id)
  await Promise.all([loadVendors(), loadStats()])
}

function openOrderModal() {
  Object.assign(orderForm, { vendor_id: '', order_date: new Date().toISOString().split('T')[0], delivery_date: '', items: [] })
  showOrderModal.value = true
}

function addOrderItem() {
  if (!newOrderItem.product_id || !newOrderItem.quantity_ordered || !newOrderItem.unit_price) return
  orderForm.items.push({ ...newOrderItem })
  Object.assign(newOrderItem, { product_id: '', quantity_ordered: '', unit_price: '' })
}

async function saveOrder() {
  if (!orderForm.vendor_id || !orderForm.order_date || !orderForm.items.length) return
  saving.value = true
  try {
    await inventoryService.createOrder(orderForm)
    showOrderModal.value = false
    await Promise.all([loadOrders(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error creating order')
  } finally {
    saving.value = false
  }
}

function openReceiveModal(order: any) {
  activeOrder.value = order
  receiveItems.value = order.items.map((i: any) => ({ ...i, _receiving: 0 }))
  showReceiveModal.value = true
}

async function confirmReceive() {
  saving.value = true
  try {
    await inventoryService.receiveOrder(activeOrder.value.id, {
      items: receiveItems.value.map(i => ({ id: i.id, quantity_received: i.quantity_received + Number(i._receiving) })),
    })
    showReceiveModal.value = false
    await Promise.all([loadOrders(), loadProducts(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error receiving order')
  } finally {
    saving.value = false
  }
}

function orderStatusBadge(status: string) {
  const map: Record<string, string> = { pending: 'badge-warning', received: 'badge-success', partial: 'badge-primary', cancelled: 'badge-secondary' }
  return map[status] || 'badge-secondary'
}

function fmtNum(n: number) { return (n || 0).toLocaleString('en-IN') }

onMounted(() => Promise.all([loadStats(), loadProducts(), loadVendors(), loadOrders()]))
</script>
