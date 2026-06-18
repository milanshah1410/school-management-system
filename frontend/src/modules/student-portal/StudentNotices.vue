<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Notices</h1>
      <p class="page-subtitle">School announcements and circulars</p>
    </div>

    <div class="notice-list">
      <div v-if="loading" style="text-align:center;padding:3rem;color:#94a3b8;">Loading…</div>
      <div v-else-if="!notices.length" style="text-align:center;padding:3rem;color:#94a3b8;">No notices</div>
      <div v-for="n in notices" :key="n.id" class="notice-card">
        <div class="notice-left">
          <span class="badge" :class="priorityClass(n.priority)">{{ n.priority }}</span>
          <div class="notice-date">{{ fmtDate(n.published_at) }}</div>
        </div>
        <div class="notice-body">
          <div class="notice-title">{{ n.title }}</div>
          <div class="notice-content">{{ n.content }}</div>
        </div>
      </div>
    </div>

    <div class="pagination" v-if="pagination.last_page > 1" style="margin-top:1rem;">
      <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page===1" @click="load(pagination.current_page-1)">Prev</button>
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page===pagination.last_page" @click="load(pagination.current_page+1)">Next</button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'

const notices = ref<any[]>([])
const loading = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })

async function load(page = 1) {
  loading.value = true
  try {
    const res = await api.get('/student-portal/my-notices', { params: { page } })
    notices.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally { loading.value = false }
}

function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }
function priorityClass(p: string) { return { urgent: 'badge-danger', high: 'badge-warning', normal: 'badge-info', low: 'badge-gray' }[p] ?? 'badge-info' }

onMounted(() => load())
</script>

<style scoped>
.notice-list { display: flex; flex-direction: column; gap: 0.75rem; }
.notice-card { background: white; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0; display: flex; gap: 1rem; }
.notice-left { display: flex; flex-direction: column; align-items: center; gap: 0.5rem; min-width: 80px; }
.notice-date { font-size: 0.7rem; color: #94a3b8; text-align: center; }
.notice-title { font-weight: 600; font-size: 0.9rem; margin-bottom: 0.25rem; }
.notice-content { font-size: 0.8125rem; color: #64748b; }
body.dark .notice-card { background: #1e293b; border-color: #334155; }
body.dark .notice-title { color: #e2e8f0; }
body.dark .notice-content { color: #94a3b8; }
</style>
