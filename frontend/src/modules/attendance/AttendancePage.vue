<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Attendance</h1>
      <p class="page-subtitle">Mark and view student attendance</p>
    </div>

    <!-- Controls -->
    <div class="card mb-4">
      <div class="filters-row">
        <div class="form-group" style="margin:0">
          <label class="form-label">Date</label>
          <input v-model="filters.date" type="date" class="form-input" @change="loadAttendance" />
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Class</label>
          <select v-model="filters.class_id" class="form-select" @change="loadAttendance">
            <option value="">Select Class</option>
            <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
          </select>
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Section</label>
          <select v-model="filters.section_id" class="form-select" @change="loadAttendance">
            <option value="">All Sections</option>
            <option v-for="sec in sections" :key="sec.id" :value="sec.id">{{ sec.name }}</option>
          </select>
        </div>
      </div>
    </div>

    <div class="card" v-if="filters.class_id">
      <div class="flex justify-between items-center mb-4">
        <h2 class="section-title">
          Students —
          <span class="text-gray">{{ filters.date }}</span>
        </h2>
        <button class="btn btn-primary btn-sm" @click="submitAttendance" :disabled="saving">
          {{ saving ? 'Saving...' : 'Save Attendance' }}
        </button>
      </div>

      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="attendanceList.length === 0" class="empty-state">No students in this class</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Admission No</th>
            <th>Status</th>
            <th>Remarks</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in attendanceList" :key="row.student_id">
            <td>
              <div class="student-cell">
                <div class="student-avatar">{{ initials(row.name) }}</div>
                <span class="font-semibold">{{ row.name }}</span>
              </div>
            </td>
            <td>{{ row.admission_number }}</td>
            <td>
              <div class="status-btns">
                <button
                  v-for="s in statuses"
                  :key="s.value"
                  type="button"
                  class="status-btn"
                  :class="[s.cls, { active: row.status === s.value }]"
                  @click="row.status = s.value"
                >{{ s.label }}</button>
              </div>
            </td>
            <td>
              <input v-model="row.remarks" class="form-input" placeholder="Optional remarks" style="max-width:200px" />
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Quick action buttons -->
      <div class="quick-actions" v-if="attendanceList.length > 0">
        <button class="btn btn-secondary btn-sm" @click="markAll('present')">Mark All Present</button>
        <button class="btn btn-secondary btn-sm" @click="markAll('absent')">Mark All Absent</button>
      </div>
    </div>

    <div class="card" v-else>
      <div class="empty-state">
        <p>Select a class and date to mark attendance</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { attendanceService, classService } from '@/services/api'

const classes = ref<any[]>([])
const sections = ref<any[]>([])
const attendanceList = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)

const today = new Date().toISOString().split('T')[0]
const filters = ref({ date: today, class_id: '', section_id: '' })

const statuses = [
  { value: 'present', label: 'P', cls: 'present' },
  { value: 'absent', label: 'A', cls: 'absent' },
  { value: 'late', label: 'L', cls: 'late' },
  { value: 'half_day', label: 'H', cls: 'half' },
  { value: 'holiday', label: 'Ho', cls: 'holiday' },
]

function initials(name: string = '') {
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
}

async function loadClasses() {
  const res = await classService.getAll()
  classes.value = res.data.data ?? []
}

async function loadAttendance() {
  if (!filters.value.class_id) return
  loading.value = true
  try {
    const res = await attendanceService.getStudentAttendance(filters.value)
    const students: any[] = res.data.data?.students ?? []
    const existing: any[] = res.data.data?.attendance ?? []

    attendanceList.value = students.map(s => {
      const record = existing.find(r => r.student_id === s.id)
      return {
        student_id: s.id,
        name: s.user?.name ?? '',
        admission_number: s.admission_number,
        status: record?.status ?? 'present',
        remarks: record?.remarks ?? ''
      }
    })
  } finally {
    loading.value = false
  }
}

function markAll(status: string) {
  attendanceList.value.forEach(row => row.status = status)
}

async function submitAttendance() {
  saving.value = true
  try {
    await attendanceService.markStudents({
      date: filters.value.date,
      class_id: filters.value.class_id,
      section_id: filters.value.section_id || null,
      attendance: attendanceList.value.map(r => ({
        student_id: r.student_id,
        status: r.status,
        remarks: r.remarks
      }))
    })
    alert('Attendance saved successfully!')
  } catch (e: any) {
    alert(e?.response?.data?.message ?? 'Failed to save attendance')
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  loadClasses()
})
</script>

<style scoped>
.filters-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.section-title { font-size: 1rem; font-weight: 600; }
.student-cell { display: flex; align-items: center; gap: 0.75rem; }
.student-avatar { width: 32px; height: 32px; background: #4f46e5; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.75rem; flex-shrink: 0; }
.status-btns { display: flex; gap: 0.25rem; }
.status-btn { padding: 0.25rem 0.625rem; border-radius: 6px; border: 1px solid transparent; cursor: pointer; font-size: 0.8125rem; font-weight: 600; background: #f1f5f9; color: #64748b; transition: all 0.15s; }
.status-btn.present.active { background: #dcfce7; color: #15803d; border-color: #bbf7d0; }
.status-btn.absent.active { background: #fee2e2; color: #dc2626; border-color: #fecaca; }
.status-btn.late.active { background: #fef3c7; color: #d97706; border-color: #fde68a; }
.status-btn.half.active { background: #dbeafe; color: #1d4ed8; border-color: #bfdbfe; }
.status-btn.holiday.active { background: #f3e8ff; color: #7e22ce; border-color: #e9d5ff; }
.quick-actions { display: flex; gap: 0.75rem; padding-top: 1rem; margin-top: 1rem; border-top: 1px solid #f1f5f9; }
</style>
