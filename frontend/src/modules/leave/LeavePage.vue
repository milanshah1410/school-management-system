<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Leave Management</h1>
        <p class="page-subtitle">Review and manage staff leave applications</p>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-row" v-if="stats">
      <div class="stat-mini stat-pending">
        <div class="stat-mini-value">{{ stats.pending ?? 0 }}</div>
        <div class="stat-mini-label">Pending</div>
      </div>
      <div class="stat-mini stat-approved">
        <div class="stat-mini-value">{{ stats.approved ?? 0 }}</div>
        <div class="stat-mini-label">Approved ({{ currentYear }})</div>
      </div>
      <div class="stat-mini stat-rejected">
        <div class="stat-mini-value">{{ stats.rejected ?? 0 }}</div>
        <div class="stat-mini-label">Rejected ({{ currentYear }})</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tab-bar">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Applications tab -->
    <div class="card" v-show="activeTab === 'applications'">
      <div class="table-toolbar">
        <input v-model="search" placeholder="Search by name..." class="form-input search-input" @input="loadApplications" />
        <select v-model="statusFilter" class="form-select" style="width:160px" @change="loadApplications">
          <option value="">All Statuses</option>
          <option value="pending">Pending</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </select>
      </div>
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <table v-else class="data-table">
        <thead><tr><th>Applicant</th><th>Leave Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-for="app in applications" :key="app.id">
            <td class="font-semibold">{{ app.user?.name ?? '—' }}</td>
            <td>{{ app.leave_type?.name ?? '—' }}</td>
            <td>{{ formatDate(app.from_date) }}</td>
            <td>{{ formatDate(app.to_date) }}</td>
            <td>{{ app.total_days }}</td>
            <td class="reason-cell">{{ truncate(app.reason, 60) }}</td>
            <td>
              <span class="badge" :class="statusBadge(app.status)">{{ app.status }}</span>
            </td>
            <td>
              <div class="flex gap-1" v-if="app.status === 'pending'">
                <button class="btn btn-success btn-sm" @click="approveApp(app)">Approve</button>
                <button class="btn btn-danger btn-sm" @click="openRejectModal(app)">Reject</button>
              </div>
              <div v-else class="text-sm text-gray">
                {{ app.approved_by ? 'by ' + (app.approved_by?.name ?? '—') : '' }}
              </div>
            </td>
          </tr>
          <tr v-if="applications.length === 0"><td colspan="8" class="empty-state">No applications found</td></tr>
        </tbody>
      </table>
      <div class="pagination-row" v-if="pagination">
        <span class="text-sm text-gray">{{ pagination.total }} applications</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="page--; loadApplications()">‹</button>
          <span class="page-btn active">{{ page }}</span>
          <button class="page-btn" :disabled="page >= (pagination.last_page ?? 1)" @click="page++; loadApplications()">›</button>
        </div>
      </div>
    </div>

    <!-- Leave Types tab -->
    <div class="card" v-show="activeTab === 'types'">
      <div class="types-grid">
        <div v-for="t in leaveTypes" :key="t.id" class="type-card">
          <div class="type-name">{{ t.name }}</div>
          <div class="type-days">{{ t.allowed_days_per_year }} days/year</div>
          <div class="type-badges">
            <span class="badge" :class="t.is_paid ? 'badge-success' : 'badge-gray'">{{ t.is_paid ? 'Paid' : 'Unpaid' }}</span>
            <span class="badge badge-info">{{ t.applies_to }}</span>
          </div>
          <button class="btn btn-danger btn-sm" style="margin-top:0.5rem" @click="deleteType(t.id)">Delete</button>
        </div>
        <div v-if="leaveTypes.length === 0" class="empty-state">No leave types defined</div>
      </div>
      <div class="add-type-form" style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid #f1f5f9">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Name *</label><input v-model="typeForm.name" class="form-input" /></div>
          <div class="form-group"><label class="form-label">Days/Year *</label><input v-model="typeForm.allowed_days_per_year" type="number" min="1" class="form-input" /></div>
          <div class="form-group">
            <label class="form-label">Applies To</label>
            <select v-model="typeForm.applies_to" class="form-select">
              <option value="all">All</option>
              <option value="teacher">Teacher</option>
              <option value="staff">Staff</option>
            </select>
          </div>
          <div class="form-group">
            <label class="flex items-center gap-2" style="margin-top:1.7rem;cursor:pointer">
              <input type="checkbox" v-model="typeForm.is_paid" />
              <span>Paid Leave</span>
            </label>
          </div>
        </div>
        <button class="btn btn-primary" @click="addType">Add Leave Type</button>
      </div>
    </div>

    <!-- Reject modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showRejectModal" @click.self="showRejectModal = false">
        <div class="modal" style="min-width:400px">
          <div class="modal-header">
            <h3 class="modal-title">Reject Application</h3>
            <button class="close-btn" @click="showRejectModal = false">×</button>
          </div>
          <div class="form-group">
            <label class="form-label">Reason for rejection *</label>
            <textarea v-model="rejectRemarks" class="form-input" rows="3" required style="resize:vertical" placeholder="Provide a reason..."></textarea>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" @click="showRejectModal = false">Cancel</button>
            <button class="btn btn-danger" @click="confirmReject" :disabled="!rejectRemarks.trim()">Reject</button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { leaveService } from '@/services/api'

