<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Mark Attendance</h1>
      <p class="page-subtitle">Record daily student attendance for your classes</p>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom:1rem;">
      <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;padding:0.25rem 0;">
        <div class="form-group" style="margin:0;min-width:160px;">
          <label class="form-label">Class</label>
          <select v-model="selectedClass" class="form-input" @change="onClassChange">
            <option value="">Select class</option>
            <option v-for="c in classes" :key="c.class_id + '-' + c.section_id" :value="c">
              {{ c.label }}
            </option>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Date</label>
          <input v-model="date" type="date" class="form-input" style="width:160px;" @change="loadAttendance" />
        </div>
        <button class="btn btn-primary" @click="saveAttendance" :disabled="!students.length || saving">
          {{ saving ? 'Saving…' : 'Save Attendance' }}
        </button>
      </div>
    </div>

    <div v-if="loadingStudents" class="card" style="text-align:center;padding:2rem;">Loading students…</div>
    <div v-else-if="!selectedClass" class="card" style="text-align:center;padding:2rem;color:#94a3b8;">Select a class to mark attendance</div>
    <div v-else-if="!students.length" class="card" style="text-align:center;padding:2rem;color:#94a3b8;">No students found</div>
    <div v-else class="card" style="padding:0;">
      <!-- Quick set all -->
      <div style="display:flex;gap:0.5rem;padding:1rem 1.5rem;border-bottom:1px solid #f1f5f9;">
        <span style="font-size:0.875rem;font-weight:500;align-self:center;">Mark all:</span>
        <button class="btn btn-sm" style="background:#dcfce7;color:#15803d;" @click="setAll('present')">Present</button>
        <button class="btn btn-sm" style="background:#fee2e2;color:#dc2626;" @click="setAll('absent')">Absent</button>
        <button class="btn btn-sm" style="background:#fef3c7;color:#d97706;" @click="setAll('leave')">Leave</button>
      </div>

      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Student Name</th>
              <th>Roll No</th>
              <th>Present</th>
              <th>Absent</th>
              <th>Leave</th>
              <th>Half Day</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(s, i) in students" :key="s.student_id">
              <td>{{ i + 1 }}</td>
              <td style="font-weight:500;">{{ s.name }}</td>
              <td style="color:#64748b;">{{ s.roll_number }}</td>
              <td><input type="radio" :name="'att_' + s.student_id" value="present" v-model="s.status" /></td>
              <td><input type="radio" :name="'att_' + s.student_id" value="absent" v-model="s.status" /></td>
              <td><input type="radio" :name="'att_' + s.student_id" value="leave" v-model="s.status" /></td>
              <td><input type="radio" :name="'att_' + s.student_id" value="half_day" v-model="s.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div style="padding:0.75rem 1.5rem;background:#f8fafc;border-top:1px solid #f1f5f9;font-size:0.8rem;color:#64748b;">
        Present: {{ counts.present }} · Absent: {{ counts.absent }} · Leave: {{ counts.leave }} · Half Day: {{ counts.half_day }}
      </div>
    </div>

    <div v-if="saved" style="margin-top:1rem;" class="success-alert">Attendance saved successfully!</div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'

const classes = ref<any[]>([])
const selectedClass = ref<any>(null)
const date = ref(new Date().toISOString().slice(0, 10))
const students = ref<any[]>([])
const loadingStudents = ref(false)
const saving = ref(false)
const saved = ref(false)

const counts = computed(() => ({
  present: students.value.filter(s => s.status === 'present').length,
  absent: students.value.filter(s => s.status === 'absent').length,
  leave: students.value.filter(s => s.status === 'leave').length,
  half_day: students.value.filter(s => s.status === 'half_day').length,
}))

async function loadClasses() {
  try {
    const res = await api.get('/teacher-portal/my-classes')
    classes.value = res.data.data
  } catch {}
}

function onClassChange() {
  if (selectedClass.value) loadAttendance()
  else students.value = []
}

async function loadAttendance() {
  if (!selectedClass.value) return
  loadingStudents.value = true
  try {
    const res = await api.get('/teacher-portal/today-attendance', {
      params: {
        class_id: selectedClass.value.class_id,
        section_id: selectedClass.value.section_id,
        date: date.value,
      },
    })
    students.value = res.data.data
  } finally {
    loadingStudents.value = false
  }
}

function setAll(status: string) {
  students.value.forEach(s => s.status = status)
}

async function saveAttendance() {
  saving.value = true
  saved.value = false
  try {
    await api.post('/teacher-portal/mark-attendance', {
      class_id: selectedClass.value.class_id,
      section_id: selectedClass.value.section_id,
      date: date.value,
      records: students.value.map(s => ({ student_id: s.student_id, status: s.status })),
    })
    saved.value = true
    setTimeout(() => saved.value = false, 3000)
  } finally {
    saving.value = false
  }
}

onMounted(loadClasses)
</script>

<style scoped>
.success-alert { background:#dcfce7;border:1px solid #bbf7d0;color:#15803d;border-radius:8px;padding:0.75rem 1rem;font-size:0.875rem; }
</style>
