<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Fees</h1>
      <p class="page-subtitle">Fee invoices and payment status</p>
    </div>

    <!-- Summary -->
    <div v-if="summary" class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
      <div class="stat-card">
        <div class="stat-value">₹{{ fmt(summary.total) }}</div>
        <div class="stat-label">Total Fees</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" style="color:#16a34a;">₹{{ fmt(summary.paid) }}</div>
        <div class="stat-label">Paid</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" :style="{ color: summary.outstanding > 0 ? '#ef4444' : '#16a34a' }">₹{{ fmt(summary.outstanding) }}</div>
        <div class="stat-label">Outstanding</div>
      </div>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Category</th><th>Amount</th><th>Paid</th><th>Due Date</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="5" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!fees.length"><td colspan="5" style="text-align:center;padding:2rem;color:#94a3b8;">No fee records</td></tr>
            <tr v-for="f in fees" :key="f.id">
              <td style="font-weight:500;">{{ f.category }}</td>
              <td>₹{{ fmt(f.amount) }}</td>
              <td>₹{{ fmt(f.paid_amount) }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(f.due_date) }}</td>
              <td><span class="badge" :class="f.status === 'paid' ? 'badge-success' : f.status === 'partial' ? 'badge-warning' : 'badge-danger'">{{ f.status }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const fees = ref<any[]>([])
const summary = ref<any>(null)
const loading = ref(true)

async function load() {
  try {
    const res = await api.get('/student-portal/my-fees')
    fees.value = res.data.data.fees ?? []
    summary.value = res.data.data.summary
  } finally { loading.value = false }
}

function fmt(n: number) { return Number(n ?? 0).toLocaleString('en-IN') }
function fmtDate(d: string) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }

onMounted(load)
</script>

<style scoped>
.stats-grid { display: grid; gap: 1rem; }
.stat-card { background: white; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0; }
.stat-value { font-size: 1.5rem; font-weight: 700; }
.stat-label { color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; }
body.dark .stat-card { background: #1e293b; border-color: #334155; }
body.dark .stat-label { color: #94a3b8; }
</style>
