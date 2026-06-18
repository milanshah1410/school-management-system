<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Notification Center</h1>
        <p class="page-subtitle">Your system notifications and alerts</p>
      </div>
      <button class="btn btn-ghost" @click="markAllRead" v-if="unreadCount > 0">
        Mark All Read ({{ unreadCount }})
      </button>
    </div>

    <!-- Filter tabs -->
    <div class="tabs-nav" style="margin-bottom: 1.5rem;">
      <button class="tab-btn" :class="{ active: filter === 'all' }" @click="filter = 'all'; loadNotifications()">All</button>
      <button class="tab-btn" :class="{ active: filter === 'unread' }" @click="filter = 'unread'; loadNotifications()">
        Unread <span v-if="unreadCount > 0" class="badge badge-danger" style="margin-left: 0.4rem; font-size: 0.7rem;">{{ unreadCount }}</span>
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="text-center" style="padding: 3rem;">Loading...</div>
      <div v-else-if="!notifications.length" class="text-center" style="padding: 3rem; color: var(--text-muted);">
        <BellIcon style="width: 40px; height: 40px; margin: 0 auto 1rem; opacity: 0.4;" />
        <p>No notifications</p>
      </div>
      <div v-else>
        <div
          v-for="n in notifications"
          :key="n.id"
          class="notification-item"
          :class="{ unread: !n.read_at }"
          style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; align-items: flex-start; gap: 1rem;"
        >
          <div class="notification-dot" v-if="!n.read_at" style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); margin-top: 0.4rem; flex-shrink: 0;"></div>
          <div style="width: 8px; flex-shrink: 0;" v-else></div>
          <div style="flex: 1;">
            <div style="font-weight: 500; margin-bottom: 0.25rem;">{{ n.data?.title || 'Notification' }}</div>
            <div style="font-size: 0.875rem; color: var(--text-muted);">{{ n.data?.message || n.data?.body || '' }}</div>
            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">
              {{ formatDate(n.created_at) }}
              <span v-if="n.read_at" style="margin-left: 0.75rem;">· Read {{ formatDate(n.read_at) }}</span>
            </div>
          </div>
          <div style="display: flex; gap: 0.5rem; flex-shrink: 0;">
            <button v-if="!n.read_at" class="btn btn-sm btn-ghost" @click="markRead(n.id)" title="Mark as read">✓</button>
            <button class="btn btn-sm btn-danger-ghost" @click="deleteNotification(n.id)" title="Delete">✕</button>
          </div>
        </div>
      </div>

      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadNotifications(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadNotifications(pagination.current_page + 1)">Next</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { BellIcon } from '@heroicons/vue/24/outline'
import { notificationService } from '@/services/api'

const notifications = ref<any[]>([])
const unreadCount = ref(0)
const loading = ref(false)
const filter = ref<'all' | 'unread'>('all')
const pagination = reactive({ current_page: 1, last_page: 1 })

async function loadNotifications(page = 1) {
  loading.value = true
  try {
    const params: any = { page, per_page: 20 }
    if (filter.value === 'unread') params.unread = 1
    const res = await notificationService.getAll(params)
    notifications.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadUnreadCount() {
  try {
    const res = await notificationService.getUnreadCount()
    unreadCount.value = res.data.data.count
  } catch {}
}

async function markRead(id: string) {
  await notificationService.markRead(id)
  await Promise.all([loadNotifications(), loadUnreadCount()])
}

async function markAllRead() {
  await notificationService.markAllRead()
  await Promise.all([loadNotifications(), loadUnreadCount()])
}

async function deleteNotification(id: string) {
  await notificationService.delete(id)
  await Promise.all([loadNotifications(), loadUnreadCount()])
}

function formatDate(dt: string) {
  if (!dt) return ''
  const d = new Date(dt)
  const now = new Date()
  const diff = now.getTime() - d.getTime()
  if (diff < 60000) return 'Just now'
  if (diff < 3600000) return Math.floor(diff / 60000) + 'm ago'
  if (diff < 86400000) return Math.floor(diff / 3600000) + 'h ago'
  return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}

onMounted(() => Promise.all([loadNotifications(), loadUnreadCount()]))
</script>

<style scoped>
.notification-item.unread { background: color-mix(in srgb, var(--primary) 4%, transparent); }
.notification-item:hover { background: var(--bg-secondary); }
</style>
