<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Timetable</h1>
      <p class="page-subtitle">Your weekly teaching schedule</p>
    </div>

    <div v-if="loading" class="card" style="text-align:center;padding:3rem;">Loading timetable…</div>
    <div v-else-if="!Object.keys(timetable).length" class="card" style="text-align:center;padding:3rem;color:#94a3b8;">No timetable assigned yet</div>
    <div v-else class="card" style="padding:0;overflow-x:auto;">
      <table class="tt-table">
        <thead>
          <tr>
            <th v-for="day in days" :key="day" :class="{ today: isToday(day) }">{{ day }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="slot in maxSlots" :key="slot">
            <td v-for="day in days" :key="day" class="tt-cell">
              <div v-if="timetable[day]?.[slot - 1]" class="tt-slot">
                <div class="tt-subject">{{ timetable[day][slot - 1].subject }}</div>
                <div class="tt-meta">{{ timetable[day][slot - 1].class }} · {{ timetable[day][slot - 1].section }}</div>
                <div class="tt-time">{{ timetable[day][slot - 1].start_time }} – {{ timetable[day][slot - 1].end_time }}</div>
              </div>
              <div v-else class="tt-empty">—</div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'

const timetable = ref<Record<string, any[]>>({})
const loading = ref(true)
const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
const maxSlots = computed(() => {
  const max = Math.max(0, ...Object.values(timetable.value).map(s => s.length))
  return max || 0
})

function isToday(day: string) {
  const dayMap = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
  return dayMap[new Date().getDay()] === day
}

onMounted(async () => {
  try {
    const res = await api.get('/teacher-portal/my-timetable')
    timetable.value = res.data.data ?? {}
  } finally { loading.value = false }
})
</script>

<style scoped>
.tt-table { width: 100%; border-collapse: collapse; min-width: 700px; }
.tt-table th { padding: 0.75rem 1rem; background: #f8fafc; font-size: 0.8125rem; font-weight: 600; color: #64748b; border-bottom: 1px solid #e2e8f0; text-align: center; }
.tt-table th.today { color: #2563eb; background: #eff6ff; }
.tt-cell { padding: 0.5rem; border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; vertical-align: top; min-width: 130px; }
.tt-slot { background: #eff6ff; border-radius: 8px; padding: 0.5rem 0.75rem; border-left: 3px solid #2563eb; }
.tt-subject { font-weight: 600; font-size: 0.8125rem; color: #1e293b; }
.tt-meta { font-size: 0.7rem; color: #64748b; margin-top: 2px; }
.tt-time { font-size: 0.7rem; color: #2563eb; margin-top: 2px; }
.tt-empty { color: #e2e8f0; text-align: center; padding: 1rem; font-size: 1.25rem; }
body.dark .tt-table th { background: #0f172a; color: #94a3b8; border-color: #334155; }
body.dark .tt-cell { border-color: #1e293b; }
body.dark .tt-slot { background: #1e293b; }
body.dark .tt-subject { color: #e2e8f0; }
</style>
