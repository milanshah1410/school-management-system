<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Reports</h1>
        <p class="page-subtitle">Generate and view analytical reports</p>
      </div>
    </div>

    <!-- Tab nav -->
    <div class="tabs-nav" style="margin-bottom: 1.5rem;">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Student Enrollment -->
    <div v-if="activeTab === 'students'">
      <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <h3 class="card-title">Student Enrollment</h3>
          <button class="btn btn-primary" @click="loadStudentReport">Generate</button>
        </div>
        <div class="card-body">
          <div v-if="loadingStudents" class="text-center" style="padding: 2rem;">Loading...</div>
          <div v-else-if="studentReport">
            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 1.5rem;">
              <div class="stat-card"><div class="stat-value">{{ studentReport.total_active }}</div><div class="stat-label">Active Students</div></div>
              <div class="stat-card"><div class="stat-value">{{ studentReport.new_this_year }}</div><div class="stat-label">New This Year</div></div>
              <div class="stat-card"><div class="stat-value">{{ studentReport.total_inactive }}</div><div class="stat-label">Inactive</div></div>
            </div>
            <h4 style="margin-bottom: 1rem;">By Gender</h4>
            <div style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
              <span v-for="(count, gender) in studentReport.by_gender" :key="gender" class="badge badge-secondary" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                {{ gender }}: {{ count }}
              </span>
            </div>
            <h4 style="margin-bottom: 1rem;">Monthly Admissions ({{ new Date().getFullYear() }})</h4>
            <div style="display: flex; align-items: flex-end; gap: 4px; height: 120px;">
              <div
                v-for="(count, i) in studentReport.new_admissions_chart"
                :key="i"
                :style="{ height: Math.max(4, (count / Math.max(...studentReport.new_admissions_chart, 1)) * 100) + '%', width: '7%', background: 'var(--primary)', borderRadius: '4px 4px 0 0' }"
                :title="months[i] + ': ' + count"
              ></div>
            </div>
            <div style="display: flex; gap: 4px; margin-top: 4px;">
              <div v-for="(m, i) in months" :key="i" style="width: 7%; text-align: center; font-size: 0.65rem; color: var(--text-muted);">{{ m.slice(0,3) }}</div>
            </div>
          </div>
          <div v-else class="text-center" style="padding: 2rem; color: var(--text-muted);">Click Generate to load report</div>
        </div>
      </div>
    </div>

    <!-- Attendance Report -->
    <div v-if="activeTab === 'attendance'">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Student Attendance Report</h3>
        </div>
        <div class="card-body">
          <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
            <div class="form-group" style="margin: 0;">
              <label class="form-label">From Date</label>
              <input v-model="attFilters.from_date" type="date" class="form-input" style="width: 160px;" />
            </div>
            <div class="form-group" style="margin: 0;">
              <label class="form-label">To Date</label>
              <input v-model="attFilters.to_date" type="date" class="form-input" style="width: 160px;" />
            </div>
            <div class="form-group" style="margin: 0;">
              <label class="form-label">Class</label>
              <select v-model="attFilters.class_id" class="form-input" style="width: 160px;">
                <option value="">All Classes</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div style="align-self: flex-end;">
              <button class="btn btn-primary" @click="loadAttendanceReport">Generate</button>
            </div>
          </div>
          <div v-if="loadingAtt" class="text-center" style="padding: 2rem;">Loading...</div>
          <table class="data-table" v-else-if="attendanceReport?.records?.data?.length">
            <thead>
              <tr>
                <th>Student</th>
                <th>Total Days</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Late</th>
                <th>Attendance %</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="rec in attendanceReport.records.data" :key="rec.student_id">
                <td>{{ rec.student?.user?.name ?? rec.student_id }}</td>
                <td>{{ rec.total_days }}</td>
                <td class="text-success">{{ rec.present_days }}</td>
                <td class="text-danger">{{ rec.absent_days }}</td>
                <td class="text-warning">{{ rec.late_days }}</td>
                <td>
                  <span :class="{ 'text-success': pct(rec) >= 75, 'text-warning': pct(rec) >= 60 && pct(rec) < 75, 'text-danger': pct(rec) < 60 }">
                    {{ pct(rec) }}%
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
          <div v-else class="text-center" style="padding: 2rem; color: var(--text-muted);">Set date range and generate</div>
        </div>
      </div>
    </div>

    <!-- Fee Collection -->
    <div v-if="activeTab === 'fees'">
      <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <h3 class="card-title">Fee Collection Report</h3>
          <div style="display: flex; gap: 0.5rem;">
            <select v-model="feeFilters.year" class="form-input" style="width: 100px;">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
            </select>
            <button class="btn btn-primary" @click="loadFeeReport">Generate</button>
          </div>
        </div>
        <div class="card-body">
          <div v-if="loadingFees" class="text-center" style="padding: 2rem;">Loading...</div>
          <div v-else-if="feeReport">
            <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom: 1.5rem;">
              <div class="stat-card"><div class="stat-value">₹{{ fmtNum(feeReport.total_collected) }}</div><div class="stat-label">Total Collected</div></div>
              <div class="stat-card"><div class="stat-value">₹{{ fmtNum(feeReport.total_outstanding) }}</div><div class="stat-label">Outstanding</div></div>
            </div>
            <h4 style="margin-bottom: 1rem;">Monthly Collection</h4>
            <div style="display: flex; align-items: flex-end; gap: 4px; height: 120px;">
              <div
                v-for="(amt, i) in feeReport.monthly_chart"
                :key="i"
                :style="{ height: Math.max(4, (amt / Math.max(...feeReport.monthly_chart, 1)) * 100) + '%', width: '7%', background: 'var(--success)', borderRadius: '4px 4px 0 0' }"
                :title="months[i] + ': ₹' + fmtNum(amt)"
              ></div>
            </div>
            <div style="display: flex; gap: 4px; margin-top: 4px;">
              <div v-for="(m, i) in months" :key="i" style="width: 7%; text-align: center; font-size: 0.65rem; color: var(--text-muted);">{{ m.slice(0,3) }}</div>
            </div>
          </div>
          <div v-else class="text-center" style="padding: 2rem; color: var(--text-muted);">Click Generate to load</div>
        </div>
      </div>
    </div>

    <!-- Exam Results -->
    <div v-if="activeTab === 'exams'">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Exam Results Report</h3>
        </div>
        <div class="card-body">
          <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; align-items: flex-end;">
            <div class="form-group" style="margin: 0;">
              <label class="form-label">Exam</label>
              <select v-model="examFilters.exam_id" class="form-input" style="width: 200px;">
                <option value="">Select exam</option>
                <option v-for="e in exams" :key="e.id" :value="e.id">{{ e.name }}</option>
              </select>
            </div>
            <button class="btn btn-primary" @click="loadExamReport">Generate</button>
          </div>
          <div v-if="loadingExam" class="text-center" style="padding: 2rem;">Loading...</div>
          <div v-else-if="examReport">
            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 1.5rem;">
              <div class="stat-card"><div class="stat-value">{{ examReport.total_students }}</div><div class="stat-label">Total Students</div></div>
              <div class="stat-card"><div class="stat-value">{{ examReport.passed }}</div><div class="stat-label">Passed</div></div>
              <div class="stat-card"><div class="stat-value">{{ examReport.total_students - examReport.passed }}</div><div class="stat-label">Failed</div></div>
            </div>
            <h4 style="margin-bottom: 1rem;">Grade Distribution</h4>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
              <div v-for="gd in examReport.grade_distribution" :key="gd.grade" class="stat-card" style="min-width: 80px; text-align: center;">
                <div style="font-size: 1.5rem; font-weight: 700;">{{ gd.grade }}</div>
                <div style="font-size: 0.8rem; color: var(--text-muted);">{{ gd.count }} students</div>
              </div>
            </div>
          </div>
          <div v-else class="text-center" style="padding: 2rem; color: var(--text-muted);">Select an exam and generate</div>
        </div>
      </div>
    </div>

    <!-- Teacher Attendance -->
    <div v-if="activeTab === 'teacher_att'">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Teacher Attendance Report</h3>
        </div>
        <div class="card-body">
          <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; align-items: flex-end;">
            <div class="form-group" style="margin: 0;">
              <label class="form-label">From Date</label>
              <input v-model="teacherAttFilters.from_date" type="date" class="form-input" style="width: 160px;" />
            </div>
            <div class="form-group" style="margin: 0;">
              <label class="form-label">To Date</label>
              <input v-model="teacherAttFilters.to_date" type="date" class="form-input" style="width: 160px;" />
            </div>
            <button class="btn btn-primary" @click="loadTeacherAttReport">Generate</button>
          </div>
          <div v-if="loadingTeacherAtt" class="text-center" style="padding: 2rem;">Loading...</div>
          <table class="data-table" v-else-if="teacherAttReport?.length">
            <thead>
              <tr>
                <th>Teacher</th>
                <th>Total Days</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Leave</th>
                <th>Attendance %</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="rec in teacherAttReport" :key="rec.teacher_id">
                <td>{{ rec.teacher?.user?.name ?? rec.teacher_id }}</td>
                <td>{{ rec.total_days }}</td>
                <td class="text-success">{{ rec.present_days }}</td>
                <td class="text-danger">{{ rec.absent_days }}</td>
                <td class="text-warning">{{ rec.leave_days }}</td>
                <td>{{ rec.total_days ? Math.round((rec.present_days / rec.total_days) * 100) : 0 }}%</td>
              </tr>
            </tbody>
          </table>
          <div v-else class="text-center" style="padding: 2rem; color: var(--text-muted);">Set date range and generate</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { reportsService, classService, examinationService } from '@/services/api'

