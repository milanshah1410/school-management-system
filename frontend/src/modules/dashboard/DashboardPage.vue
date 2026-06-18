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

    <div class="stats-grid" v-else>
      <div class="stat-card" v-for="i in 6" :key="i">
        <div class="skeleton-block"></div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-grid" v-if="charts">
      <!-- Student Growth -->
      <div class="card chart-card">
        <h3 class="chart-title">Student Enrollment (6 months)</h3>
        <div class="bar-chart-wrap">
          <div class="bar-chart-bars">
            <div v-for="(item, i) in charts.student_growth" :key="i" class="bar-item">
              <div class="bar-val">{{ item.count }}</div>
              <div class="bar" :style="{ height: barHeight(item.count, maxStudentGrowth) + '%' }" style="background:#4f46e5;"></div>
              <div class="bar-lbl">{{ shortMonth(item.month, item.year) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Monthly Fee Collection -->
      <div class="card chart-card">
        <h3 class="chart-title">Fee Collection (6 months)</h3>
        <div class="bar-chart-wrap">
          <div class="bar-chart-bars">
            <div v-for="(item, i) in charts.monthly_fee_collection" :key="i" class="bar-item">
              <div class="bar-val" style="font-size:0.6rem;">{{ fmtK(item.total) }}</div>
              <div class="bar" :style="{ height: barHeight(item.total, maxFeeCollection) + '%' }" style="background:#22c55e;"></div>
              <div class="bar-lbl">{{ shortMonth(item.month, item.year) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Attendance Trend -->
      <div class="card chart-card">
        <h3 class="chart-title">Attendance % (6 months)</h3>
        <div class="bar-chart-wrap">
          <div class="bar-chart-bars">
            <div v-for="(item, i) in charts.attendance" :key="i" class="bar-item">
              <div class="bar-val">{{ Number(item.percentage).toFixed(0) }}%</div>
              <div class="bar" :style="{ height: barHeight(item.percentage, 100) + '%', background: attColor(item.percentage) }"></div>
              <div class="bar-lbl">{{ shortMonth(item.month, item.year) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Gender Ratio -->
      <div class="card chart-card">
        <h3 class="chart-title">Gender Distribution</h3>
        <div class="gender-wrap">
          <div class="gender-bars">
            <div
              v-for="g in genderData"
              :key="g.gender"
              class="gender-seg"
              :style="{ width: g.pct + '%', background: g.color }"
              :title="`${g.gender}: ${g.count}`"
            ></div>
          </div>
          <div class="gender-legend">
            <div v-for="g in genderData" :key="g.gender" class="gender-legend-item">
              <span class="gender-dot" :style="{ background: g.color }"></span>
              <span class="gender-name">{{ g.gender }}</span>
              <span class="gender-count">{{ g.count }} ({{ g.pct }}%)</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Charts skeleton -->
    <div class="charts-grid" v-else-if="!chartsLoaded">
      <div class="card chart-card" v-for="i in 4" :key="i">
        <div class="skeleton-block" style="height:180px;"></div>
      </div>
    </div>

    <!-- Bottom row -->
    <div class="dashboard-bottom">
      <div class="card">
        <div class="flex justify-between items-center mb-4">
          <h2 class="section-title">Recent Notices</h2>
          <RouterLink to="/notices" class="view-all">View all</RouterLink>
        </div>
        <div v-if="notices.length === 0" class="empty-state">No notices yet</div>
        <div v-for="notice in notices" :key="notice.id" class="notice-item">
          <div class="notice-badge" :class="`badge badge-${notice.is_pinned ? 'warning' : 'info'}`">
            {{ notice.is_pinned ? 'Pinned' : 'Notice' }}
          </div>
          <div class="notice-body">
            <div class="notice-title-text">{{ notice.title }}</div>
            <div class="notice-date">{{ formatDate(notice.publish_date) }}</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex justify-between items-center mb-4">
          <h2 class="section-title">Upcoming Events</h2>
        </div>
        <div v-if="events.length === 0" class="empty-state">No upcoming events</div>
        <div v-for="event in events" :key="event.id" class="event-item">
          <div class="event-date-badge">
            <div class="event-day">{{ getDay(event.start_datetime) }}</div>
            <div class="event-month">{{ getMonth(event.start_datetime) }}</div>
          </div>
          <div class="event-body">
            <div class="event-name">{{ event.title }}</div>
            <div class="event-type text-gray text-sm">{{ formatEventType(event.type) }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { dashboardService } from '@/services/api'
import {
  UserGroupIcon, UsersIcon, AcademicCapIcon,
  BanknotesIcon, ClipboardDocumentListIcon, BookOpenIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const stats = ref<any>(null)
const charts = ref<any>(null)
const chartsLoaded = ref(false)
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

const maxStudentGrowth = computed(() => Math.max(...(charts.value?.student_growth ?? []).map((d: any) => d.count), 1))
const maxFeeCollection = computed(() => Math.max(...(charts.value?.monthly_fee_collection ?? []).map((d: any) => d.total), 1))

const genderData = computed(() => {
  const raw: any[] = charts.value?.gender_ratio ?? []
  const total = raw.reduce((s: number, g: any) => s + Number(g.count), 0) || 1
  const colors: Record<string, string> = { male: '#4f46e5', female: '#ec4899', other: '#f59e0b', unknown: '#94a3b8' }
  return raw.map(g => ({
    gender: g.gender ?? 'unknown',
    count: Number(g.count),
    pct: Math.round((Number(g.count) / total) * 100),
    color: colors[g.gender ?? 'unknown'] ?? '#94a3b8',
  }))
})

function barHeight(val: number, max: number) {
  if (!max) return 0
  return Math.max(4, Math.round((val / max) * 100))
}

function shortMonth(month: string | number, year: number) {
  if (typeof month === 'string') return month.slice(0, 3)
  const d = new Date(year, Number(month) - 1, 1)
  return d.toLocaleDateString('en-US', { month: 'short' })
}

function fmtK(n: number) {
  if (n >= 100000) return (n / 100000).toFixed(1) + 'L'
  if (n >= 1000) return (n / 1000).toFixed(1) + 'k'
  return String(n)
}

function attColor(pct: number) {
  if (pct >= 90) return '#22c55e'
  if (pct >= 75) return '#f59e0b'
  return '#ef4444'
}

function formatDate(date: string) {
  return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function getDay(date: string) { return new Date(date).getDate() }
function getMonth(date: string) { return new Date(date).toLocaleDateString('en-US', { month: 'short' }) }

function formatEventType(type: string) {
  if (!type) return ''
  return type.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
}

onMounted(async () => {
  try {
    const res = await dashboardService.getStats()
    const data = res.data.data
    stats.value = data.stats
    charts.value = data.charts ?? null
    notices.value = data.recent_notices ?? []
    events.value = data.upcoming_events ?? []
  } catch {
    stats.value = {}
  } finally {
    chartsLoaded.value = true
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
@keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

/* Charts */
.charts-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.chart-card { padding: 1.25rem; }

.chart-title {
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
  margin-bottom: 1rem;
}

.bar-chart-wrap {
  height: 160px;
  display: flex;
  align-items: flex-end;
  padding-bottom: 28px;
  position: relative;
}

.bar-chart-bars {
  display: flex;
  align-items: flex-end;
  gap: 6px;
  width: 100%;
  height: 100%;
}

.bar-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  flex: 1;
  height: 100%;
  justify-content: flex-end;
  position: relative;
}

.bar {
  width: 100%;
  border-radius: 4px 4px 0 0;
  min-height: 4px;
  transition: height 0.4s ease;
  cursor: pointer;
}
.bar:hover { opacity: 0.8; }

.bar-val {
  font-size: 0.65rem;
  color: #64748b;
  margin-bottom: 2px;
  white-space: nowrap;
}

.bar-lbl {
  font-size: 0.65rem;
  color: #94a3b8;
  position: absolute;
  bottom: -22px;
  text-align: center;
  width: 100%;
}

/* Gender chart */
.gender-wrap { padding-top: 0.5rem; }

.gender-bars {
  display: flex;
  height: 24px;
  border-radius: 12px;
  overflow: hidden;
  margin-bottom: 1rem;
}

.gender-seg {
  transition: width 0.4s ease;
  min-width: 2px;
}

.gender-legend {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.gender-legend-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8125rem;
}

.gender-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

.gender-name { flex: 1; color: #374151; text-transform: capitalize; }
.gender-count { color: #64748b; font-size: 0.75rem; }

/* Bottom row */
.dashboard-bottom {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
}

.section-title { font-size: 1rem; font-weight: 600; }

.view-all {
  font-size: 0.875rem;
  color: #4f46e5;
  text-decoration: none;
  font-weight: 500;
}

.empty-state { color: #94a3b8; font-size: 0.875rem; padding: 1rem 0; text-align: center; }

.notice-item { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.75rem 0; border-bottom: 1px solid #f1f5f9; }
.notice-item:last-child { border-bottom: none; }
.notice-title-text { font-weight: 500; font-size: 0.875rem; }
.notice-date { font-size: 0.75rem; color: #94a3b8; margin-top: 0.125rem; }

.event-item { display: flex; align-items: center; gap: 1rem; padding: 0.75rem 0; border-bottom: 1px solid #f1f5f9; }
.event-item:last-child { border-bottom: none; }
.event-date-badge {
  min-width: 44px; height: 44px; background: #4f46e5; border-radius: 10px;
  display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1;
}
.event-day { font-weight: 700; font-size: 1rem; color: white; }
.event-month { font-size: 0.6875rem; color: #c7d2fe; text-transform: uppercase; }
.event-name { font-weight: 500; font-size: 0.875rem; }

/* Dark mode */
body.dark .chart-title { color: #cbd5e1; }
body.dark .bar-val, body.dark .bar-lbl { color: #64748b; }
body.dark .gender-name { color: #cbd5e1; }
body.dark .notice-item, body.dark .event-item { border-color: #1e293b; }

@media (max-width: 900px) {
  .charts-grid { grid-template-columns: 1fr; }
  .dashboard-bottom { grid-template-columns: 1fr; }
}
</style>