const activeTab = ref('applications')
const tabs = [
  { key: 'applications', label: 'Applications' },
  { key: 'types', label: 'Leave Types' },
]

const currentYear = new Date().getFullYear()
const stats = ref<any>(null)
const applications = ref<any[]>([])
const pagination = ref<any>(null)
const leaveTypes = ref<any[]>([])
const loading = ref(false)
const search = ref('')
const statusFilter = ref('pending')
const page = ref(1)

const showRejectModal = ref(false)
const rejectingApp = ref<any>(null)
const rejectRemarks = ref('')

const typeForm = ref({ name: '', allowed_days_per_year: 10, applies_to: 'all', is_paid: true })

function formatDate(d: string) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
}

function truncate(text: string, len: number) {
  return text.length > len ? text.substring(0, len) + '...' : text
}

function statusBadge(status: string) {
  return { pending: 'badge-warning', approved: 'badge-success', rejected: 'badge-danger' }[status] ?? 'badge-gray'
}

async function loadApplications() {
  loading.value = true
  try {
    const res = await leaveService.getApplications({ search: search.value, status: statusFilter.value, page: page.value })
    applications.value = res.data.data
    pagination.value = res.data.pagination ?? null
  } finally {
    loading.value = false
  }
}

async function loadAll() {
  const [statsRes, typesRes] = await Promise.all([leaveService.getStats(), leaveService.getTypes()])
  stats.value = statsRes.data.data
  leaveTypes.value = typesRes.data.data ?? []
}

async function approveApp(app: any) {
  if (!confirm(`Approve leave for ${app.user?.name}?`)) return
  await leaveService.approve(app.id)
  await Promise.all([loadApplications(), loadAll()])
}

function openRejectModal(app: any) {
  rejectingApp.value = app
  rejectRemarks.value = ''
  showRejectModal.value = true
}

async function confirmReject() {
  if (!rejectRemarks.value.trim()) return
  await leaveService.reject(rejectingApp.value.id, { remarks: rejectRemarks.value })
  showRejectModal.value = false
  await Promise.all([loadApplications(), loadAll()])
}

async function addType() {
  if (!typeForm.value.name) return
  await leaveService.createType(typeForm.value)
  typeForm.value = { name: '', allowed_days_per_year: 10, applies_to: 'all', is_paid: true }
  await loadAll()
}

async function deleteType(id: number | string) {
  if (!confirm('Delete this leave type?')) return
  await leaveService.deleteType(id)
  await loadAll()
}

onMounted(async () => {
  await Promise.all([loadApplications(), loadAll()])
})
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 2rem; color: #94a3b8; }

.stats-row { display: flex; gap: 1rem; margin-bottom: 1rem; }
.stat-mini { background: white; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.875rem 1.25rem; flex: 1; border-top: 3px solid transparent; }
.stat-mini-value { font-size: 1.75rem; font-weight: 700; }
.stat-mini-label { font-size: 0.75rem; color: #94a3b8; margin-top: 2px; }
.stat-pending { border-top-color: #f59e0b; }
.stat-pending .stat-mini-value { color: #d97706; }
.stat-approved { border-top-color: #22c55e; }
.stat-approved .stat-mini-value { color: #16a34a; }
.stat-rejected { border-top-color: #ef4444; }
.stat-rejected .stat-mini-value { color: #dc2626; }

.tab-bar { display: flex; gap: 0.25rem; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; }
.tab-btn { padding: 0.6rem 1.25rem; border: none; background: none; cursor: pointer; font-size: 0.875rem; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab-btn.active { color: #6366f1; border-bottom-color: #6366f1; font-weight: 600; }

.table-toolbar { display: flex; gap: 0.75rem; margin-bottom: 1rem; }
.search-input { flex: 1; max-width: 280px; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f8fafc; text-align: left; padding: 0.75rem 1rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; border-bottom: 1px solid #e2e8f0; }
.data-table td { padding: 0.875rem 1rem; border-bottom: 1px solid #f1f5f9; font-size: 0.875rem; vertical-align: middle; }
.font-semibold { font-weight: 600; }
.reason-cell { max-width: 200px; color: #64748b; }
.text-sm { font-size: 0.8rem; }
.text-gray { color: #94a3b8; }

.pagination-row { display: flex; align-items: center; justify-content: space-between; padding-top: 1rem; margin-top: 1rem; border-top: 1px solid #f1f5f9; }

.types-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
.type-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; }
.type-name { font-weight: 600; margin-bottom: 0.25rem; }
.type-days { font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; }
.type-badges { display: flex; gap: 0.4rem; flex-wrap: wrap; }

.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
</style>
