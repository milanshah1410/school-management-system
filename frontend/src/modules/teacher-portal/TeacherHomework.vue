<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Homework</h1><p class="page-subtitle">Homework you've created</p></div>
      <button class="btn btn-primary" @click="openAdd">+ New Homework</button>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Due Date</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="5" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!homework.length"><td colspan="5" style="text-align:center;padding:2rem;color:#94a3b8;">No homework yet</td></tr>
            <tr v-for="h in homework" :key="h.id">
              <td style="font-weight:500;">{{ h.title }}</td>
              <td>{{ h.class?.name }} {{ h.section?.name }}</td>
              <td>{{ h.subject?.name }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(h.due_date) }}</td>
              <td>
                <span class="badge" :class="isOverdue(h.due_date) ? 'badge-danger' : 'badge-success'">
                  {{ isOverdue(h.due_date) ? 'Overdue' : 'Active' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" v-if="pagination.last_page > 1" style="padding:1rem 1.5rem;">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page===1" @click="load(pagination.current_page-1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page===pagination.last_page" @click="load(pagination.current_page+1)">Next</button>
      </div>
    </div>

    <div class="modal-overlay" v-if="showModal" @click.self="showModal=false">
      <div class="modal" style="max-width:480px;">
        <div class="modal-header"><h3>New Homework</h3><button class="modal-close" @click="showModal=false">✕</button></div>
        <div class="modal-body">
          <div class="form-group"><label class="form-label">Title *</label><input v-model="form.title" class="form-input" /></div>
          <div class="form-group"><label class="form-label">Description</label><textarea v-model="form.description" class="form-input" rows="3"></textarea></div>
          <div class="form-grid-2">
            <div class="form-group"><label class="form-label">Class *</label>
              <select v-model="form.class_id" class="form-input">
                <option value="">Select</option>
                <option v-for="c in classes" :key="c.class_id" :value="c.class_id">{{ c.label }}</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Due Date *</label><input v-model="form.due_date" type="date" class="form-input" /></div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal=false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="save">{{ saving ? 'Saving…' : 'Create' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'
import { homeworkService } from '@/services/api'

const homework = ref<any[]>([])
const classes = ref<any[]>([])
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })
const form = reactive({ title: '', description: '', class_id: '', section_id: '', subject_id: '', due_date: '' })

async function load(page = 1) {
  loading.value = true
  try {
    const res = await api.get('/teacher-portal/my-homework', { params: { page } })
    homework.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally { loading.value = false }
}

async function loadClasses() {
  try { const res = await api.get('/teacher-portal/my-classes'); classes.value = res.data.data } catch {}
}

function openAdd() {
  Object.assign(form, { title: '', description: '', class_id: '', section_id: '', subject_id: '', due_date: '' })
  showModal.value = true
}

async function save() {
  saving.value = true
  try {
    await homeworkService.create(form)
    showModal.value = false
    await load()
  } catch (e: any) { alert(e.response?.data?.message || 'Error') } finally { saving.value = false }
}

function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }
function isOverdue(d: string) { return new Date(d) < new Date() }

onMounted(() => Promise.all([load(), loadClasses()]))
</script>
