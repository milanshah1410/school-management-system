<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Timetable</h1>
        <p class="page-subtitle">Manage weekly class timetables</p>
      </div>
      <div class="flex gap-2">
        <button class="btn btn-secondary" @click="showPeriodsModal = true">
          <ClockIcon width="18" height="18" /> Manage Periods
        </button>
      </div>
    </div>

    <!-- Class selector -->
    <div class="card mb-4">
      <div class="flex gap-3 items-end">
        <div class="form-group" style="margin:0;flex:1;max-width:220px">
          <label class="form-label">Select Class</label>
          <select v-model="selectedClassId" class="form-select" @change="loadTimetable">
            <option value="">— Choose class —</option>
            <option v-for="cls in classes" :key="cls.id" :value="cls.id">Class {{ cls.numeric_name }}</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;flex:1;max-width:220px">
          <label class="form-label">Section (optional)</label>
          <select v-model="selectedSectionId" class="form-select" @change="loadTimetable">
            <option value="">All sections</option>
            <option v-for="sec in sections" :key="sec.id" :value="sec.id">Section {{ sec.name }}</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Timetable grid -->
    <div class="card" v-if="selectedClassId">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else class="tt-table-wrap">
        <table class="tt-table">
          <thead>
            <tr>
              <th class="tt-period-col">Period</th>
              <th v-for="day in days" :key="day.key" class="tt-day-col">{{ day.label }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="period in periods" :key="period.id">
              <td class="tt-period-cell">
                <div class="period-name">{{ period.name }}</div>
                <div class="period-time">{{ period.start_time }} – {{ period.end_time }}</div>
              </td>
              <td v-for="day in days" :key="day.key" class="tt-cell" :class="{ 'break-cell': period.is_break }"
                @click="!period.is_break && openAssign(period, day.key)">
                <template v-if="period.is_break">
                  <span class="break-label">Break</span>
                </template>
                <template v-else>
                  <div v-if="getEntry(period.id, day.key)" class="tt-entry">
                    <div class="entry-subject">{{ getEntry(period.id, day.key)?.subject?.name }}</div>
                    <div class="entry-teacher">{{ getEntry(period.id, day.key)?.teacher?.name ?? '—' }}</div>
                    <button class="entry-delete" @click.stop="deleteEntry(getEntry(period.id, day.key)?.id)">×</button>
                  </div>
                  <div v-else class="tt-empty">
                    <PlusIcon width="16" height="16" />
                  </div>
                </template>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-else class="card empty-state">Select a class to view and edit the timetable</div>

    <!-- Assign subject modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showAssignModal" @click.self="showAssignModal = false">
        <div class="modal" style="min-width:380px">
          <div class="modal-header">
            <h3 class="modal-title">Assign Subject</h3>
            <button class="close-btn" @click="showAssignModal = false">×</button>
          </div>
          <form @submit.prevent="saveEntry">
            <div class="form-group">
              <label class="form-label">Day</label>
              <input :value="assigningDay" class="form-input" disabled />
            </div>
            <div class="form-group">
              <label class="form-label">Period</label>
              <input :value="assigningPeriod?.name" class="form-input" disabled />
            </div>
            <div class="form-group">
              <label class="form-label">Subject *</label>
              <select v-model="assignForm.subject_id" class="form-select" required>
                <option value="">Select subject</option>
                <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Teacher</label>
              <select v-model="assignForm.teacher_id" class="form-select">
                <option value="">— None —</option>
                <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
              </select>
            </div>
            <div v-if="formError" class="error-alert">{{ formError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showAssignModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Assign' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Periods management modal -->
      <div class="modal-overlay" v-if="showPeriodsModal" @click.self="showPeriodsModal = false">
        <div class="modal" style="min-width:480px">
          <div class="modal-header">
            <h3 class="modal-title">Manage Periods</h3>
            <button class="close-btn" @click="showPeriodsModal = false">×</button>
          </div>
          <div class="periods-list">
            <div v-for="p in periods" :key="p.id" class="period-row">
              <span class="period-row-name">{{ p.name }}</span>
              <span class="period-row-time">{{ p.start_time }} – {{ p.end_time }}</span>
              <span class="badge" :class="p.is_break ? 'badge-gray' : 'badge-info'">{{ p.is_break ? 'Break' : 'Class' }}</span>
              <button class="btn btn-danger btn-sm" @click="deletePeriod(p.id)">Delete</button>
            </div>
            <div v-if="periods.length === 0" class="empty-state" style="padding:1rem">No periods defined</div>
          </div>
          <div style="border-top:1px solid #f1f5f9;padding:1rem">
            <div class="flex gap-2 mb-2">
              <input v-model="newPeriod.name" placeholder="Period name" class="form-input" style="flex:1" />
              <input v-model="newPeriod.start_time" type="time" class="form-input" style="width:110px" />
              <input v-model="newPeriod.end_time" type="time" class="form-input" style="width:110px" />
            </div>
            <div class="flex gap-2 items-center">
              <label class="flex items-center gap-2" style="cursor:pointer">
                <input type="checkbox" v-model="newPeriod.is_break" />
                <span class="form-label" style="margin:0">Is Break</span>
              </label>
              <button class="btn btn-primary" style="margin-left:auto" @click="addPeriod">Add Period</button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { PlusIcon, ClockIcon } from '@heroicons/vue/24/outline'
import { timetableService, classService, subjectService, teacherService } from '@/services/api'

const loading = ref(false)
const saving = ref(false)
const formError = ref('')

const classes = ref<any[]>([])
const sections = ref<any[]>([])
const subjects = ref<any[]>([])
const teachers = ref<any[]>([])
const periods = ref<any[]>([])
const entries = ref<Record<string, any[]>>({})

const selectedClassId = ref('')
const selectedSectionId = ref('')
const showAssignModal = ref(false)
const showPeriodsModal = ref(false)
const assigningPeriod = ref<any>(null)
const assigningDay = ref('')
const assignForm = ref({ subject_id: '', teacher_id: '' })
const newPeriod = ref({ name: '', start_time: '', end_time: '', is_break: false, sort_order: 99 })

const days = [
  { key: 'monday', label: 'Monday' },
  { key: 'tuesday', label: 'Tuesday' },
  { key: 'wednesday', label: 'Wednesday' },
  { key: 'thursday', label: 'Thursday' },
  { key: 'friday', label: 'Friday' },
  { key: 'saturday', label: 'Saturday' },
]

function getEntry(periodId: number | string, day: string) {
  return (entries.value[day] ?? []).find((e: any) => e.period_id === periodId)
}

async function loadTimetable() {
  if (!selectedClassId.value) return
  loading.value = true
  try {
    const res = await timetableService.getByClass(selectedClassId.value, {
      section_id: selectedSectionId.value || undefined,
    })
    entries.value = res.data.data.entries ?? {}
    periods.value = res.data.data.periods ?? []
  } finally {
    loading.value = false
  }
}

function openAssign(period: any, day: string) {
  assigningPeriod.value = period
  assigningDay.value = day
  assignForm.value = { subject_id: '', teacher_id: '' }
  formError.value = ''
  showAssignModal.value = true
}

async function saveEntry() {
  saving.value = true
  formError.value = ''
  try {
    await timetableService.createEntry({
      class_id: selectedClassId.value,
      section_id: selectedSectionId.value || null,
      period_id: assigningPeriod.value.id,
      day_of_week: assigningDay.value,
      subject_id: assignForm.value.subject_id,
      teacher_id: assignForm.value.teacher_id || null,
    })
    showAssignModal.value = false
    await loadTimetable()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    saving.value = false
  }
}

async function deleteEntry(id: number | string | undefined) {
  if (!id || !confirm('Remove this entry?')) return
  await timetableService.deleteEntry(id)
  await loadTimetable()
}

async function addPeriod() {
  if (!newPeriod.value.name || !newPeriod.value.start_time || !newPeriod.value.end_time) return
  await timetableService.createPeriod(newPeriod.value)
  newPeriod.value = { name: '', start_time: '', end_time: '', is_break: false, sort_order: 99 }
  await loadPeriods()
}

async function deletePeriod(id: number | string) {
  if (!confirm('Delete this period?')) return
  await timetableService.deletePeriod(id)
  await loadPeriods()
}

async function loadPeriods() {
  const res = await timetableService.getPeriods()
  periods.value = res.data.data ?? []
}

onMounted(async () => {
  const [classRes, subjRes, teachRes] = await Promise.all([
    classService.getAll(),
    subjectService.getAll(),
    teacherService.getAll(),
  ])
  classes.value = classRes.data.data ?? []
  subjects.value = subjRes.data.data ?? []
  teachers.value = (teachRes.data.data ?? []).map((t: any) => ({ id: t.user_id, name: t.user?.name ?? t.name }))
  await loadPeriods()
})
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.mb-4 { margin-bottom: 1rem; }

.tt-table-wrap { overflow-x: auto; }
.tt-table { width: 100%; border-collapse: collapse; }
.tt-table th, .tt-table td { border: 1px solid #e2e8f0; padding: 0; }
.tt-table th { background: #f8fafc; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; padding: 0.6rem 0.75rem; color: #64748b; }

.tt-period-col { width: 130px; }
.tt-day-col { min-width: 130px; }

.tt-period-cell { padding: 0.5rem 0.75rem; background: #f8fafc; }
.period-name { font-weight: 600; font-size: 0.875rem; }
.period-time { font-size: 0.75rem; color: #94a3b8; }

.tt-cell { padding: 0; cursor: pointer; transition: background 0.1s; position: relative; height: 60px; }
.tt-cell:hover { background: #f0f9ff; }
.break-cell { background: #f8fafc; cursor: default; }
.break-cell:hover { background: #f8fafc; }
.break-label { display: flex; align-items: center; justify-content: center; height: 100%; color: #94a3b8; font-size: 0.75rem; }

.tt-entry { padding: 0.4rem 0.5rem; height: 100%; background: #eff6ff; border-left: 3px solid #3b82f6; position: relative; }
.entry-subject { font-weight: 600; font-size: 0.8rem; color: #1d4ed8; }
.entry-teacher { font-size: 0.75rem; color: #64748b; }
.entry-delete { position: absolute; top: 2px; right: 4px; background: none; border: none; cursor: pointer; color: #ef4444; font-size: 1rem; line-height: 1; padding: 2px; opacity: 0; transition: opacity 0.15s; }
.tt-entry:hover .entry-delete { opacity: 1; }

.tt-empty { display: flex; align-items: center; justify-content: center; height: 100%; color: #cbd5e1; }

.periods-list { max-height: 300px; overflow-y: auto; padding: 0.75rem 1rem; display: flex; flex-direction: column; gap: 0.5rem; }
.period-row { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9; }
.period-row-name { flex: 1; font-weight: 600; font-size: 0.875rem; }
.period-row-time { font-size: 0.8rem; color: #64748b; min-width: 120px; }

.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>
