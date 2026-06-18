<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Examinations</h1>
        <p class="page-subtitle">Manage exams and results</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon width="18" height="18" /> Add Exam
      </button>
    </div>

    <!-- Tabs -->
    <div class="tabs mb-4">
      <button v-for="tab in tabs" :key="tab.id" class="tab-btn" :class="{ active: activeTab === tab.id }" @click="activeTab = tab.id">
        {{ tab.label }}
      </button>
    </div>

    <!-- Exams list -->
    <div v-if="activeTab === 'exams'" class="card">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="exams.length === 0" class="empty-state">No exams found</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Academic Year</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="exam in exams" :key="exam.id">
            <td class="font-semibold">{{ exam.name }}</td>
            <td>{{ exam.examType?.name ?? '—' }}</td>
            <td>{{ exam.academicYear?.name ?? '—' }}</td>
            <td>{{ exam.start_date }}</td>
            <td>{{ exam.end_date }}</td>
            <td><span class="badge" :class="statusBadge(exam.status)">{{ exam.status }}</span></td>
            <td>
              <div class="flex gap-2">
                <button class="btn btn-secondary btn-sm" @click="openEdit(exam)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(exam)">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Exam Types -->
    <div v-if="activeTab === 'types'" class="card">
      <div class="flex justify-end mb-4">
        <button class="btn btn-primary btn-sm" @click="openAddType">+ Add Type</button>
      </div>
      <div v-if="examTypes.length === 0" class="empty-state">No exam types found</div>
      <table v-else class="data-table">
        <thead>
          <tr><th>Name</th><th>Max Marks</th><th>Pass Marks</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <tr v-for="type in examTypes" :key="type.id">
            <td>{{ type.name }}</td>
            <td>{{ type.max_marks ?? '—' }}</td>
            <td>{{ type.pass_marks ?? '—' }}</td>
            <td>
              <button class="btn btn-danger btn-sm" @click="deleteType(type)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Exam Modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
        <div class="modal">
          <div class="modal-header">
            <h3 class="modal-title">{{ editing ? 'Edit Exam' : 'Add Exam' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="save">
            <div class="form-group">
              <label class="form-label">Name *</label>
              <input v-model="form.name" class="form-input" required />
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Exam Type</label>
                <select v-model="form.exam_type_id" class="form-select">
                  <option value="">Select</option>
                  <option v-for="t in examTypes" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Academic Year</label>
                <select v-model="form.academic_year_id" class="form-select">
                  <option value="">Select</option>
                  <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Start Date</label>
                <input v-model="form.start_date" type="date" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">End Date</label>
                <input v-model="form.end_date" type="date" class="form-input" />
              </div>
            </div>
            <div v-if="formError" class="error-alert">{{ formError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Add Type Modal -->
      <div class="modal-overlay" v-if="showTypeModal" @click.self="showTypeModal = false">
        <div class="modal" style="min-width:400px">
          <div class="modal-header">
            <h3 class="modal-title">Add Exam Type</h3>
            <button class="close-btn" @click="showTypeModal = false">×</button>
          </div>
          <form @submit.prevent="saveType">
            <div class="form-group">
              <label class="form-label">Name *</label>
              <input v-model="typeForm.name" class="form-input" required />
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Max Marks</label>
                <input v-model="typeForm.max_marks" type="number" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Pass Marks</label>
                <input v-model="typeForm.pass_marks" type="number" class="form-input" />
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showTypeModal = false">Cancel</button>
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
import { PlusIcon } from '@heroicons/vue/24/outline'
import { examinationService, academicYearService } from '@/services/api'

const exams = ref<any[]>([])
const examTypes = ref<any[]>([])
const academicYears = ref<any[]>([])
const loading = ref(false)
const showModal = ref(false)
const showTypeModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')
const activeTab = ref('exams')

const tabs = [
  { id: 'exams', label: 'Exams' },
  { id: 'types', label: 'Exam Types' },
]

const form = ref({ name: '', exam_type_id: '', academic_year_id: '', start_date: '', end_date: '' })
const typeForm = ref({ name: '', max_marks: '', pass_marks: '' })

function statusBadge(status: string) {
  const map: Record<string, string> = { upcoming: 'badge-info', ongoing: 'badge-warning', completed: 'badge-success', cancelled: 'badge-danger' }
  return map[status] ?? 'badge-gray'
}

async function loadExams() {
  loading.value = true
  try {
    const res = await examinationService.getExams()
    exams.value = res.data.data ?? []
  } finally {
    loading.value = false
  }
}

async function loadExamTypes() {
  const res = await examinationService.getExamTypes()
  examTypes.value = res.data.data ?? []
}

async function loadAcademicYears() {
  const res = await academicYearService.getAll()
  academicYears.value = res.data.data ?? []
}

function openAdd() {
  editing.value = null
  form.value = { name: '', exam_type_id: '', academic_year_id: '', start_date: '', end_date: '' }
  formError.value = ''
  showModal.value = true
}

function openEdit(exam: any) {
  editing.value = exam
  form.value = { name: exam.name, exam_type_id: exam.exam_type_id ?? '', academic_year_id: exam.academic_year_id ?? '', start_date: exam.start_date ?? '', end_date: exam.end_date ?? '' }
  formError.value = ''
  showModal.value = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    if (editing.value) {
      await examinationService.updateExam(editing.value.id, form.value)
    } else {
      await examinationService.createExam(form.value)
    }
    showModal.value = false
    loadExams()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    saving.value = false
  }
}

async function confirmDelete(exam: any) {
  if (!confirm(`Delete exam "${exam.name}"?`)) return
  await examinationService.deleteExam(exam.id)
  loadExams()
}

function openAddType() {
  typeForm.value = { name: '', max_marks: '', pass_marks: '' }
  showTypeModal.value = true
}

async function saveType() {
  await examinationService.createExamType(typeForm.value)
  showTypeModal.value = false
  loadExamTypes()
}

async function deleteType(type: any) {
  if (!confirm(`Delete exam type "${type.name}"?`)) return
  await examinationService.deleteExamType(type.id)
  loadExamTypes()
}

onMounted(() => {
  loadExams()
  loadExamTypes()
  loadAcademicYears()
})
</script>

<style scoped>
.tabs { display: flex; gap: 0.25rem; border-bottom: 2px solid #e2e8f0; }
.tab-btn { padding: 0.625rem 1.25rem; border: none; background: none; cursor: pointer; font-size: 0.875rem; font-weight: 500; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.15s; }
.tab-btn.active { color: #4f46e5; border-bottom-color: #4f46e5; }
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>
