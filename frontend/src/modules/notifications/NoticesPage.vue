<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Notices</h1>
        <p class="page-subtitle">Manage school notices and announcements</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon width="18" height="18" /> Add Notice
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="notices.length === 0" class="empty-state">No notices found</div>
      <div v-else class="notices-list">
        <div v-for="notice in notices" :key="notice.id" class="notice-card" :class="{ pinned: notice.is_pinned }">
          <div class="notice-card-header">
            <div class="notice-meta">
              <span v-if="notice.is_pinned" class="badge badge-warning">Pinned</span>
              <span v-for="aud in (notice.target_audience ?? [])" :key="aud" class="badge badge-info">{{ aud }}</span>
            </div>
            <div class="notice-actions">
              <button class="btn btn-secondary btn-sm" @click="openEdit(notice)">Edit</button>
              <button class="btn btn-danger btn-sm" @click="confirmDelete(notice)">Delete</button>
            </div>
          </div>
          <h3 class="notice-card-title">{{ notice.title }}</h3>
          <p class="notice-card-content">{{ truncate(notice.content, 120) }}</p>
          <div class="notice-card-footer">
            <span class="text-gray text-sm">Published: {{ formatDate(notice.publish_date) }}</span>
            <span class="text-gray text-sm" v-if="notice.expiry_date">Expires: {{ formatDate(notice.expiry_date) }}</span>
          </div>
        </div>
      </div>

      <div v-if="pagination" class="pagination-row">
        <span class="text-sm text-gray">{{ pagination.total }} notices</span>
        <div class="pagination">
          <button class="page-btn" :disabled="pagination.current_page <= 1" @click="changePage(pagination.current_page - 1)">‹</button>
          <button v-for="p in pages" :key="p" class="page-btn" :class="{ active: p === pagination.current_page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="pagination.current_page >= pagination.last_page" @click="changePage(pagination.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
        <div class="modal" style="min-width:540px">
          <div class="modal-header">
            <h3 class="modal-title">{{ editing ? 'Edit Notice' : 'Add Notice' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="save">
            <div class="form-group">
              <label class="form-label">Title *</label>
              <input v-model="form.title" class="form-input" required />
            </div>
            <div class="form-group">
              <label class="form-label">Content *</label>
              <textarea v-model="form.content" class="form-input" rows="5" required style="resize:vertical"></textarea>
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Target Audience</label>
                <select v-model="form.target_audience" class="form-select" multiple style="height:100px">
                  <option value="students">Students</option>
                  <option value="teachers">Teachers</option>
                  <option value="parents">Parents</option>
                  <option value="staff">Staff</option>
                </select>
                <span class="form-hint">Hold Ctrl/Cmd to select multiple</span>
              </div>
              <div class="form-group">
                <label class="form-label">Publish Date *</label>
                <input v-model="form.publish_date" type="date" class="form-input" required />
                <label class="form-label" style="margin-top:0.75rem">Expiry Date</label>
                <input v-model="form.expiry_date" type="date" class="form-input" />
              </div>
            </div>
            <div class="form-group">
              <label class="flex items-center gap-2" style="cursor:pointer">
                <input type="checkbox" v-model="form.is_pinned" />
                <span class="form-label" style="margin:0">Pin this notice (show at top)</span>
              </label>
            </div>
            <div v-if="formError" class="error-alert">{{ formError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { noticeService } from '@/services/api'

const notices = ref<any[]>([])
const pagination = ref<any>(null)
const loading = ref(false)
const showModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')
const page = ref(1)

const today = new Date().toISOString().split('T')[0]
const defaultForm = () => ({ title: '', content: '', target_audience: ['students', 'parents'], publish_date: today, expiry_date: '', is_pinned: false })
const form = ref(defaultForm())

const pages = computed(() => {
  if (!pagination.value) return []
  const { current_page, last_page } = pagination.value
  const range = []
  for (let p = Math.max(1, current_page - 2); p <= Math.min(last_page, current_page + 2); p++) range.push(p)
  return range
})

function formatDate(date: string) {
  if (!date) return ''
  return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function truncate(text: string, len: number) {
  if (!text) return ''
  return text.length > len ? text.substring(0, len) + '...' : text
}

async function loadNotices() {
  loading.value = true
  try {
    const res = await noticeService.getAll({ page: page.value })
    notices.value = res.data.data
    pagination.value = res.data.pagination ?? null
  } finally {
    loading.value = false
  }
}

function changePage(p: number) {
  page.value = p
  loadNotices()
}

function openAdd() {
  editing.value = null
  form.value = defaultForm()
  formError.value = ''
  showModal.value = true
}

function openEdit(notice: any) {
  editing.value = notice
  form.value = {
    title: notice.title,
    content: notice.content,
    target_audience: notice.target_audience ?? [],
    publish_date: notice.publish_date ?? today,
    expiry_date: notice.expiry_date ?? '',
    is_pinned: !!notice.is_pinned,
  }
  formError.value = ''
  showModal.value = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    const payload = {
      ...form.value,
      expiry_date: form.value.expiry_date || null,
    }
    if (editing.value) {
      await noticeService.update(editing.value.id, payload)
    } else {
      await noticeService.create(payload)
    }
    showModal.value = false
    loadNotices()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    saving.value = false
  }
}

async function confirmDelete(notice: any) {
  if (!confirm(`Delete notice "${notice.title}"?`)) return
  await noticeService.delete(notice.id)
  loadNotices()
}

onMounted(loadNotices)
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }

.notices-list { display: flex; flex-direction: column; gap: 1rem; }

.notice-card {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1.25rem;
  transition: box-shadow 0.15s;
}

.notice-card.pinned {
  border-left: 3px solid #f59e0b;
  background: #fffbeb;
}

.notice-card:hover {
  box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}

.notice-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.75rem;
}

.notice-meta { display: flex; gap: 0.5rem; flex-wrap: wrap; }
.notice-actions { display: flex; gap: 0.5rem; }

.notice-card-title {
  font-size: 1rem;
  font-weight: 600;
  margin-bottom: 0.5rem;
}

.notice-card-content {
  color: #64748b;
  font-size: 0.875rem;
  line-height: 1.6;
  margin-bottom: 0.75rem;
}

.notice-card-footer {
  display: flex;
  gap: 1rem;
}

.pagination-row { display: flex; align-items: center; justify-content: space-between; padding-top: 1rem; margin-top: 1rem; border-top: 1px solid #f1f5f9; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.form-hint { font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem; display: block; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>
