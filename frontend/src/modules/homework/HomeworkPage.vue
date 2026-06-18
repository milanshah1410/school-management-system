<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Homework</h1>
        <p class="page-subtitle">Assign and track homework submissions</p>
      </div>
      <button class="btn btn-primary" @click="openModal()">
        <PlusIcon class="btn-icon" /> Assign Homework
      </button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.5rem;">
      <div class="stat-card" v-for="s in statCards" :key="s.label">
        <div class="stat-value">{{ stats[s.key] ?? 0 }}</div>
        <div class="stat-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom: 1rem;">
      <div class="card-body" style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <select v-model="filters.class_id" class="form-input" style="width: 160px;" @change="() => loadHomework()">
          <option value="">All Classes</option>
          <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-model="filters.subject_id" class="form-input" style="width: 160px;" @change="() => loadHomework()">
          <option value="">All Subjects</option>
          <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <select v-model="filters.status" class="form-input" style="width: 140px;" @change="() => loadHomework()">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="submitted">Submitted</option>
          <option value="graded">Graded</option>
          <option value="closed">Closed</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Class</th>
              <th>Subject</th>
              <th>Assigned</th>
              <th>Due Date</th>
              <th>Status</th>
              <th>Submissions</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="8" class="text-center" style="padding: 2rem;">Loading...</td>
            </tr>
            <tr v-else-if="!homework.length">
              <td colspan="8" class="text-center" style="padding: 2rem; color: var(--text-muted);">No homework assigned yet</td>
            </tr>
            <tr v-for="hw in homework" :key="hw.id">
              <td>
                <div style="font-weight: 500;">{{ hw.title }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);" v-if="hw.description">{{ hw.description.slice(0, 60) }}{{ hw.description.length > 60 ? '...' : '' }}</div>
              </td>
              <td>{{ hw.school_class?.name }}</td>
              <td>{{ hw.subject?.name }}</td>
              <td>{{ hw.assigned_date }}</td>
              <td :class="{ 'text-danger': isOverdue(hw.due_date) && hw.status === 'active' }">
                {{ hw.due_date }}
              </td>
              <td>
                <span class="badge" :class="statusBadge(hw.status)">{{ hw.status }}</span>
              </td>
              <td>
                <button class="btn btn-sm btn-ghost" @click="viewSubmissions(hw)">
                  {{ hw.submissions_count ?? 0 }} submitted
                </button>
              </td>
              <td>
                <div style="display: flex; gap: 0.5rem;">
                  <button class="btn btn-sm btn-ghost" @click="openModal(hw)">Edit</button>
                  <button class="btn btn-sm btn-danger-ghost" @click="deleteHw(hw.id)">Delete</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="goPage(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="goPage(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
      <div class="modal" style="max-width: 560px;">
        <div class="modal-header">
          <h3>{{ editItem ? 'Edit Homework' : 'Assign Homework' }}</h3>
          <button class="modal-close" @click="showModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Title *</label>
              <input v-model="form.title" class="form-input" placeholder="Homework title" />
            </div>
            <div class="form-group">
              <label class="form-label">Class *</label>
              <select v-model="form.class_id" class="form-input">
                <option value="">Select class</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Subject *</label>
              <select v-model="form.subject_id" class="form-input">
                <option value="">Select subject</option>
                <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Due Date *</label>
              <input v-model="form.due_date" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Max Marks</label>
              <input v-model="form.max_marks" type="number" class="form-input" placeholder="100" />
            </div>
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Description</label>
              <textarea v-model="form.description" class="form-input" rows="3" placeholder="Instructions or description..."></textarea>
            </div>
            <div class="form-group" style="grid-column: 1/-1;" v-if="editItem">
              <label class="form-label">Status</label>
              <select v-model="form.status" class="form-input">
                <option value="active">Active</option>
                <option value="closed">Closed</option>
                <option value="graded">Graded</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveHomework" :disabled="saving">
            {{ saving ? 'Saving...' : editItem ? 'Update' : 'Assign' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Submissions Modal -->
    <div class="modal-overlay" v-if="showSubmissions" @click.self="showSubmissions = false">
      <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
          <h3>Submissions — {{ activeHw?.title }}</h3>
          <button class="modal-close" @click="showSubmissions = false">✕</button>
        </div>
        <div class="modal-body">
          <div v-if="loadingSubmissions" class="text-center" style="padding: 2rem;">Loading...</div>
          <div v-else-if="!submissions.length" class="text-center" style="padding: 2rem; color: var(--text-muted);">No submissions yet</div>
          <table class="data-table" v-else>
            <thead>
              <tr>
                <th>Student</th>
                <th>Submitted At</th>
                <th>Status</th>
                <th>Marks</th>
                <th>Remarks</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="sub in submissions" :key="sub.id">
                <td>{{ sub.student?.user?.name }}</td>
                <td>{{ sub.submitted_at }}</td>
                <td><span class="badge" :class="statusBadge(sub.status)">{{ sub.status }}</span></td>
                <td>{{ sub.marks_obtained ?? '—' }}</td>
                <td>{{ sub.remarks ?? '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { homeworkService, classService, subjectService } from '@/services/api'

const homework = ref<any[]>([])
const submissions = ref<any[]>([])
const classes = ref<any[]>([])
const subjects = ref<any[]>([])
const stats = ref<any>({})
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const showSubmissions = ref(false)
const loadingSubmissions = ref(false)
const editItem = ref<any>(null)
const activeHw = ref<any>(null)
const pagination = reactive({ current_page: 1, last_page: 1, total: 0 })

const filters = reactive({ class_id: '', subject_id: '', status: '' })

const statCards = [
  { key: 'total', label: 'Total Assigned' },
  { key: 'active', label: 'Active' },
  { key: 'submissions_today', label: 'Submitted Today' },
  { key: 'overdue', label: 'Overdue' },
]

const form = reactive({
  title: '', class_id: '', subject_id: '', due_date: '',
  max_marks: '', description: '', status: 'active',
})

async function loadHomework(page = 1) {
  loading.value = true
  try {
    const res = await homeworkService.getAll({ ...filters, page, per_page: 15 })
    homework.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await homeworkService.getStats()
    stats.value = res.data.data
  } catch {}
}

function openModal(item?: any) {
  editItem.value = item || null
  if (item) {
    Object.assign(form, {
      title: item.title, class_id: item.class_id, subject_id: item.subject_id,
      due_date: item.due_date, max_marks: item.max_marks, description: item.description,
      status: item.status,
    })
  } else {
    Object.assign(form, { title: '', class_id: '', subject_id: '', due_date: '', max_marks: '', description: '', status: 'active' })
  }
  showModal.value = true
}

async function saveHomework() {
  if (!form.title || !form.class_id || !form.subject_id || !form.due_date) return
  saving.value = true
  try {
    if (editItem.value) {
      await homeworkService.update(editItem.value.id, form)
    } else {
      await homeworkService.create(form)
    }
    showModal.value = false
    await loadHomework()
    await loadStats()
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving homework')
  } finally {
    saving.value = false
  }
}

async function deleteHw(id: number) {
  if (!confirm('Delete this homework?')) return
  await homeworkService.delete(id)
  await loadHomework()
  await loadStats()
}

async function viewSubmissions(hw: any) {
  activeHw.value = hw
  showSubmissions.value = true
  loadingSubmissions.value = true
  try {
    const res = await homeworkService.getSubmissions(hw.id)
    submissions.value = res.data.data
  } finally {
    loadingSubmissions.value = false
  }
}

function goPage(page: number) {
  loadHomework(page)
}

function isOverdue(date: string) {
  return new Date(date) < new Date()
}

function statusBadge(status: string) {
  const map: Record<string, string> = {
    active: 'badge-success', closed: 'badge-secondary', graded: 'badge-primary',
    submitted: 'badge-warning', pending: 'badge-warning',
  }
  return map[status] || 'badge-secondary'
}

onMounted(async () => {
  const [classRes, subjectRes] = await Promise.all([classService.getAll(), subjectService.getAll()])
  classes.value = classRes.data.data
  subjects.value = subjectRes.data.data
  await Promise.all([loadHomework(), loadStats()])
})
</script>
