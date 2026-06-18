<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Fee Management</h1>
        <p class="page-subtitle">Manage student fees and payments</p>
      </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-grid mb-4" v-if="summary">
      <div class="stat-card">
        <div class="stat-number">₹{{ formatCurrency(summary.total_collected) }}</div>
        <div class="stat-label">Total Collected</div>
      </div>
      <div class="stat-card">
        <div class="stat-number text-danger">₹{{ formatCurrency(summary.total_outstanding) }}</div>
        <div class="stat-label">Outstanding</div>
      </div>
      <div class="stat-card">
        <div class="stat-number text-warning">{{ summary.overdue_count }}</div>
        <div class="stat-label">Overdue Students</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs mb-4">
      <button v-for="tab in tabs" :key="tab.id" class="tab-btn" :class="{ active: activeTab === tab.id }" @click="activeTab = tab.id">
        {{ tab.label }}
      </button>
    </div>

    <!-- Student Fees -->
    <div v-if="activeTab === 'collections'" class="card">
      <div class="filters-row mb-4">
        <input v-model="search" class="form-input" placeholder="Search student name or admission no..." @input="debouncedSearch" />
        <select v-model="statusFilter" class="form-select" @change="loadFees">
          <option value="">All Status</option>
          <option value="pending">Pending</option>
          <option value="partial">Partial</option>
          <option value="paid">Paid</option>
          <option value="overdue">Overdue</option>
        </select>
      </div>

      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <table v-else-if="fees.length > 0" class="data-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Fee Type</th>
            <th>Amount</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Due Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="fee in fees" :key="fee.id">
            <td>
              <div class="font-semibold">{{ fee.student?.user?.name }}</div>
              <div class="text-sm text-gray">{{ fee.student?.admission_number }}</div>
            </td>
            <td>{{ fee.feeStructure?.feeCategory?.name ?? '—' }}</td>
            <td>₹{{ formatCurrency(fee.amount) }}</td>
            <td class="text-success">₹{{ formatCurrency(fee.paid_amount) }}</td>
            <td class="text-danger">₹{{ formatCurrency(fee.balance_amount) }}</td>
            <td>{{ fee.due_date }}</td>
            <td><span class="badge" :class="feeBadge(fee.status)">{{ fee.status }}</span></td>
            <td>
              <button v-if="fee.status !== 'paid'" class="btn btn-primary btn-sm" @click="openPayment(fee)">Pay</button>
            </td>
          </tr>
        </tbody>
      </table>
      <div v-else class="empty-state">No fee records found</div>
    </div>

    <!-- Fee Categories -->
    <div v-if="activeTab === 'categories'" class="card">
      <div class="flex justify-end mb-4">
        <button class="btn btn-primary btn-sm" @click="openAddCategory">+ Add Category</button>
      </div>
      <div v-if="categories.length === 0" class="empty-state">No categories found</div>
      <table v-else class="data-table">
        <thead>
          <tr><th>Name</th><th>Description</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <tr v-for="cat in categories" :key="cat.id">
            <td class="font-semibold">{{ cat.name }}</td>
            <td class="text-gray">{{ cat.description ?? '—' }}</td>
            <td>
              <button class="btn btn-danger btn-sm" @click="deleteCategory(cat)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Payment Modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showPaymentModal" @click.self="showPaymentModal = false">
        <div class="modal" style="min-width:400px">
          <div class="modal-header">
            <h3 class="modal-title">Record Payment</h3>
            <button class="close-btn" @click="showPaymentModal = false">×</button>
          </div>
          <div v-if="selectedFee" class="fee-info">
            <div class="fee-info-row">
              <span>Student:</span><strong>{{ selectedFee.student?.user?.name }}</strong>
            </div>
            <div class="fee-info-row">
              <span>Balance:</span><strong class="text-danger">₹{{ formatCurrency(selectedFee.balance_amount) }}</strong>
            </div>
          </div>
          <form @submit.prevent="processPayment">
            <div class="form-group">
              <label class="form-label">Amount *</label>
              <input v-model="paymentForm.amount" type="number" class="form-input" :max="selectedFee?.balance_amount" required />
            </div>
            <div class="form-group">
              <label class="form-label">Payment Method</label>
              <select v-model="paymentForm.payment_method" class="form-select">
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cheque">Cheque</option>
                <option value="online">Online</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Remarks</label>
              <input v-model="paymentForm.remarks" class="form-input" />
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showPaymentModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="paying">{{ paying ? 'Processing...' : 'Process Payment' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Add Category Modal -->
      <div class="modal-overlay" v-if="showCategoryModal" @click.self="showCategoryModal = false">
        <div class="modal" style="min-width:380px">
          <div class="modal-header">
            <h3 class="modal-title">Add Fee Category</h3>
            <button class="close-btn" @click="showCategoryModal = false">×</button>
          </div>
          <form @submit.prevent="saveCategory">
            <div class="form-group">
              <label class="form-label">Name *</label>
              <input v-model="categoryForm.name" class="form-input" required />
            </div>
            <div class="form-group">
              <label class="form-label">Description</label>
              <input v-model="categoryForm.description" class="form-input" />
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showCategoryModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary">Save</button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { feeService } from '@/services/api'

const fees = ref<any[]>([])
const categories = ref<any[]>([])
const summary = ref<any>(null)
const loading = ref(false)
const showPaymentModal = ref(false)
const showCategoryModal = ref(false)
const selectedFee = ref<any>(null)
const paying = ref(false)
const search = ref('')
const statusFilter = ref('')
const activeTab = ref('collections')

const tabs = [
  { id: 'collections', label: 'Collections' },
  { id: 'categories', label: 'Categories' },
]

const paymentForm = ref({ amount: '', payment_method: 'cash', remarks: '' })
const categoryForm = ref({ name: '', description: '' })

function formatCurrency(n: any) {
  return Number(n ?? 0).toLocaleString('en-IN')
}

function feeBadge(status: string) {
  const map: Record<string, string> = { paid: 'badge-success', partial: 'badge-warning', pending: 'badge-info', overdue: 'badge-danger' }
  return map[status] ?? 'badge-gray'
}

let searchTimeout: ReturnType<typeof setTimeout>
function debouncedSearch() {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => loadFees(), 400)
}

async function loadFees() {
  loading.value = true
  try {
    const res = await feeService.getStudentFees({ search: search.value, status: statusFilter.value })
    fees.value = res.data.data ?? []
  } finally {
    loading.value = false
  }
}

async function loadCategories() {
  const res = await feeService.getCategories()
  categories.value = res.data.data ?? []
}

function openPayment(fee: any) {
  selectedFee.value = fee
  paymentForm.value = { amount: String(fee.balance_amount), payment_method: 'cash', remarks: '' }
  showPaymentModal.value = true
}

async function processPayment() {
  paying.value = true
  try {
    await feeService.recordPayment(selectedFee.value.id, paymentForm.value)
    showPaymentModal.value = false
    loadFees()
  } catch (e: any) {
    alert(e?.response?.data?.message ?? 'Payment failed')
  } finally {
    paying.value = false
  }
}

function openAddCategory() {
  categoryForm.value = { name: '', description: '' }
  showCategoryModal.value = true
}

async function saveCategory() {
  await feeService.createCategory(categoryForm.value)
  showCategoryModal.value = false
  loadCategories()
}

async function deleteCategory(cat: any) {
  if (!confirm(`Delete category "${cat.name}"?`)) return
  await feeService.deleteCategory(cat.id)
  loadCategories()
}

onMounted(() => {
  loadFees()
  loadCategories()
})
</script>

<style scoped>
.summary-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.tabs { display: flex; gap: 0.25rem; border-bottom: 2px solid #e2e8f0; }
.tab-btn { padding: 0.625rem 1.25rem; border: none; background: none; cursor: pointer; font-size: 0.875rem; font-weight: 500; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.15s; }
.tab-btn.active { color: #4f46e5; border-bottom-color: #4f46e5; }
.filters-row { display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem; }
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.text-danger { color: #dc2626; }
.text-success { color: #16a34a; }
.text-warning { color: #d97706; }
.fee-info { background: #f8fafc; border-radius: 8px; padding: 0.75rem 1rem; margin-bottom: 1rem; }
.fee-info-row { display: flex; justify-content: space-between; padding: 0.25rem 0; font-size: 0.875rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
</style>
