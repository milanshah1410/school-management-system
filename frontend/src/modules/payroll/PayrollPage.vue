<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Payroll</h1>
        <p class="page-subtitle">Manage teacher salaries and payroll processing</p>
      </div>
      <div style="display: flex; gap: 0.75rem;">
        <button class="btn btn-ghost" @click="showStructureModal = true">Salary Structures</button>
        <button class="btn btn-primary" @click="showGenerateModal = true">Generate Payroll</button>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.5rem;">
      <div class="stat-card">
        <div class="stat-value">₹{{ fmtNum(stats.this_month_total) }}</div>
        <div class="stat-label">This Month Total</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">₹{{ fmtNum(stats.this_month_paid) }}</div>
        <div class="stat-label">Paid This Month</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.pending_approval ?? 0 }}</div>
        <div class="stat-label">Pending Approval</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.total_employees ?? 0 }}</div>
        <div class="stat-label">Total Employees</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom: 1rem;">
      <div class="card-body" style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <select v-model="filters.month" class="form-input" style="width: 130px;" @change="() => loadPayroll()">
          <option v-for="(m, i) in months" :key="i+1" :value="i+1">{{ m }}</option>
        </select>
        <select v-model="filters.year" class="form-input" style="width: 100px;" @change="() => loadPayroll()">
          <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
        </select>
        <select v-model="filters.status" class="form-input" style="width: 140px;" @change="() => loadPayroll()">
          <option value="">All Status</option>
          <option value="draft">Draft</option>
          <option value="approved">Approved</option>
          <option value="paid">Paid</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Month/Year</th>
              <th>Basic</th>
              <th>Allowances</th>
              <th>Deductions</th>
              <th>Net Salary</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="8" class="text-center" style="padding: 2rem;">Loading...</td></tr>
            <tr v-else-if="!payrolls.length"><td colspan="8" class="text-center" style="padding: 2rem; color: var(--text-muted);">No payroll records. Generate payroll to get started.</td></tr>
            <tr v-for="p in payrolls" :key="p.id">
              <td>{{ p.user?.name ?? 'Employee #' + p.user_id }}</td>
              <td>{{ months[p.month - 1] }} {{ p.year }}</td>
              <td>₹{{ fmtNum(p.basic_salary) }}</td>
              <td class="text-success">+₹{{ fmtNum(p.total_allowances) }}</td>
              <td class="text-danger">-₹{{ fmtNum(p.total_deductions) }}</td>
              <td style="font-weight: 600;">₹{{ fmtNum(p.net_salary) }}</td>
              <td>
                <span class="badge" :class="statusBadge(p.status)">{{ p.status }}</span>
              </td>
              <td>
                <div style="display: flex; gap: 0.5rem;">
                  <button v-if="p.status === 'draft'" class="btn btn-sm btn-primary" @click="approvePayroll(p.id)">Approve</button>
                  <button v-if="p.status === 'approved'" class="btn btn-sm btn-success" @click="openMarkPaid(p)">Mark Paid</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="goPage(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="goPage(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Generate Modal -->
    <div class="modal-overlay" v-if="showGenerateModal" @click.self="showGenerateModal = false">
      <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
          <h3>Generate Payroll</h3>
          <button class="modal-close" @click="showGenerateModal = false">✕</button>
        </div>
        <div class="modal-body">
          <p style="color: var(--text-muted); margin-bottom: 1rem; font-size: 0.875rem;">This will generate payroll records for all active teachers for the selected month.</p>
          <div class="form-group">
            <label class="form-label">Month *</label>
            <select v-model="generateForm.month" class="form-input">
              <option v-for="(m, i) in months" :key="i+1" :value="i+1">{{ m }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Year *</label>
            <select v-model="generateForm.year" class="form-input">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showGenerateModal = false">Cancel</button>
          <button class="btn btn-primary" @click="generatePayroll" :disabled="generating">{{ generating ? 'Generating...' : 'Generate' }}</button>
        </div>
      </div>
    </div>

    <!-- Mark Paid Modal -->
    <div class="modal-overlay" v-if="showPaidModal" @click.self="showPaidModal = false">
      <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
          <h3>Mark as Paid</h3>
          <button class="modal-close" @click="showPaidModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Payment Date *</label>
            <input v-model="paidForm.payment_date" type="date" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Reference Number</label>
            <input v-model="paidForm.payment_reference" class="form-input" placeholder="Transaction ID" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showPaidModal = false">Cancel</button>
          <button class="btn btn-success" @click="confirmMarkPaid" :disabled="saving">{{ saving ? 'Saving...' : 'Confirm' }}</button>
        </div>
      </div>
    </div>

    <!-- Salary Structures Modal -->
    <div class="modal-overlay" v-if="showStructureModal" @click.self="showStructureModal = false">
      <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
          <h3>Salary Structures</h3>
          <button class="modal-close" @click="showStructureModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div v-if="!structures.length" class="text-center" style="padding: 1rem; color: var(--text-muted);">No structures defined</div>
          <div v-for="s in structures" :key="s.id" style="border: 1px solid var(--border); border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
              <h4 style="margin: 0;">{{ s.name }}</h4>
              <button class="btn btn-sm btn-danger-ghost" @click="deleteStructure(s.id)">Delete</button>
            </div>
            <div style="margin-top: 0.5rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
              <span v-for="c in s.components" :key="c.id" class="badge" :class="c.type === 'earning' ? 'badge-success' : 'badge-danger'">
                {{ c.name }}: {{ c.is_percentage ? c.amount + '%' : '₹' + c.amount }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { payrollService } from '@/services/api'

const payrolls = ref<any[]>([])
const structures = ref<any[]>([])
const stats = ref<any>({})
const loading = ref(false)
const saving = ref(false)
const generating = ref(false)
const showGenerateModal = ref(false)
const showPaidModal = ref(false)
const showStructureModal = ref(false)
const activePaid = ref<any>(null)
const pagination = reactive({ current_page: 1, last_page: 1 })

const months = ['January','February','March','April','May','June','July','August','September','October','November','December']
const yearOptions = [new Date().getFullYear(), new Date().getFullYear() - 1]

const filters = reactive({
  month: new Date().getMonth() + 1,
  year: new Date().getFullYear(),
  status: '',
})
const generateForm = reactive({ month: new Date().getMonth() + 1, year: new Date().getFullYear() })
const paidForm = reactive({ payment_date: '', payment_reference: '' })

async function loadPayroll(page = 1) {
  loading.value = true
  try {
    const res = await payrollService.getAll({ ...filters, page })
    payrolls.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await payrollService.getStats()
    stats.value = res.data.data
  } catch {}
}

async function loadStructures() {
  try {
    const res = await payrollService.getStructures()
    structures.value = res.data.data
  } catch {}
}

async function generatePayroll() {
  generating.value = true
  try {
    const res = await payrollService.generate(generateForm)
    alert(res.data.message || 'Payroll generated')
    showGenerateModal.value = false
    await Promise.all([loadPayroll(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error generating payroll')
  } finally {
    generating.value = false
  }
}

async function approvePayroll(id: number) {
  await payrollService.approve(id)
  await Promise.all([loadPayroll(), loadStats()])
}

function openMarkPaid(p: any) {
  activePaid.value = p
  paidForm.payment_date = ''
  paidForm.payment_reference = ''
  showPaidModal.value = true
}

async function confirmMarkPaid() {
  if (!paidForm.payment_date) return
  saving.value = true
  try {
    await payrollService.markPaid(activePaid.value.id, paidForm)
    showPaidModal.value = false
    await Promise.all([loadPayroll(), loadStats()])
  } finally {
    saving.value = false
  }
}

async function deleteStructure(id: number) {
  if (!confirm('Deactivate this structure?')) return
  await payrollService.deleteStructure(id)
  await loadStructures()
}

function goPage(page: number) { loadPayroll(page) }

function statusBadge(s: string) {
  return { draft: 'badge-secondary', approved: 'badge-warning', paid: 'badge-success' }[s] || 'badge-secondary'
}

function fmtNum(n: number) { return (n || 0).toLocaleString('en-IN') }

onMounted(() => Promise.all([loadPayroll(), loadStats(), loadStructures()]))
</script>
