<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Certificates</h1>
        <p class="page-subtitle">Issue and manage student certificates</p>
      </div>
      <button class="btn btn-primary" @click="openModal()">
        <PlusIcon class="btn-icon" /> Issue Certificate
      </button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(5, 1fr); margin-bottom: 1.5rem;" v-if="stats">
      <div class="stat-card">
        <div class="stat-value">{{ stats.total }}</div>
        <div class="stat-label">Total Issued</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.this_month }}</div>
        <div class="stat-label">This Month</div>
      </div>
      <div class="stat-card" v-for="(count, type) in stats.by_type" :key="type">
        <div class="stat-value">{{ count }}</div>
        <div class="stat-label" style="text-transform: capitalize;">{{ type }}</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom: 1rem;">
      <div class="card-body" style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <select v-model="filters.type" class="form-input" style="width: 160px;" @change="() => loadCertificates()">
          <option value="">All Types</option>
          <option value="bonafide">Bonafide</option>
          <option value="leaving">Leaving</option>
          <option value="character">Character</option>
          <option value="migration">Migration</option>
          <option value="other">Other</option>
        </select>
        <input v-model="filters.search" class="form-input" placeholder="Search student or cert no..." style="width: 240px;"
          @input="() => loadCertificates()" />
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Certificate No.</th>
              <th>Student</th>
              <th>Type</th>
              <th>Issue Date</th>
              <th>Purpose</th>
              <th>Issued By</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="text-center" style="padding: 2rem;">Loading...</td></tr>
            <tr v-else-if="!certificates.length"><td colspan="7" class="text-center" style="padding: 2rem; color: var(--text-muted);">No certificates issued</td></tr>
            <tr v-for="cert in certificates" :key="cert.id">
              <td><span style="font-family: monospace; font-weight: 600;">{{ cert.certificate_number }}</span></td>
              <td>{{ cert.student?.user?.name }}</td>
              <td><span class="badge" :class="typeBadge(cert.type)" style="text-transform: capitalize;">{{ cert.type }}</span></td>
              <td>{{ cert.issue_date }}</td>
              <td>{{ cert.purpose || '—' }}</td>
              <td>{{ cert.issued_by?.name || '—' }}</td>
              <td>
                <button class="btn btn-sm btn-danger-ghost" @click="deleteCert(cert.id)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadCertificates(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadCertificates(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Issue Modal -->
    <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
      <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
          <h3>Issue Certificate</h3>
          <button class="modal-close" @click="showModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Student *</label>
            <select v-model="form.student_id" class="form-input">
              <option value="">Select student</option>
              <option v-for="s in students" :key="s.id" :value="s.id">{{ s.user?.name }} ({{ s.admission_number }})</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Certificate Type *</label>
            <select v-model="form.type" class="form-input">
              <option value="">Select type</option>
              <option value="bonafide">Bonafide</option>
              <option value="leaving">Leaving</option>
              <option value="character">Character</option>
              <option value="migration">Migration</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Issue Date *</label>
            <input v-model="form.issue_date" type="date" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Purpose / Reason</label>
            <textarea v-model="form.purpose" class="form-input" rows="3" placeholder="Reason for issuing certificate..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal = false">Cancel</button>
          <button class="btn btn-primary" @click="issueCertificate" :disabled="saving">{{ saving ? 'Issuing...' : 'Issue Certificate' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { certificateService, studentService } from '@/services/api'

const certificates = ref<any[]>([])
const students = ref<any[]>([])
const stats = ref<any>(null)
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = reactive({ type: '', search: '' })
const form = reactive({ student_id: '', type: '', issue_date: '', purpose: '' })

async function loadCertificates(page = 1) {
  loading.value = true
  try {
    const res = await certificateService.getAll({ ...filters, page })
    certificates.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await certificateService.getStats()
    stats.value = res.data.data
  } catch {}
}

function openModal() {
  Object.assign(form, { student_id: '', type: '', issue_date: new Date().toISOString().split('T')[0], purpose: '' })
  showModal.value = true
}

async function issueCertificate() {
  if (!form.student_id || !form.type || !form.issue_date) return
  saving.value = true
  try {
    await certificateService.create(form)
    showModal.value = false
    await Promise.all([loadCertificates(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error issuing certificate')
  } finally {
    saving.value = false
  }
}

async function deleteCert(id: number) {
  if (!confirm('Delete this certificate?')) return
  await certificateService.delete(id)
  await Promise.all([loadCertificates(), loadStats()])
}

function typeBadge(type: string) {
  const map: Record<string, string> = {
    bonafide: 'badge-primary', leaving: 'badge-warning',
    character: 'badge-success', migration: 'badge-secondary', other: 'badge-secondary',
  }
  return map[type] || 'badge-secondary'
}

onMounted(async () => {
  const res = await studentService.getAll({ per_page: 200 })
  students.value = res.data.data
  await Promise.all([loadCertificates(), loadStats()])
})
</script>
