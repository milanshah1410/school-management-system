<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Dashboard</h1>
      <p class="page-subtitle">Welcome back, {{ authStore.user?.name }}</p>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid" v-if="stats">
      <div class="stat-card" v-for="stat in statCards" :key="stat.key">
        <div class="flex justify-between items-center">
          <div>
            <div class="stat-number">{{ stats[stat.key as keyof typeof stats] ?? 0 }}</div>
            <div class="stat-label">{{ stat.label }}</div>
          </div>
          <div class="stat-icon" :style="{ background: stat.bg }">
            <component :is="stat.icon" :style="{ color: stat.color }" width="24" height="24" />
          </div>
        </div>
      </div>
    </div>

    <!-- Loading skeleton -->
    <div class="stats-grid" v-else>
      <div class="stat-card" v-for="i in 6" :key="i">
        <div class="skeleton-block"></div>
      </div>
    </div>

    <!-- Bottom row -->
    <div class="dashboard-bottom">
      <!-- Recent Notices -->
      <div class="card">
        <div class="flex justify-between items-center mb-4">
          <h2 class="section-title">Recent Notices</h2>
          <RouterLink to="/notices" class="view-all">View all</RouterLink>
        </div>
        <div v-if="notices.length === 0" class="empty-state">No notices yet</div>
        <div v-for="notice in notices" :key="notice.id" class="notice-item">
          <div class="notice-badge" :class="`badge badge-${notice.priority === 'urgent' ? 'danger' : notice.priority === 'high' ? 'warning' : 'info'}`">
            {{ notice.priority }}
          </div>
          <div class="notice-body">
            <div class="notice-title-text">{{ notice.title }}</div>
            <div class="notice-date">{{ formatDate(notice.published_at) }}</div>
          </div>
        </div>
      </div>

      <!-- Upcoming Events -->
      <div class="card">
        <div class="flex justify-between items-center mb-4">
          <h2 class="section-title">Upcoming Events</h2>
        </div>
        <div v-if="events.length === 0" class="empty-state">No upcoming events</div>
        <div v-for="event in events" :key="event.id" class="event-item">
          <div class="event-date-badge">
            <div class="event-day">{{ getDay(event.start_date) }}</div>
            <div class="event-month">{{ getMonth(event.start_date) }}</div>
          </div>
          <div class="event-body">
            <div class="event-name">{{ event.title }}</div>
            <div class="event-type text-gray text-sm">{{ event.event_type }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { dashboardService } from '@/services/api'
import {
  UserGroupIcon, UsersIcon, AcademicCapIcon,
  BanknotesIcon, ClipboardDocumentListIcon, BookOpenIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()

const stats = ref<any>(null)
const notices = ref<any[]>([])
const events = ref<any[]>([])

const statCards = [
  { key: 'total_students', label: 'Total Students', icon: UserGroupIcon, bg: '#ede9fe', color: '#7c3aed' },
  { key: 'total_teachers', label: 'Total Teachers', icon: UsersIcon, bg: '#dbeafe', color: '#1d4ed8' },
  { key: 'total_classes', label: 'Total Classes', icon: AcademicCapIcon, bg: '#dcfce7', color: '#15803d' },
  { key: 'fee_collected_this_month', label: 'Fee Collected', icon: BanknotesIcon, bg: '#fef3c7', color: '#d97706' },
  { key: 'attendance_today', label: 'Today Present', icon: ClipboardDocumentListIcon, bg: '#f0fdf4', color: '#16a34a' },
  { key: 'total_subjects', label: 'Total Subjects', icon: BookOpenIcon, bg: '#fce7f3', color: '#9d174d' },
]

function formatDate(date: string) {
  return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function getDay(date: string) {
  return new Date(date).getDate()
}

function getMonth(date: string) {
  return new Date(date).toLocaleDateString('en-US', { month: 'short' })
}

onMounted(async () => {
  try {
    const res = await dashboardService.getStats()
    stats.value = res.data.data.stats
    notices.value = res.data.data.recent_notices ?? []
    events.value = res.data.data.upcoming_events ?? []
  } catch {
    stats.value = {}
  }
})
</script>

<style scoped>
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.skeleton-block {
  height: 80px;
  background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
  background-size: 200% 100%;
  animation: shimmer 1.2s infinite;
  border-radius: 8px;
}

@keyframes shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

.dashboard-bottom {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
}

.section-title {
  font-size: 1rem;
  font-weight: 600;
}

.view-all {
  font-size: 0.875rem;
  color: #4f46e5;
  text-decoration: none;
  font-weight: 500;
}

.empty-state {
  color: #94a3b8;
  font-size: 0.875rem;
  padding: 1rem 0;
  text-align: center;
}

.notice-item {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.75rem 0;
  border-bottom: 1px solid #f1f5f9;
}

.notice-item:last-child {
  border-bottom: none;
}

.notice-title-text {
  font-weight: 500;
  font-size: 0.875rem;
}

.notice-date {
  font-size: 0.75rem;
  color: #94a3b8;
  margin-top: 0.125rem;
}

.event-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.75rem 0;
  border-bottom: 1px solid #f1f5f9;
}

.event-item:last-child {
  border-bottom: none;
}

.event-date-badge {
  min-width: 44px;
  height: 44px;
  background: #4f46e5;
  border-radius: 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  line-height: 1;
}

.event-day {
  font-weight: 700;
  font-size: 1rem;
  color: white;
}

.event-month {
  font-size: 0.6875rem;
  color: #c7d2fe;
  text-transform: uppercase;
}

.event-name {
  font-weight: 500;
  font-size: 0.875rem;
}

@media (max-width: 768px) {
  .dashboard-bottom {
    grid-template-columns: 1fr;
  }
}
</style>
