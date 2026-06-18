<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Leave Applications</h1><p class="page-subtitle">Apply and track your leave requests</p></div>
      <button class="btn btn-primary" @click="showModal=true">+ Apply Leave</button>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Leave Type</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>Applied</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!leaves.length"><td colspan="6" style="text-align:center;padding:2rem;color:#94a3b8;">No leave applications</td></tr>
            <tr v-for="l in leaves" :key="l.id">
              <td>{{ l.leave_type_name }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(l.start_date) }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(l.end_date) }}</td>
              <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ l.reason }}</td>
              <td>
                <span class="badge" :class="statusClass(l.status)">{{ l.status }}</span>
              </td>
              <td style="font-size:0.8rem;color:#94a3b8;">{{ fmtDate(l.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="modal-overlay" v-if="showModal" @click.self="showModal=false">
      <div class="modal" style="max-width:440px;">
        <div class="modal-header"><h3>Apply Leave</h3><button class="modal-close" @click="showModal=false">✕</button></div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Leave Type *</label>
            <select v-model="form.leave_type_id" class="form-input">
              <option value="">Select type</option>
              <option v-for="t in leaveTypes" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </div>
          <div class="form-grid-2">
            <div class="form-group"><label class="form-label">From *</label><input v-model="form.start_date" type="date" class="form-input" /></div>
            <div class="form-group"><label class="form-label">To *</label><input v-model="form.end_date" type="date" class="form-input" /></div>
          </div>
          <div class="form-group"><label class="form-label">Reason *</label><textarea v-model="form.reason" class="form-input" rows="3" placeholder="Reason for leave"></textarea></div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal=false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="apply">{{ saving ? 'Submitting…' : 'Submit' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'

const leaves = ref<any[]>([])
const leaveTypes = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const form = reactive({ leave_type_id: '', start_date: '', end_date: '', reason: '' })

async function load() {
  loading.value = true
  try { const res = await api.get('/teacher-portal/my-leaves'); leaves.value = res.data.data } finally { loading.value = false }
}
async function loadTypes() {
  try { const res = await api.get('/leave/types'); leaveTypes.value = res.data.data } catch {}
}

async function apply() {
  saving.value = true
  try {
    await api.post('/teacher-portal/apply-leave', form)
    showModal.value = false
    await load()
  } catch (e: any) { alert(e.response?.data?.message || 'Error') } finally { saving.value = false }
}

function fmtDate(d: string) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }
function statusClass(s: string) { return s === 'approved' ? 'badge-success' : s === 'rejected' ? 'badge-danger' : 'badge-warning' }

onMounted(() => Promise.all([load(), loadTypes()]))
</script>
