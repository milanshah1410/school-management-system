<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Audit Logs</h1>
        <p class="page-subtitle">System activity and change history</p>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 1.5rem;" v-if="stats">
      <div class="stat-card">
        <div class="stat-value">{{ stats.total_today }}</div>
        <div class="stat-label">Today</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.total_week }}</div>
        <div class="stat-label">This Week</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.total_month }}</div>
        <div class="stat-label">This Month</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom: 1rem;">
      <div class="card-body" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
        <div class="form-group" style="margin: 0;">
          <label class="form-label" style="font-size: 0.8rem;">Event</label>
          <select v-model="filters.event" class="form-input" style="width: 130px;" @change="() => loadLogs()">
            <option value="">All Events</option>
            <option value="created">Created</option>
            <option value="updated">Updated</option>
            <option value="deleted">Deleted</option>
          </select>
        </div>
        <div class="form-group" style="margin: 0;">
          <label class="form-label" style="font-size: 0.8rem;">Model</label>
          <select v-model="filters.subject_type" class="form-input" style="width: 160px;" @change="() => loadLogs()">
            <option value="">All Models</option>
            <option v-for="m in modelTypes" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
        </div>
        <div class="form-group" style="margin: 0;">
          <label class="form-label" style="font-size: 0.8rem;">From Date</label>
          <input v-model="filters.from_date" type="date" class="form-input" style="width: 155px;" @change="() => loadLogs()" />
        </div>
        <div class="form-group" style="margin: 0;">
          <label class="form-label" style="font-size: 0.8rem;">To Date</label>
          <input v-model="filters.to_date" type="date" class="form-input" style="width: 155px;" @change="() => loadLogs()" />
        </div>
        <button class="btn btn-ghost" @click="resetFilters">Reset</button>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>User</th>
              <th>Event</th>
              <th>Model</th>
              <th>Description</th>
              <th>Changes</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center" style="padding: 2rem;">Loading...</td></tr>
            <tr v-else-if="!logs.length"><td colspan="6" class="text-center" style="padding: 2rem; color: var(--text-muted);">No activity logs found</td></tr>
            <tr v-for="log in logs" :key="log.id">
              <td style="white-space: nowrap; font-size: 0.8rem;">{{ formatDate(log.created_at) }}</td>
              <td>
                <div style="font-weight: 500;">{{ log.causer?.name || 'System' }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ log.causer?.email }}</div>
              </td>
              <td>
                <span class="badge" :class="eventBadge(log.event)">{{ log.event || 'log' }}</span>
              </td>
              <td>
                <div style="font-size: 0.8rem;">{{ shortModel(log.subject_type) }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">#{{ log.subject_id }}</div>
              </td>
              <td style="font-size: 0.875rem;">{{ log.description }}</td>
              <td>
                <button v-if="hasChanges(log)" class="btn btn-sm btn-ghost" @click="showChanges(log)">View</button>
                <span v-else style="color: var(--text-muted); font-size: 0.8rem;">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadLogs(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadLogs(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Changes Modal -->
    <div class="modal-overlay" v-if="showChangesModal" @click.self="showChangesModal = false">
      <div class="modal" style="max-width: 560px;">
        <div class="modal-header">
          <h3>Change Details</h3>
          <button class="modal-close" @click="showChangesModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div v-if="activeLog?.properties?.old">
              <h4 style="margin-bottom: 0.5rem; color: var(--danger);">Before</h4>
              <pre style="background: var(--bg-secondary); padding: 0.75rem; border-radius: 6px; font-size: 0.75rem; overflow-x: auto; white-space: pre-wrap;">{{ JSON.stringify(activeLog.properties.old, null, 2) }}</pre>
            </div>
            <div v-if="activeLog?.properties?.attributes">
              <h4 style="margin-bottom: 0.5rem; color: var(--success);">After</h4>
              <pre style="background: var(--bg-secondary); padding: 0.75rem; border-radius: 6px; font-size: 0.75rem; overflow-x: auto; white-space: pre-wrap;">{{ JSON.stringify(activeLog.properties.attributes, null, 2) }}</pre>
            </div>
            <div v-if="!activeLog?.properties?.old && !activeLog?.properties?.attributes" style="grid-column: 1/-1;">
              <pre style="background: var(--bg-secondary); padding: 0.75rem; border-radius: 6px; font-size: 0.75rem; overflow-x: auto; white-space: pre-wrap;">{{ JSON.stringify(activeLog?.properties, null, 2) }}</pre>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { auditLogService } from '@/services/api'

const logs = ref<any[]>([])
const stats = ref<any>(null)
const loading = ref(false)
const showChangesModal = ref(false)
const activeLog = ref<any>(null)
const pagination = reactive({ current_page: 1, last_page: 1 })

const filters = reactive({ event: '', subject_type: '', from_date: '', to_date: '' })

const modelTypes = [
  { value: 'Student', label: 'Student' },
  { value: 'Teacher', label: 'Teacher' },
  { value: 'User', label: 'User' },
  { value: 'Notice', label: 'Notice' },
  { value: 'FeePayment', label: 'Fee Payment' },
  { value: 'Exam', label: 'Exam' },
  { value: 'LeaveApplication', label: 'Leave' },
]

async function loadLogs(page = 1) {
  loading.value = true
  try {
    const res = await auditLogService.getAll({ ...filters, page })
    logs.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await auditLogService.getStats()
    stats.value = res.data.data
  } catch {}
}

function resetFilters() {
  Object.assign(filters, { event: '', subject_type: '', from_date: '', to_date: '' })
  loadLogs()
}

function shortModel(type: string) {
  if (!type) return '—'
  return type.split('\\').pop() || type
}

function hasChanges(log: any) {
  return log.properties && Object.keys(log.properties).length > 0
}

function showChanges(log: any) {
  activeLog.value = log
  showChangesModal.value = true
}

function eventBadge(event: string) {
  const map: Record<string, string> = { created: 'badge-success', updated: 'badge-warning', deleted: 'badge-danger' }
  return map[event] || 'badge-secondary'
}

function formatDate(dt: string) {
  if (!dt) return ''
  const d = new Date(dt)
  return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }) + ' ' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })
}

onMounted(() => Promise.all([loadLogs(), loadStats()]))
</script>
