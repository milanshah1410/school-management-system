<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Hostel</h1>
        <p class="page-subtitle">Manage hostels, rooms, and student allocations</p>
      </div>
      <button class="btn btn-primary" @click="openHostelModal()">
        <PlusIcon class="btn-icon" /> Add Hostel
      </button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(5, 1fr); margin-bottom: 1.5rem;">
      <div class="stat-card" v-for="s in statCards" :key="s.label">
        <div class="stat-value">{{ stats[s.key] ?? 0 }}</div>
        <div class="stat-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs-nav" style="margin-bottom: 1.5rem;">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Hostels Tab -->
    <div v-if="activeTab === 'hostels'">
      <div class="card">
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Hostel</th>
                <th>Type</th>
                <th>Warden</th>
                <th>Rooms</th>
                <th>Residents</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading"><td colspan="7" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!hostels.length"><td colspan="7" class="text-center" style="padding: 2rem; color: var(--text-muted);">No hostels added</td></tr>
              <tr v-for="h in hostels" :key="h.id">
                <td>
                  <div style="font-weight: 500;">{{ h.name }}</div>
                  <div style="font-size: 0.75rem; color: var(--text-muted);">{{ h.address }}</div>
                </td>
                <td><span class="badge badge-secondary">{{ h.type }}</span></td>
                <td>
                  <div>{{ h.warden_name || '—' }}</div>
                  <div style="font-size: 0.75rem; color: var(--text-muted);">{{ h.warden_phone || '' }}</div>
                </td>
                <td>{{ h.rooms_count ?? 0 }}</td>
                <td>{{ h.allocations_count ?? 0 }}</td>
                <td><span class="badge" :class="h.status === 'active' ? 'badge-success' : 'badge-secondary'">{{ h.status }}</span></td>
                <td>
                  <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-sm btn-ghost" @click="openRoomsFor(h)">Rooms</button>
                    <button class="btn btn-sm btn-ghost" @click="openHostelModal(h)">Edit</button>
                    <button class="btn btn-sm btn-danger-ghost" @click="deleteHostel(h.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Allocations Tab -->
    <div v-if="activeTab === 'allocations'">
      <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <h3 class="card-title">Allocations</h3>
          <button class="btn btn-primary" @click="showAllocModal = true">Allocate Student</button>
        </div>
        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; gap: 1rem;">
          <select v-model="allocFilters.hostel_id" class="form-input" style="width: 160px;" @change="() => loadAllocations()">
            <option value="">All Hostels</option>
            <option v-for="h in hostels" :key="h.id" :value="h.id">{{ h.name }}</option>
          </select>
          <select v-model="allocFilters.status" class="form-input" style="width: 140px;" @change="() => loadAllocations()">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="">All</option>
          </select>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Hostel</th>
                <th>Room</th>
                <th>Allotment Date</th>
                <th>Vacating Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loadingAlloc"><td colspan="7" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!allocations.length"><td colspan="7" class="text-center" style="padding: 2rem; color: var(--text-muted);">No allocations</td></tr>
              <tr v-for="a in allocations" :key="a.id">
                <td>{{ a.student?.user?.name ?? a.student_id }}</td>
                <td>{{ a.hostel?.name }}</td>
                <td>{{ a.room?.room_number }}</td>
                <td>{{ a.allotment_date }}</td>
                <td>{{ a.vacating_date || '—' }}</td>
                <td><span class="badge" :class="a.status === 'active' ? 'badge-success' : 'badge-secondary'">{{ a.status }}</span></td>
                <td>
                  <button v-if="a.status === 'active'" class="btn btn-sm btn-danger-ghost" @click="deallocate(a.id)">Deallocate</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="allocPagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="allocPagination.current_page === 1" @click="loadAllocations(allocPagination.current_page - 1)">Prev</button>
          <span>Page {{ allocPagination.current_page }} of {{ allocPagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="allocPagination.current_page === allocPagination.last_page" @click="loadAllocations(allocPagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Add/Edit Hostel Modal -->
    <div class="modal-overlay" v-if="showHostelModal" @click.self="showHostelModal = false">
      <div class="modal" style="max-width: 560px;">
        <div class="modal-header">
          <h3>{{ editHostel ? 'Edit Hostel' : 'Add Hostel' }}</h3>
          <button class="modal-close" @click="showHostelModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Name *</label>
              <input v-model="hostelForm.name" class="form-input" placeholder="Hostel name" />
            </div>
            <div class="form-group">
              <label class="form-label">Type *</label>
              <select v-model="hostelForm.type" class="form-input">
                <option value="">Select type</option>
                <option value="boys">Boys</option>
                <option value="girls">Girls</option>
                <option value="co-ed">Co-Ed</option>
                <option value="staff">Staff</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Total Capacity</label>
              <input v-model="hostelForm.total_capacity" type="number" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Warden Name</label>
              <input v-model="hostelForm.warden_name" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Warden Phone</label>
              <input v-model="hostelForm.warden_phone" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Monthly Fee</label>
              <input v-model="hostelForm.monthly_fee" type="number" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Status</label>
              <select v-model="hostelForm.status" class="form-input">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Address</label>
              <textarea v-model="hostelForm.address" class="form-input" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showHostelModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveHostel" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
        </div>
      </div>
    </div>

    <!-- Rooms Modal -->
    <div class="modal-overlay" v-if="showRoomsModal" @click.self="showRoomsModal = false">
      <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
          <h3>Rooms — {{ activeHostel?.name }}</h3>
          <button class="modal-close" @click="showRoomsModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div style="display: flex; gap: 0.75rem; margin-bottom: 1rem;">
            <input v-model="roomForm.room_number" class="form-input" placeholder="Room No." style="width: 100px;" />
            <select v-model="roomForm.type" class="form-input" style="width: 120px;">
              <option value="single">Single</option>
              <option value="double">Double</option>
              <option value="dormitory">Dormitory</option>
            </select>
            <input v-model="roomForm.capacity" type="number" class="form-input" placeholder="Capacity" style="width: 100px;" />
            <input v-model="roomForm.fee_per_month" type="number" class="form-input" placeholder="Fee/month" style="width: 110px;" />
            <button class="btn btn-primary" @click="addRoom">Add</button>
          </div>
          <table class="data-table">
            <thead>
              <tr><th>Room No.</th><th>Type</th><th>Capacity</th><th>Fee/month</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
              <tr v-if="!rooms.length"><td colspan="6" class="text-center" style="padding: 1rem; color: var(--text-muted);">No rooms</td></tr>
              <tr v-for="r in rooms" :key="r.id">
                <td>{{ r.room_number }}</td>
                <td>{{ r.type }}</td>
                <td>{{ r.capacity }}</td>
                <td>{{ r.fee_per_month || '—' }}</td>
                <td><span class="badge" :class="r.status === 'available' ? 'badge-success' : r.status === 'occupied' ? 'badge-danger' : 'badge-secondary'">{{ r.status }}</span></td>
                <td><button class="btn btn-sm btn-danger-ghost" @click="deleteRoom(r.id)">Delete</button></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Allocate Modal -->
    <div class="modal-overlay" v-if="showAllocModal" @click.self="showAllocModal = false">
      <div class="modal" style="max-width: 480px;">
        <div class="modal-header">
          <h3>Allocate Student</h3>
          <button class="modal-close" @click="showAllocModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Hostel *</label>
            <select v-model="allocForm.hostel_id" class="form-input" @change="loadRoomsForSelect">
              <option value="">Select hostel</option>
              <option v-for="h in hostels" :key="h.id" :value="h.id">{{ h.name }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Room *</label>
            <select v-model="allocForm.room_id" class="form-input">
              <option value="">Select room</option>
              <option v-for="r in availableRooms" :key="r.id" :value="r.id">{{ r.room_number }} ({{ r.type }}, {{ r.capacity }} cap)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Student ID *</label>
            <input v-model="allocForm.student_id" type="number" class="form-input" placeholder="Student ID" />
          </div>
          <div class="form-group">
            <label class="form-label">Allotment Date *</label>
            <input v-model="allocForm.allotment_date" type="date" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Vacating Date</label>
            <input v-model="allocForm.vacating_date" type="date" class="form-input" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showAllocModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveAllocation" :disabled="saving">{{ saving ? 'Saving...' : 'Allocate' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { hostelService } from '@/services/api'

const activeTab = ref('hostels')
const tabs = [
  { key: 'hostels', label: 'Hostels' },
  { key: 'allocations', label: 'Allocations' },
]

const hostels = ref<any[]>([])
const rooms = ref<any[]>([])
const availableRooms = ref<any[]>([])
const allocations = ref<any[]>([])
const stats = ref<any>({})
const loading = ref(false)
const loadingAlloc = ref(false)
const saving = ref(false)
const showHostelModal = ref(false)
const showRoomsModal = ref(false)
const showAllocModal = ref(false)
const editHostel = ref<any>(null)
const activeHostel = ref<any>(null)
const allocPagination = reactive({ current_page: 1, last_page: 1 })
const allocFilters = reactive({ hostel_id: '', status: 'active' })

const statCards = [
  { key: 'total_hostels', label: 'Hostels' },
  { key: 'total_rooms', label: 'Total Rooms' },
  { key: 'occupied_rooms', label: 'Occupied' },
  { key: 'available_rooms', label: 'Available' },
  { key: 'total_residents', label: 'Residents' },
]

const hostelForm = reactive({ name: '', type: '', warden_name: '', warden_phone: '', address: '', total_capacity: '', monthly_fee: '', status: 'active' })
const roomForm = reactive({ room_number: '', type: 'single', capacity: '', fee_per_month: '' })
const allocForm = reactive({ hostel_id: '', room_id: '', student_id: '', allotment_date: '', vacating_date: '' })

async function loadHostels() {
  loading.value = true
  try {
    const res = await hostelService.getAll()
    hostels.value = res.data.data
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await hostelService.getStats()
    stats.value = res.data.data
  } catch {}
}

async function loadAllocations(page = 1) {
  loadingAlloc.value = true
  try {
    const res = await hostelService.getAllocations({ ...allocFilters, page })
    allocations.value = res.data.data
    Object.assign(allocPagination, res.data.pagination)
  } finally {
    loadingAlloc.value = false
  }
}

function openHostelModal(item?: any) {
  editHostel.value = item || null
  if (item) {
    Object.assign(hostelForm, { name: item.name, type: item.type, warden_name: item.warden_name || '', warden_phone: item.warden_phone || '', address: item.address || '', total_capacity: item.total_capacity || '', monthly_fee: item.monthly_fee || '', status: item.status })
  } else {
    Object.assign(hostelForm, { name: '', type: '', warden_name: '', warden_phone: '', address: '', total_capacity: '', monthly_fee: '', status: 'active' })
  }
  showHostelModal.value = true
}

async function saveHostel() {
  if (!hostelForm.name || !hostelForm.type) return
  saving.value = true
  try {
    if (editHostel.value) {
      await hostelService.update(editHostel.value.id, hostelForm)
    } else {
      await hostelService.create(hostelForm)
    }
    showHostelModal.value = false
    await Promise.all([loadHostels(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving hostel')
  } finally {
    saving.value = false
  }
}

async function deleteHostel(id: number) {
  if (!confirm('Delete this hostel?')) return
  await hostelService.delete(id)
  await Promise.all([loadHostels(), loadStats()])
}

async function openRoomsFor(hostel: any) {
  activeHostel.value = hostel
  showRoomsModal.value = true
  const res = await hostelService.getRooms({ hostel_id: hostel.id })
  rooms.value = res.data.data
}

async function addRoom() {
  if (!roomForm.room_number || !roomForm.capacity) return
  await hostelService.createRoom({ ...roomForm, hostel_id: activeHostel.value.id })
  const res = await hostelService.getRooms({ hostel_id: activeHostel.value.id })
  rooms.value = res.data.data
  Object.assign(roomForm, { room_number: '', type: 'single', capacity: '', fee_per_month: '' })
}

async function deleteRoom(id: number) {
  if (!confirm('Delete room?')) return
  await hostelService.deleteRoom(id)
  const res = await hostelService.getRooms({ hostel_id: activeHostel.value.id })
  rooms.value = res.data.data
}

async function loadRoomsForSelect() {
  if (!allocForm.hostel_id) return
  const res = await hostelService.getRooms({ hostel_id: allocForm.hostel_id, status: 'available' })
  availableRooms.value = res.data.data
}

async function saveAllocation() {
  if (!allocForm.hostel_id || !allocForm.room_id || !allocForm.student_id || !allocForm.allotment_date) return
  saving.value = true
  try {
    await hostelService.allocate(allocForm)
    showAllocModal.value = false
    await Promise.all([loadAllocations(), loadStats()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error allocating')
  } finally {
    saving.value = false
  }
}

async function deallocate(id: number) {
  if (!confirm('Deallocate student from hostel?')) return
  await hostelService.deallocate(id)
  await Promise.all([loadAllocations(), loadStats()])
}

onMounted(() => Promise.all([loadHostels(), loadStats(), loadAllocations()]))
</script>