const activeTab = ref('students')
const tabs = [
  { key: 'students', label: 'Students' },
  { key: 'attendance', label: 'Attendance' },
  { key: 'fees', label: 'Fee Collection' },
  { key: 'exams', label: 'Exam Results' },
  { key: 'teacher_att', label: 'Teacher Attendance' },
]

const classes = ref<any[]>([])
const exams = ref<any[]>([])
const months = ['January','February','March','April','May','June','July','August','September','October','November','December']
const yearOptions = [new Date().getFullYear(), new Date().getFullYear() - 1, new Date().getFullYear() - 2]

const studentReport = ref<any>(null)
const attendanceReport = ref<any>(null)
const feeReport = ref<any>(null)
const examReport = ref<any>(null)
const teacherAttReport = ref<any>(null)

const loadingStudents = ref(false)
const loadingAtt = ref(false)
const loadingFees = ref(false)
const loadingExam = ref(false)
const loadingTeacherAtt = ref(false)

const attFilters = reactive({ from_date: '', to_date: '', class_id: '' })
const feeFilters = reactive({ year: new Date().getFullYear() })
const examFilters = reactive({ exam_id: '' })
const teacherAttFilters = reactive({ from_date: '', to_date: '' })

async function loadStudentReport() {
  loadingStudents.value = true
  try {
    const res = await reportsService.getStudents()
    studentReport.value = res.data.data
  } finally {
    loadingStudents.value = false
  }
}

