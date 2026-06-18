<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Events &amp; Calendar</h1>
        <p class="page-subtitle">Manage school events and holidays</p>
      </div>
      <button class="btn btn-primary" @click="openAddEvent">
        <PlusIcon width="18" height="18" /> Add Event
      </button>
    </div>

    <!-- Tabs -->
    <div class="tab-bar">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Events tab -->
    <div v-show="activeTab === 'events'">
      <div v-if="eventsLoading" class="card loading-center"><div class="spinner"></div></div>
      <div v-else class="events-grid">
        <div v-for="event in events" :key="event.id" class="event-card" :style="{ borderLeftColor: event.color }">
          <div class="event-card-header">
            <span class="event-type-badge">{{ event.type?.replace('_', ' ') }}</span>
            <span class="badge" :class="event.status === 'upcoming' ? 'badge-info' : event.status === 'ongoing' ? 'badge-success' : 'badge-gray'">
              {{ event.status }}
            </span>
            <div class="event-actions">
              <button class="btn btn-secondary btn-sm" @click="openEditEvent(event)">Edit</button>
              <button class="btn btn-danger btn-sm" @click="confirmDeleteEvent(event)">Del</button>
            </div>
          </div>
          <h3 class="event-title">{{ event.title }}</h3>
          <div class="event-meta">
            <span>{{ formatDateTime(event.start_datetime) }}</span>
            <span v-if="event.venue">• {{ event.venue }}</span>
          </div>
          <p class="event-desc" v-if="event.description">{{ truncate(event.description, 100) }}</p>
        </div>
        <div v-if="events.length === 0" class="card empty-state">No events found</div>
      </div>
    </div>

    <!-- Holidays tab -->
    <div class="card" v-show="activeTab === 'holidays'">
      <div class="table-toolbar">
        <span class="font-semibold">Holidays {{ selectedYear }}</span>
        <div class="flex gap-2" style="margin-left:auto">
          <select v-model="selectedYear" class="form-select" style="width:120px" @change="loadHolidays">
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
          </select>
          <button class="btn btn-primary btn-sm" @click="showHolidayModal = true">
            <PlusIcon width="16" height="16" /> Add Holiday
          </button>
        </div>
      </div>
      <table class="data-table">
        <thead><tr><th>Holiday</th><th>Date</th><th>End Date</th><th>Type</th><th>Description</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-for="h in holidays" :key="h.id">
            <td class="font-semibold">{{ h.name }}</td>
            <td>{{ formatDate(h.date) }}</td>
            <td>{{ h.end_date ? formatDate(h.end_date) : '—' }}</td>
            <td><span class="badge" :class="h.type === 'national' ? 'badge-danger' : 'badge-info'">{{ h.type }}</span></td>
            <td>{{ h.description ?? '—' }}</td>
            <td><button class="btn btn-danger btn-sm" @click="confirmDeleteHoliday(h)">Delete</button></td>
          </tr>
          <tr v-if="holidays.length === 0"><td colspan="6" class="empty-state">No holidays found for {{ selectedYear }}</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Modals -->
    <Teleport to="body">
      <!-- Event modal -->
      <div class="modal-overlay" v-if="showEventModal" @click.self="showEventModal = false">
        <div class="modal" style="min-width:540px">
          <div class="modal-header">
            <h3 class="modal-title">{{ editingEvent ? 'Edit Event' : 'Add Event' }}</h3>
            <button class="close-btn" @click="showEventModal = false">×</button>
          </div>
          <form @submit.prevent="saveEvent">
            <div class="form-group"><label class="form-label">Title *</label><input v-model="eventForm.title" class="form-input" required /></div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Start Date & Time *</label>
                <input v-model="eventForm.start_datetime" type="datetime-local" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">End Date & Time *</label>
                <input v-model="eventForm.end_datetime" type="datetime-local" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Type</label>
                <select v-model="eventForm.type" class="form-select">
                  <option value="school_event">School Event</option>
                  <option value="sports">Sports</option>
                  <option value="cultural">Cultural</option>
                  <option value="academic">Academic</option>
                  <option value="holiday">Holiday</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Status</label>
                <select v-model="eventForm.status" class="form-select">
                  <option value="upcoming">Upcoming</option>
                  <option value="ongoing">Ongoing</option>
                  <option value="completed">Completed</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Venue</label>
                <input v-model="eventForm.venue" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Color</label>
                <input v-model="eventForm.color" type="color" class="form-input" style="height:40px;padding:2px" />
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Description</label>
              <textarea v-model="eventForm.description" class="form-input" rows="3" style="resize:vertical"></textarea>
            </div>
            <div v-if="eventFormError" class="error-alert">{{ eventFormError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showEventModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="eventSaving">{{ eventSaving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Holiday modal -->
      <div class="modal-overlay" v-if="showHolidayModal" @click.self="showHolidayModal = false">
        <div class="modal" style="min-width:420px">
          <div class="modal-header">
            <h3 class="modal-title">Add Holiday</h3>
            <button class="close-btn" @click="showHolidayModal = false">×</button>
          </div>
          <form @submit.prevent="saveHoliday">
            <div class="form-group"><label class="form-label">Holiday Name *</label><input v-model="holidayForm.name" class="form-input" required /></div>
            <div class="form-grid">
              <div class="form-group"><label class="form-label">Date *</label><input v-model="holidayForm.date" type="date" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">End Date</label><input v-model="holidayForm.end_date" type="date" class="form-input" /></div>
              <div class="form-group">
                <label class="form-label">Type *</label>
                <select v-model="holidayForm.type" class="form-select">
                  <option value="national">National</option>
                  <option value="school">School</option>
                  <option value="optional">Optional</option>
                </select>
              </div>
            </div>
            <div class="form-group"><label class="form-label">Description</label><input v-model="holidayForm.description" class="form-input" /></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showHolidayModal = false">Cancel</button>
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
import { eventService } from '@/services/api'

const activeTab = ref('events')
const tabs = [
  { key: 'events', label: 'Events' },
  { key: 'holidays', label: 'Holidays' },
]

const events = ref<any[]>([])
const holidays = ref<any[]>([])
const eventsLoading = ref(false)

const currentYear = new Date().getFullYear()
const selectedYear = ref(currentYear)
const years = Array.from({ length: 5 }, (_, i) => currentYear - 1 + i)

const showEventModal = ref(false)
const editingEvent = ref<any>(null)
const eventSaving = ref(false)
const eventFormError = ref('')
const defaultEventForm = () => ({
  title: '', start_datetime: '', end_datetime: '', venue: '', color: '#3b82f6',
  type: 'school_event', status: 'upcoming', description: '', is_public: true,
})
const eventForm = ref(defaultEventForm())

const showHolidayModal = ref(false)
const holidayForm = ref({ name: '', date: '', end_date: '', type: 'national', description: '' })

function formatDate(d: string) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
}

function formatDateTime(d: string) {
  if (!d) return '—'
  return new Date(d).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

function truncate(text: string, len: number) {
  return text.length > len ? text.substring(0, len) + '...' : text
}

async function loadEvents() {
  eventsLoading.value = true
  try {
    const res = await eventService.getAll()
    events.value = res.data.data ?? []
  } finally {
    eventsLoading.value = false
  }
}

async function loadHolidays() {
  const res = await eventService.getHolidays({ year: selectedYear.value })
  holidays.value = res.data.data ?? []
}

function openAddEvent() {
  editingEvent.value = null
  eventForm.value = defaultEventForm()
  eventFormError.value = ''
  showEventModal.value = true
}

function openEditEvent(event: any) {
  editingEvent.value = event
  const toLocal = (d: string) => d ? new Date(d).toISOString().slice(0, 16) : ''
  eventForm.value = {
    title: event.title,
    start_datetime: toLocal(event.start_datetime),
    end_datetime: toLocal(event.end_datetime),
    venue: event.venue ?? '',
    color: event.color ?? '#3b82f6',
    type: event.type ?? 'school_event',
    status: event.status ?? 'upcoming',
    description: event.description ?? '',
    is_public: event.is_public ?? true,
  }
  eventFormError.value = ''
  showEventModal.value = true
}

async function saveEvent() {
  eventSaving.value = true
  eventFormError.value = ''
  try {
    if (editingEvent.value) {
      await eventService.update(editingEvent.value.id, eventForm.value)
    } else {
      await eventService.create(eventForm.value)
    }
    showEventModal.value = false
    await loadEvents()
  } catch (e: any) {
    eventFormError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    eventSaving.value = false
  }
}

async function confirmDeleteEvent(event: any) {
  if (!confirm(`Delete event "${event.title}"?`)) return
  await eventService.delete(event.id)
  await loadEvents()
}

async function saveHoliday() {
  await eventService.createHoliday({ ...holidayForm.value, end_date: holidayForm.value.end_date || null })
  showHolidayModal.value = false
  holidayForm.value = { name: '', date: '', end_date: '', type: 'national', description: '' }
  await loadHolidays()
}

async function confirmDeleteHoliday(h: any) {
  if (!confirm(`Delete holiday "${h.name}"?`)) return
  await eventService.deleteHoliday(h.id)
  await loadHolidays()
}

onMounted(() => Promise.all([loadEvents(), loadHolidays()]))
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }

.tab-bar { display: flex; gap: 0.25rem; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; }
.tab-btn { padding: 0.6rem 1.25rem; border: none; background: none; cursor: pointer; font-size: 0.875rem; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab-btn.active { color: #6366f1; border-bottom-color: #6366f1; font-weight: 600; }

.events-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1rem; }
.event-card { background: white; border: 1px solid #e2e8f0; border-left: 4px solid #3b82f6; border-radius: 10px; padding: 1.25rem; }
.event-card-header { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem; }
.event-type-badge { font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 4px; }
.event-actions { margin-left: auto; display: flex; gap: 0.4rem; }
.event-title { font-size: 1rem; font-weight: 600; margin-bottom: 0.4rem; }
.event-meta { font-size: 0.8rem; color: #94a3b8; margin-bottom: 0.5rem; }
.event-desc { font-size: 0.875rem; color: #64748b; line-height: 1.5; }

.table-toolbar { display: flex; align-items: center; margin-bottom: 1rem; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f8fafc; text-align: left; padding: 0.75rem 1rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; border-bottom: 1px solid #e2e8f0; }
.data-table td { padding: 0.875rem 1rem; border-bottom: 1px solid #f1f5f9; font-size: 0.875rem; vertical-align: middle; }
.font-semibold { font-weight: 600; }

.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>
