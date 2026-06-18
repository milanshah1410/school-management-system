<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Transport</h1>
        <p class="page-subtitle">Manage routes, vehicles and drivers</p>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-row" v-if="stats">
      <div class="stat-mini" v-for="s in statCards" :key="s.key">
        <div class="stat-mini-value" :style="{ color: s.color }">{{ stats[s.key] ?? 0 }}</div>
        <div class="stat-mini-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tab-bar">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Routes tab -->
    <div class="card" v-show="activeTab === 'routes'">
      <div class="table-toolbar">
        <span class="font-semibold">Routes</span>
        <button class="btn btn-primary btn-sm" style="margin-left:auto" @click="openAddRoute">
          <PlusIcon width="16" height="16" /> Add Route
        </button>
      </div>
      <div v-if="routesLoading" class="loading-center"><div class="spinner"></div></div>
      <table v-else class="data-table">
        <thead><tr><th>Route Name</th><th>From → To</th><th>Distance</th><th>Monthly Fee</th><th>Vehicles</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-for="route in routes" :key="route.id">
            <td class="font-semibold">{{ route.name }}</td>
            <td>{{ route.start_point }} → {{ route.end_point }}</td>
            <td>{{ route.distance_km ?? '—' }} km</td>
            <td>₹{{ route.monthly_fee ?? '0' }}</td>
            <td>{{ route.vehicles_count ?? 0 }}</td>
            <td><span class="badge" :class="route.status === 'active' ? 'badge-success' : 'badge-gray'">{{ route.status }}</span></td>
            <td>
              <div class="flex gap-1">
                <button class="btn btn-secondary btn-sm" @click="openEditRoute(route)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDeleteRoute(route)">Del</button>
              </div>
            </td>
          </tr>
          <tr v-if="routes.length === 0"><td colspan="7" class="empty-state">No routes found</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Vehicles tab -->
    <div class="card" v-show="activeTab === 'vehicles'">
      <div class="table-toolbar">
        <span class="font-semibold">Vehicles</span>
        <button class="btn btn-primary btn-sm" style="margin-left:auto" @click="openAddVehicle">
          <PlusIcon width="16" height="16" /> Add Vehicle
        </button>
      </div>
      <div v-if="vehiclesLoading" class="loading-center"><div class="spinner"></div></div>
      <table v-else class="data-table">
        <thead><tr><th>Vehicle No.</th><th>Model</th><th>Route</th><th>Capacity</th><th>Reg. Expiry</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-for="v in vehicles" :key="v.id">
            <td class="font-semibold">{{ v.vehicle_number }}</td>
            <td>{{ v.model ?? '—' }}</td>
            <td>{{ v.route?.name ?? '—' }}</td>
            <td>{{ v.capacity }}</td>
            <td :class="isExpired(v.registration_expiry) ? 'text-danger' : ''">{{ formatDate(v.registration_expiry) }}</td>
            <td><span class="badge" :class="v.status === 'active' ? 'badge-success' : 'badge-gray'">{{ v.status }}</span></td>
            <td>
              <div class="flex gap-1">
                <button class="btn btn-secondary btn-sm" @click="openEditVehicle(v)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDeleteVehicle(v)">Del</button>
              </div>
            </td>
          </tr>
          <tr v-if="vehicles.length === 0"><td colspan="7" class="empty-state">No vehicles found</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Drivers tab -->
    <div class="card" v-show="activeTab === 'drivers'">
      <div class="table-toolbar">
        <span class="font-semibold">Drivers</span>
        <button class="btn btn-primary btn-sm" style="margin-left:auto" @click="openAddDriver">
          <PlusIcon width="16" height="16" /> Add Driver
        </button>
      </div>
      <div v-if="driversLoading" class="loading-center"><div class="spinner"></div></div>
      <table v-else class="data-table">
        <thead><tr><th>Name</th><th>License No.</th><th>License Expiry</th><th>Phone</th><th>Vehicle</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <tr v-for="d in drivers" :key="d.id">
            <td class="font-semibold">{{ d.name }}</td>
            <td>{{ d.license_number }}</td>
            <td :class="isExpired(d.license_expiry) ? 'text-danger' : ''">{{ formatDate(d.license_expiry) }}</td>
            <td>{{ d.phone }}</td>
            <td>{{ d.vehicle?.vehicle_number ?? '—' }}</td>
            <td><span class="badge" :class="d.status === 'active' ? 'badge-success' : 'badge-gray'">{{ d.status }}</span></td>
            <td>
              <div class="flex gap-1">
                <button class="btn btn-secondary btn-sm" @click="openEditDriver(d)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDeleteDriver(d)">Del</button>
              </div>
            </td>
          </tr>
          <tr v-if="drivers.length === 0"><td colspan="7" class="empty-state">No drivers found</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Modals -->
    <Teleport to="body">
      <!-- Route modal -->
      <div class="modal-overlay" v-if="showRouteModal" @click.self="showRouteModal = false">
        <div class="modal" style="min-width:480px">
          <div class="modal-header">
            <h3 class="modal-title">{{ editingRoute ? 'Edit Route' : 'Add Route' }}</h3>
            <button class="close-btn" @click="showRouteModal = false">×</button>
          </div>
          <form @submit.prevent="saveRoute">
            <div class="form-group"><label class="form-label">Route Name *</label><input v-model="routeForm.name" class="form-input" required /></div>
            <div class="form-grid">
              <div class="form-group"><label class="form-label">From *</label><input v-model="routeForm.start_point" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">To *</label><input v-model="routeForm.end_point" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">Distance (km)</label><input v-model="routeForm.distance_km" type="number" step="0.1" class="form-input" /></div>
              <div class="form-group"><label class="form-label">Monthly Fee (₹)</label><input v-model="routeForm.monthly_fee" type="number" class="form-input" /></div>
            </div>
            <div v-if="modalError" class="error-alert">{{ modalError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showRouteModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Vehicle modal -->
      <div class="modal-overlay" v-if="showVehicleModal" @click.self="showVehicleModal = false">
        <div class="modal" style="min-width:480px">
          <div class="modal-header">
            <h3 class="modal-title">{{ editingVehicle ? 'Edit Vehicle' : 'Add Vehicle' }}</h3>
            <button class="close-btn" @click="showVehicleModal = false">×</button>
          </div>
          <form @submit.prevent="saveVehicle">
            <div class="form-grid">
              <div class="form-group"><label class="form-label">Vehicle Number *</label><input v-model="vehicleForm.vehicle_number" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">Model</label><input v-model="vehicleForm.model" class="form-input" /></div>
              <div class="form-group"><label class="form-label">Route</label>
                <select v-model="vehicleForm.route_id" class="form-select">
                  <option value="">— None —</option>
                  <option v-for="r in routes" :key="r.id" :value="r.id">{{ r.name }}</option>
                </select>
              </div>
              <div class="form-group"><label class="form-label">Capacity *</label><input v-model="vehicleForm.capacity" type="number" min="1" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">Reg. Expiry</label><input v-model="vehicleForm.registration_expiry" type="date" class="form-input" /></div>
              <div class="form-group"><label class="form-label">Insurance Expiry</label><input v-model="vehicleForm.insurance_expiry" type="date" class="form-input" /></div>
            </div>
            <div v-if="modalError" class="error-alert">{{ modalError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showVehicleModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Driver modal -->
      <div class="modal-overlay" v-if="showDriverModal" @click.self="showDriverModal = false">
        <div class="modal" style="min-width:480px">
          <div class="modal-header">
            <h3 class="modal-title">{{ editingDriver ? 'Edit Driver' : 'Add Driver' }}</h3>
            <button class="close-btn" @click="showDriverModal = false">×</button>
          </div>
          <form @submit.prevent="saveDriver">
            <div class="form-grid">
              <div class="form-group"><label class="form-label">Name *</label><input v-model="driverForm.name" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">Phone *</label><input v-model="driverForm.phone" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">License Number *</label><input v-model="driverForm.license_number" class="form-input" required /></div>
              <div class="form-group"><label class="form-label">License Expiry</label><input v-model="driverForm.license_expiry" type="date" class="form-input" /></div>
              <div class="form-group"><label class="form-label">Vehicle</label>
                <select v-model="driverForm.vehicle_id" class="form-select">
                  <option value="">— None —</option>
                  <option v-for="v in vehicles" :key="v.id" :value="v.id">{{ v.vehicle_number }}</option>
                </select>
              </div>
              <div class="form-group"><label class="form-label">Joining Date</label><input v-model="driverForm.joining_date" type="date" class="form-input" /></div>
            </div>
            <div v-if="modalError" class="error-alert">{{ modalError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showDriverModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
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
import { transportService } from '@/services/api'

const activeTab = ref('routes')
const tabs = [
  { key: 'routes', label: 'Routes' },
  { key: 'vehicles', label: 'Vehicles' },
  { key: 'drivers', label: 'Drivers' },
]
const statCards = [
  { key: 'total_routes', label: 'Active Routes', color: '#7c3aed' },
  { key: 'total_vehicles', label: 'Vehicles', color: '#1d4ed8' },
  { key: 'total_drivers', label: 'Drivers', color: '#15803d' },
  { key: 'students_on_transport', label: 'Students', color: '#d97706' },
]

const stats = ref<any>(null)
const routes = ref<any[]>([])
const vehicles = ref<any[]>([])
const drivers = ref<any[]>([])

const routesLoading = ref(false)
const vehiclesLoading = ref(false)
const driversLoading = ref(false)
const saving = ref(false)
const modalError = ref('')

const showRouteModal = ref(false)
const editingRoute = ref<any>(null)
const routeForm = ref({ name: '', start_point: '', end_point: '', distance_km: '', monthly_fee: '' })

const showVehicleModal = ref(false)
const editingVehicle = ref<any>(null)
const vehicleForm = ref({ vehicle_number: '', model: '', route_id: '', capacity: 40, registration_expiry: '', insurance_expiry: '' })

const showDriverModal = ref(false)
const editingDriver = ref<any>(null)
const driverForm = ref({ name: '', phone: '', license_number: '', license_expiry: '', vehicle_id: '', joining_date: '' })

function formatDate(d: string) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
}

function isExpired(d: string) {
  return d && new Date(d) < new Date()
}

async function loadAll() {
  routesLoading.value = true
  vehiclesLoading.value = true
  driversLoading.value = true
  const [rRes, vRes, dRes, sRes] = await Promise.all([
    transportService.getRoutes(),
    transportService.getVehicles(),
    transportService.getDrivers(),
    transportService.getStats(),
  ])
  routes.value = rRes.data.data ?? []
  vehicles.value = vRes.data.data ?? []
  drivers.value = dRes.data.data ?? []
  stats.value = sRes.data.data
  routesLoading.value = false
  vehiclesLoading.value = false
  driversLoading.value = false
}

// Routes
function openAddRoute() { editingRoute.value = null; routeForm.value = { name: '', start_point: '', end_point: '', distance_km: '', monthly_fee: '' }; modalError.value = ''; showRouteModal.value = true }
function openEditRoute(r: any) { editingRoute.value = r; routeForm.value = { name: r.name, start_point: r.start_point, end_point: r.end_point, distance_km: r.distance_km ?? '', monthly_fee: r.monthly_fee ?? '' }; modalError.value = ''; showRouteModal.value = true }
async function saveRoute() {
  saving.value = true; modalError.value = ''
  try {
    if (editingRoute.value) await transportService.updateRoute(editingRoute.value.id, routeForm.value)
    else await transportService.createRoute(routeForm.value)
    showRouteModal.value = false; await loadAll()
  } catch (e: any) { modalError.value = e?.response?.data?.message ?? 'Failed to save' }
  finally { saving.value = false }
}
async function confirmDeleteRoute(r: any) {
  if (!confirm(`Delete route "${r.name}"?`)) return
  await transportService.deleteRoute(r.id); await loadAll()
}

// Vehicles
function openAddVehicle() { editingVehicle.value = null; vehicleForm.value = { vehicle_number: '', model: '', route_id: '', capacity: 40, registration_expiry: '', insurance_expiry: '' }; modalError.value = ''; showVehicleModal.value = true }
function openEditVehicle(v: any) { editingVehicle.value = v; vehicleForm.value = { vehicle_number: v.vehicle_number, model: v.model ?? '', route_id: v.route_id ?? '', capacity: v.capacity, registration_expiry: v.registration_expiry ?? '', insurance_expiry: v.insurance_expiry ?? '' }; modalError.value = ''; showVehicleModal.value = true }
async function saveVehicle() {
  saving.value = true; modalError.value = ''
  try {
    if (editingVehicle.value) await transportService.updateVehicle(editingVehicle.value.id, vehicleForm.value)
    else await transportService.createVehicle(vehicleForm.value)
    showVehicleModal.value = false; await loadAll()
  } catch (e: any) { modalError.value = e?.response?.data?.message ?? 'Failed to save' }
  finally { saving.value = false }
}
async function confirmDeleteVehicle(v: any) {
  if (!confirm(`Delete vehicle "${v.vehicle_number}"?`)) return
  await transportService.deleteVehicle(v.id); await loadAll()
}

// Drivers
function openAddDriver() { editingDriver.value = null; driverForm.value = { name: '', phone: '', license_number: '', license_expiry: '', vehicle_id: '', joining_date: '' }; modalError.value = ''; showDriverModal.value = true }
function openEditDriver(d: any) { editingDriver.value = d; driverForm.value = { name: d.name, phone: d.phone, license_number: d.license_number, license_expiry: d.license_expiry ?? '', vehicle_id: d.vehicle_id ?? '', joining_date: d.joining_date ?? '' }; modalError.value = ''; showDriverModal.value = true }
async function saveDriver() {
  saving.value = true; modalError.value = ''
  try {
    if (editingDriver.value) await transportService.updateDriver(editingDriver.value.id, driverForm.value)
    else await transportService.createDriver(driverForm.value)
    showDriverModal.value = false; await loadAll()
  } catch (e: any) { modalError.value = e?.response?.data?.message ?? 'Failed to save' }
  finally { saving.value = false }
}
async function confirmDeleteDriver(d: any) {
  if (!confirm(`Delete driver "${d.name}"?`)) return
  await transportService.deleteDriver(d.id); await loadAll()
}

onMounted(loadAll)
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 2rem; color: #94a3b8; }

.stats-row { display: flex; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap; }
.stat-mini { background: white; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.875rem 1.25rem; flex: 1; min-width: 130px; }
.stat-mini-value { font-size: 1.5rem; font-weight: 700; }
.stat-mini-label { font-size: 0.75rem; color: #94a3b8; margin-top: 2px; }

.tab-bar { display: flex; gap: 0.25rem; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; }
.tab-btn { padding: 0.6rem 1.25rem; border: none; background: none; cursor: pointer; font-size: 0.875rem; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab-btn.active { color: #6366f1; border-bottom-color: #6366f1; font-weight: 600; }

.table-toolbar { display: flex; align-items: center; margin-bottom: 1rem; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f8fafc; text-align: left; padding: 0.75rem 1rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; border-bottom: 1px solid #e2e8f0; }
.data-table td { padding: 0.875rem 1rem; border-bottom: 1px solid #f1f5f9; font-size: 0.875rem; vertical-align: middle; }
.font-semibold { font-weight: 600; }
.text-danger { color: #dc2626; }

.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>