async function loadAttendanceReport() {
  if (!attFilters.from_date || !attFilters.to_date) return
  loadingAtt.value = true
  try {
    const res = await reportsService.getAttendance(attFilters)
    attendanceReport.value = res.data.data
  } finally {
    loadingAtt.value = false
  }
}

async function loadFeeReport() {
  loadingFees.value = true
  try {
    const res = await reportsService.getFeeCollection(feeFilters)
    feeReport.value = res.data.data
  } finally {
    loadingFees.value = false
  }
}

async function loadExamReport() {
  if (!examFilters.exam_id) return
  loadingExam.value = true
  try {
    const res = await reportsService.getExamResults(examFilters)
    examReport.value = res.data.data
  } finally {
    loadingExam.value = false
  }
}

async function loadTeacherAttReport() {
  if (!teacherAttFilters.from_date || !teacherAttFilters.to_date) return
  loadingTeacherAtt.value = true
  try {
    const res = await reportsService.getTeacherAttendance(teacherAttFilters)
    teacherAttReport.value = res.data.data
  } finally {
    loadingTeacherAtt.value = false
  }
}

function pct(rec: any) {
  if (!rec.total_days) return 0
  return Math.round((rec.present_days / rec.total_days) * 100)
}

function fmtNum(n: number) {
  return (n || 0).toLocaleString('en-IN')
}

onMounted(async () => {
  loadStudentReport()
  const [classRes, examRes] = await Promise.all([classService.getAll(), examinationService.getAll()])
  classes.value = classRes.data.data
  exams.value = examRes.data.data
})
</script>
