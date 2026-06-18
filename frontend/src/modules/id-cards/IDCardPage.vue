<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">ID Card Management</h1>
        <p class="page-subtitle">View and print student &amp; teacher ID cards</p>
      </div>
    </div>

    <!-- Tab switch -->
    <div class="tab-bar" style="margin-bottom:1.5rem;">
      <button class="tab-btn" :class="{ active: tab === 'students' }" @click="tab = 'students'; loadList()">Students</button>
      <button class="tab-btn" :class="{ active: tab === 'teachers' }" @click="tab = 'teachers'; loadList()">Teachers</button>
    </div>

    <!-- Search + Filter -->
    <div class="card" style="margin-bottom:1rem;">
      <div class="card-body" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;padding:0.75rem 1rem;">
        <input v-model="search" class="form-input" placeholder="Search name / admission no..." style="max-width:300px;" @input="() => loadList()" />
        <div v-if="tab === 'students'" class="form-group" style="margin:0;">
          <select v-model="classFilter" class="form-input" style="width:160px;" @change="() => loadList()">
            <option value="">All Classes</option>
            <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <button class="btn btn-primary" @click="printSelected" :disabled="!selectedIds.length">
          Print Selected ({{ selectedIds.length }})
        </button>
        <button class="btn btn-ghost" @click="selectedIds = []">Clear</button>
      </div>
    </div>

    <!-- Card Grid -->
    <div v-if="loading" style="text-align:center;padding:3rem;color:var(--text-muted);">Loading...</div>
    <div v-else-if="!items.length" style="text-align:center;padding:3rem;color:var(--text-muted);">No records found</div>

    <div v-else class="id-card-grid">
      <div
        v-for="item in items" :key="item.id"
        class="id-card"
        :class="{ selected: selectedIds.includes(item.id) }"
        @click="toggleSelect(item.id)"
      >
        <div class="id-card-header">
          <div class="id-card-school">School Management System</div>
          <div class="id-card-type">{{ tab === 'students' ? 'STUDENT ID' : 'STAFF ID' }}</div>
        </div>
        <div class="id-card-body">
          <div class="id-card-avatar">{{ initials(item) }}</div>
          <div class="id-card-info">
            <div class="id-card-name">{{ item.user?.name ?? item.name }}</div>
            <div class="id-card-detail">{{ tab === 'students' ? item.admission_number : item.employee_code }}</div>
            <div class="id-card-detail" v-if="tab === 'students'">{{ item.school_class?.name }} {{ item.section?.name }}</div>
            <div class="id-card-detail" v-else>{{ item.designation }}</div>
            <div class="id-card-detail" v-if="item.blood_group">Blood: {{ item.blood_group }}</div>
          </div>
        </div>
        <div class="id-card-footer">
          <div class="id-card-qr">QR</div>
          <div style="font-size:0.65rem;color:#64748b;">{{ item.user?.email ?? item.email }}</div>
        </div>
        <div class="id-card-selected-badge" v-if="selectedIds.includes(item.id)">✓</div>
      </div>
    </div>

    <!-- Pagination -->
    <div class="pagination" v-if="pagination.last_page > 1" style="margin-top:1.5rem;">
      <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadList(pagination.current_page - 1)">Prev</button>
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadList(pagination.current_page + 1)">Next</button>
    </div>

    <!-- Print Area (hidden, shown via print) -->
    <div id="print-area" style="display:none;">
      <div v-for="item in printItems" :key="item.id" class="print-card">
        <div style="font-size:10px;font-weight:bold;text-align:center;color:#4f46e5;">School Management System</div>
        <div style="font-size:8px;text-align:center;color:#64748b;margin-bottom:8px;">{{ tab === 'students' ? 'STUDENT ID CARD' : 'STAFF ID CARD' }}</div>
        <div style="display:flex;gap:8px;align-items:center;">
          <div style="width:40px;height:40px;background:#4f46e5;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:14px;font-weight:bold;flex-shrink:0;">{{ initials(item) }}</div>
          <div>
            <div style="font-size:10px;font-weight:600;">{{ item.user?.name ?? item.name }}</div>
            <div style="font-size:8px;color:#64748b;">{{ tab === 'students' ? item.admission_number : item.employee_code }}</div>
            <div style="font-size:8px;color:#64748b;" v-if="tab === 'students'">{{ item.school_class?.name }}</div>
            <div style="font-size:8px;color:#64748b;" v-else>{{ item.designation }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { idCardService, classService } from '@/services/api'

const tab = ref<'students' | 'teachers'>('students')
const items = ref<any[]>([])
const classes = ref<any[]>([])
const loading = ref(false)
const search = ref('')
const classFilter = ref('')
const selectedIds = ref<number[]>([])
const printItems = ref<any[]>([])
const pagination = reactive({ current_page: 1, last_page: 1 })

async function loadList(page = 1) {
  loading.value = true
  selectedIds.value = []
  try {
    const params: any = { search: search.value, page }
    if (tab.value === 'students' && classFilter.value) params.class_id = classFilter.value
    const res = tab.value === 'students'
      ? await idCardService.getStudents(params)
      : await idCardService.getTeachers(params)
    items.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

function toggleSelect(id: number) {
  const idx = selectedIds.value.indexOf(id)
  if (idx >= 0) selectedIds.value.splice(idx, 1)
  else selectedIds.value.push(id)
}

function initials(item: any) {
  const name = item.user?.name ?? item.name ?? ''
  return name.split(' ').map((n: string) => n[0]).slice(0, 2).join('').toUpperCase()
}

function printSelected() {
  printItems.value = items.value.filter(i => selectedIds.value.includes(i.id))
  const el = document.getElementById('print-area')
  if (!el) return
  el.style.display = 'block'
  window.print()
  el.style.display = 'none'
}

onMounted(async () => {
  const res = await classService.getAll()
  classes.value = res.data.data || res.data
  await loadList()
})
</script>

<style scoped>
.tab-bar { display: flex; gap: 0.5rem; }
.tab-btn { padding: 0.5rem 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; background: white; cursor: pointer; font-size: 0.875rem; }
.tab-btn.active { background: #4f46e5; color: white; border-color: #4f46e5; }

.id-card-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }

.id-card {
  background: white;
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  position: relative;
  transition: border-color 0.15s;
}
.id-card.selected { border-color: #4f46e5; }
.id-card:hover { border-color: #a5b4fc; }

.id-card-header {
  background: linear-gradient(135deg, #4f46e5, #7c3aed);
  padding: 0.5rem 0.75rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.id-card-school { font-size: 0.65rem; color: rgba(255,255,255,0.85); font-weight: 600; }
.id-card-type { font-size: 0.6rem; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 0.05em; }

.id-card-body { padding: 0.75rem; display: flex; gap: 0.625rem; align-items: center; }

.id-card-avatar {
  width: 48px; height: 48px;
  background: #f0f0ff; color: #4f46e5;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 1rem;
  flex-shrink: 0;
}

.id-card-name { font-weight: 600; font-size: 0.8rem; }
.id-card-detail { font-size: 0.7rem; color: #64748b; }

.id-card-footer {
  padding: 0.5rem 0.75rem;
  border-top: 1px solid #f0f4f8;
  display: flex; align-items: center; justify-content: space-between;
}

.id-card-qr {
  width: 28px; height: 28px;
  background: #f1f5f9;
  border-radius: 4px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.6rem; color: #94a3b8;
}

.id-card-selected-badge {
  position: absolute; top: 8px; right: 8px;
  width: 20px; height: 20px;
  background: #4f46e5; color: white;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.65rem; font-weight: 700;
}

.print-card {
  width: 85mm; height: 54mm;
  border: 1px solid #ccc;
  padding: 8px;
  margin: 4mm;
  display: inline-block;
  page-break-inside: avoid;
  font-family: Arial, sans-serif;
}

@media print {
  * { visibility: hidden !important; }
  #print-area, #print-area * { visibility: visible !important; }
  #print-area { position: fixed; top: 0; left: 0; }
}
</style>
