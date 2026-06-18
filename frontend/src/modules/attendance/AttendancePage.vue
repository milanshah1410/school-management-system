<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Attendance</h1>
      <p class="page-subtitle">Mark and view attendance</p>
    </div>

    <!-- Tab Bar -->
    <div class="tab-bar" style="margin-bottom:1.5rem;">
      <button class="tab-btn" :class="{ active: tab === 'students' }" @click="tab = 'students'">Students</button>
      <button class="tab-btn" :class="{ active: tab === 'staff' }" @click="tab = 'staff'">Staff</button>
    </div>

    <!-- ── STUDENTS TAB ── -->
    <template v-if="tab === 'students'">
      <div class="card mb-4">
        <div class="filters-row">
          <div class="form-group" style="margin:0">
            <label class="form-label">Date</label>
            <input v-model="filters.date" type="date" class="form-input" @change="loadAttendance" />
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Class</label>
            <select v-model="filters.class_id" class="form-input" @change="loadAttendance">
              <option value="">Select Class</option>
              <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
            </select>
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Section</label>
            <select v-model="filters.section_id" class="form-input" @change="loadAttendance">
              <option value="">All Sections</option>
              <option v-for="sec in sections" :key="sec.id" :value="sec.id">{{ sec.name }}</option>
            </select>
          </div>
        </div>
      </div>

      <div class="card" v-if="filters.class_id">
        <div class="flex justify-between items-center mb-4">
          <h2 class="section-title">Students — <span class="text-gray">{{ filters.date }}</span></h2>
          <button class="btn btn-primary btn-sm" @click="submitAttendance" :disabled="saving">{{ saving ? 'Saving...' : 'Save Attendance' }}</button>
        </div>

        <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
        <div v-else-if="!attendanceList.length" class="empty-state">No students in this class</div>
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
                  <button v-for="s in statuses" :key="s.value" type="button" class="status-btn" :class="[s.cls, { active: row.status === s.value }]" @click="row.status = s.value">{{ s.label }}</button>
                </div>
              </td>
              <td>
                <input v-model="row.remarks" class="form-input" placeholder="Optional remarks" style="max-width:200px" />
              </td>
            </tr>
          </tbody>
        </table>

        <div class="quick-actions" v-if="attendanceList.length > 0">
          <button class="btn btn-secondary btn-sm" @click="markAll('present')">Mark All Present</button>
          <button class="btn btn-secondary btn-sm" @click="markAll('absent')">Mark All Absent</button>
        </div>
      </div>

      <div class="card" v-else>
        <div class="empty-state"><p>Select a class and date to mark attendance</p></div>
      </div>
    </template>

    <!-- ── STAFF TAB ── -->
    <template v-if="tab === 'staff'">
      <div class="card mb-4">
        <div class="filters-row" style="grid-template-columns: 1fr 1fr;">
          <div class="form-group" style="margin:0">
            <label class="form-label">Date</label>
            <input v-model="staffDate" type="date" class="form-input" @change="loadStaffAttendance" />
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Department</label>
            <input v-model="staffDept" class="form-input" placeholder="Filter by department" @input="loadStaffAttendance" />
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex justify-between items-center mb-4">
          <h2 class="section-title">Staff — <span class="text-gray">{{ staffDate }}</span></h2>
          <button class="btn btn-primary btn-sm" @click="submitStaffAttendance" :disabled="staffSaving">{{ staffSaving ? 'Saving...' : 'Save Attendance' }}</button>
        </div>

        <div v-if="staffLoading" class="loading-center">Loading...</div>
        <div v-else-if="!staffList.length" class="empty-state">No staff records found. Add rows below.</div>

        <table class="data-table" v-if="staffList.length">
          <thead>
            <tr>
              <th>Name</th>
              <th>Designation</th>
              <th>Status</th>
              <th>Check In</th>
              <th>Check Out</th>
              <th>Remarks</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in staffList" :key="row.staff_id">
              <td>{{ row.name }}</td>
              <td style="font-size:0.8rem;color:var(--text-muted);">{{ row.designation }}</td>
              <td>
                <div class="status-btns">
                  <button v-for="s in statuses" :key="s.value" type="button" class="status-btn" :class="[s.cls, { active: row.status === s.value }]" @click="row.status = s.value">{{ s.label }}</button>
                </div>
              </td>
              <td><input v-model="row.check_in" type="time" class="form-input" style="width:120px;" /></td>
              <td><input v-model="row.check_out" type="time" class="form-input" style="width:120px;" /></td>
              <td><input v-model="row.remarks" class="form-input" placeholder="Remarks" style="max-width:160px;" /></td>
            </tr>
          </tbody>
        </table>

        <!-- If no existing data, show a button to load all staff -->
        <div v-if="!staffList.length" style="margin-top:1rem;text-align:center;">
          <button class="btn btn-ghost" @click="loadAllStaff">Load All Staff</button>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { attendanceService, classService } from '@/services/api'
import api from '@/services/api'

const tab = ref<'students' | 'staff'>('students')
const classes = ref<any[]>([])
const sections = ref<any[]>([])
const attendanceList = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)

// Staff
const staffList = ref<any[]>([])
const staffLoading = ref(false)
const staffSaving = ref(false)
const staffDate = ref(new Date().toISOString().split('T')[0])
const staffDept = ref('')

const today = new Date().toISOString().split('T')[0]
const filters = ref({ date: today, class_id: '', section_id: '' })

const statuses = [
  { value: 'present', label: 'P', cls: 'present' },
  { value: 'absent', label: 'A', cls: 'absent' },
  { value: 'late', label: 'L', cls: 'late' },
  { value: 'half_day', label: 'H', cls: 'half' },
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
    const data = res.data.data
    if (Array.isArray(data)) {
      attendanceList.value = data.map((r: any) => ({
        student_id: r.student_id,
        name: r.name,
        admission_number: r.admission_number ?? '',
        status: r.status ?? 'present',
        remarks: r.remarks ?? '',
      }))
    }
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
      academic_year_id: 1,
      attendances: attendanceList.value.map(r => ({
        student_id: r.student_id,
        status: r.status,
        remarks: r.remarks,
      })),
    })
    alert('Attendance saved successfully!')
  } catch (e: any) {
    alert(e?.response?.data?.message ?? 'Failed to save attendance')
  } finally {
    saving.value = false
  }
}

async function loadStaffAttendance() {
  staffLoading.value = true
  try {
    const res = await attendanceService.getStaffAttendance({ date: staffDate.value, department: staffDept.value })
    const records = res.data.data ?? []
    staffList.value = records.map((r: any) => ({
      staff_id: r.staff_id,
      name: r.staff?.user?.name ?? `Staff #${r.staff_id}`,
      designation: r.staff?.designation ?? '',
      status: r.status ?? 'present',
      check_in: r.check_in ?? '',
      check_out: r.check_out ?? '',
      remarks: r.remarks ?? '',
    }))
  } finally {
    staffLoading.value = false
  }
}

async function loadAllStaff() {
  staffLoading.value = true
  try {
    const res = await api.get('/staff', { params: { status: 'active', per_page: 100 } })
    const staffMembers = res.data.data ?? []
    staffList.value = staffMembers.map((s: any) => ({
      staff_id: s.id,
      name: s.user?.name ?? `Staff #${s.id}`,
      designation: s.designation ?? '',
      status: 'present',
      check_in: '',
      check_out: '',
      remarks: '',
    }))
  } finally {
    staffLoading.value = false
  }
}

async function submitStaffAttendance() {
  staffSaving.value = true
  try {
    await attendanceService.markStaff({
      date: staffDate.value,
      attendances: staffList.value.map(r => ({
        staff_id: r.staff_id,
        status: r.status,
        check_in: r.check_in || null,
        check_out: r.check_out || null,
        remarks: r.remarks || null,
      })),
    })
    alert('Staff attendance saved!')
  } catch (e: any) {
    alert(e?.response?.data?.message ?? 'Failed to save staff attendance')
  } finally {
    staffSaving.value = false
  }
}

onMounted(() => {
  loadClasses()
  loadStaffAttendance()
})
</script>

<style scoped>
.tab-bar { display: flex; gap: 0.5rem; }
.tab-btn { padding: 0.5rem 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; background: white; cursor: pointer; font-size: 0.875rem; }
.tab-btn.active { background: #4f46e5; color: white; border-color: #4f46e5; }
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
.quick-actions { display: flex; gap: 0.75rem; padding-top: 1rem; margin-top: 1rem; border-top: 1px solid #f1f5f9; }
</style>
