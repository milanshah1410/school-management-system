<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Accounting</h1>
        <p class="page-subtitle">Track income, expenses, and financial summaries</p>
      </div>
      <div style="display: flex; gap: 0.75rem; align-items: center;">
        <select v-model="summaryFilters.year" class="form-input" style="width: 100px;" @change="loadSummary">
          <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
        </select>
      </div>
    </div>

    <!-- Summary cards -->
    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 1.5rem;" v-if="summary">
      <div class="stat-card" style="border-top: 3px solid var(--success);">
        <div class="stat-value" style="color: var(--success);">₹{{ fmtNum(summary.total_income) }}</div>
        <div class="stat-label">Total Income</div>
      </div>
      <div class="stat-card" style="border-top: 3px solid var(--danger);">
        <div class="stat-value" style="color: var(--danger);">₹{{ fmtNum(summary.total_expense) }}</div>
        <div class="stat-label">Total Expense</div>
      </div>
      <div class="stat-card" :style="{ borderTop: '3px solid ' + (summary.net_balance >= 0 ? 'var(--success)' : 'var(--danger)') }">
        <div class="stat-value" :class="summary.net_balance >= 0 ? 'text-success' : 'text-danger'">₹{{ fmtNum(Math.abs(summary.net_balance)) }}</div>
        <div class="stat-label">Net Balance {{ summary.net_balance >= 0 ? '(Surplus)' : '(Deficit)' }}</div>
      </div>
    </div>

    <!-- Chart -->
    <div class="card" style="margin-bottom: 1.5rem;" v-if="summary">
      <div class="card-header"><h3 class="card-title">Monthly Overview {{ summaryFilters.year }}</h3></div>
      <div class="card-body">
        <div style="display: flex; align-items: flex-end; gap: 6px; height: 140px; position: relative;">
          <div v-for="(inc, i) in summary.income_chart" :key="i" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 2px; height: 100%;">
            <div style="width: 100%; display: flex; align-items: flex-end; gap: 2px; height: 100%;">
              <div
                :style="{ height: barH(inc, maxChartVal) + '%', flex: 1, background: 'var(--success)', borderRadius: '3px 3px 0 0', opacity: 0.85, minHeight: inc > 0 ? '4px' : '0' }"
                :title="months[i] + ' Income: ₹' + fmtNum(inc)"
              ></div>
              <div
                :style="{ height: barH(summary.expense_chart[i], maxChartVal) + '%', flex: 1, background: 'var(--danger)', borderRadius: '3px 3px 0 0', opacity: 0.85, minHeight: summary.expense_chart[i] > 0 ? '4px' : '0' }"
                :title="months[i] + ' Expense: ₹' + fmtNum(summary.expense_chart[i])"
              ></div>
            </div>
          </div>
        </div>
        <div style="display: flex; gap: 6px; margin-top: 4px;">
          <div v-for="(m, i) in months" :key="i" style="flex: 1; text-align: center; font-size: 0.65rem; color: var(--text-muted);">{{ m.slice(0,3) }}</div>
        </div>
        <div style="display: flex; gap: 1rem; margin-top: 0.75rem; font-size: 0.8rem;">
          <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width: 12px; height: 12px; background: var(--success); border-radius: 2px; display: inline-block;"></span> Income</span>
          <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width: 12px; height: 12px; background: var(--danger); border-radius: 2px; display: inline-block;"></span> Expense</span>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs-nav" style="margin-bottom: 1.5rem;">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Income Tab -->
    <div v-if="activeTab === 'income'">
      <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <h3 class="card-title">Income Records</h3>
          <div style="display: flex; gap: 0.5rem;">
            <button class="btn btn-ghost" @click="showIncomeCatModal = true">Categories</button>
            <button class="btn btn-primary" @click="openIncomeModal()">Add Income</button>
          </div>
        </div>
        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; gap: 1rem;">
          <select v-model="incomeFilters.category_id" class="form-input" style="width: 160px;" @change="() => loadIncomes()">
            <option value="">All Categories</option>
            <option v-for="c in incomeCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <select v-model="incomeFilters.month" class="form-input" style="width: 130px;" @change="() => loadIncomes()">
            <option value="">All Months</option>
            <option v-for="(m, i) in months" :key="i+1" :value="i+1">{{ m }}</option>
          </select>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>Date</th><th>Title</th><th>Category</th><th>Method</th><th>Amount</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <tr v-if="loadingIncome"><td colspan="6" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!incomes.length"><td colspan="6" class="text-center" style="padding: 2rem; color: var(--text-muted);">No income records</td></tr>
              <tr v-for="inc in incomes" :key="inc.id">
                <td>{{ inc.income_date }}</td>
                <td>
                  <div style="font-weight: 500;">{{ inc.title }}</div>
                  <div style="font-size: 0.75rem; color: var(--text-muted);">{{ inc.reference_number }}</div>
                </td>
                <td>{{ inc.category?.name || '—' }}</td>
                <td>{{ inc.payment_method || '—' }}</td>
                <td class="text-success" style="font-weight: 600;">₹{{ fmtNum(inc.amount) }}</td>
                <td>
                  <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-sm btn-ghost" @click="openIncomeModal(inc)">Edit</button>
                    <button class="btn btn-sm btn-danger-ghost" @click="deleteIncome(inc.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="incomePagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="incomePagination.current_page === 1" @click="loadIncomes(incomePagination.current_page - 1)">Prev</button>
          <span>Page {{ incomePagination.current_page }} of {{ incomePagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="incomePagination.current_page === incomePagination.last_page" @click="loadIncomes(incomePagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Expense Tab -->
    <div v-if="activeTab === 'expense'">
      <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
          <h3 class="card-title">Expense Records</h3>
          <div style="display: flex; gap: 0.5rem;">
            <button class="btn btn-ghost" @click="showExpenseCatModal = true">Categories</button>
            <button class="btn btn-primary" @click="openExpenseModal()">Add Expense</button>
          </div>
        </div>
        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; gap: 1rem;">
          <select v-model="expenseFilters.category_id" class="form-input" style="width: 160px;" @change="() => loadExpenses()">
            <option value="">All Categories</option>
            <option v-for="c in expenseCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <select v-model="expenseFilters.month" class="form-input" style="width: 130px;" @change="() => loadExpenses()">
            <option value="">All Months</option>
            <option v-for="(m, i) in months" :key="i+1" :value="i+1">{{ m }}</option>
          </select>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>Date</th><th>Title</th><th>Category</th><th>Method</th><th>Amount</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <tr v-if="loadingExpense"><td colspan="6" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!expenses.length"><td colspan="6" class="text-center" style="padding: 2rem; color: var(--text-muted);">No expense records</td></tr>
              <tr v-for="exp in expenses" :key="exp.id">
                <td>{{ exp.expense_date }}</td>
                <td>
                  <div style="font-weight: 500;">{{ exp.title }}</div>
                  <div style="font-size: 0.75rem; color: var(--text-muted);">{{ exp.reference_number }}</div>
                </td>
                <td>{{ exp.category?.name || '—' }}</td>
                <td>{{ exp.payment_method || '—' }}</td>
                <td class="text-danger" style="font-weight: 600;">₹{{ fmtNum(exp.amount) }}</td>
                <td>
                  <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-sm btn-ghost" @click="openExpenseModal(exp)">Edit</button>
                    <button class="btn btn-sm btn-danger-ghost" @click="deleteExpense(exp.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="expensePagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="expensePagination.current_page === 1" @click="loadExpenses(expensePagination.current_page - 1)">Prev</button>
          <span>Page {{ expensePagination.current_page }} of {{ expensePagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="expensePagination.current_page === expensePagination.last_page" @click="loadExpenses(expensePagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- Income Entry Modal -->
    <div class="modal-overlay" v-if="showIncomeModal" @click.self="showIncomeModal = false">
      <div class="modal" style="max-width: 520px;">
        <div class="modal-header">
          <h3>{{ editIncome ? 'Edit Income' : 'Add Income' }}</h3>
          <button class="modal-close" @click="showIncomeModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Title *</label>
              <input v-model="incomeForm.title" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Amount *</label>
              <input v-model="incomeForm.amount" type="number" step="0.01" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Date *</label>
              <input v-model="incomeForm.income_date" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select v-model="incomeForm.income_category_id" class="form-input">
                <option value="">Select</option>
                <option v-for="c in incomeCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Payment Method</label>
              <select v-model="incomeForm.payment_method" class="form-input">
                <option value="">Select</option>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cheque">Cheque</option>
                <option value="online">Online</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Reference</label>
              <input v-model="incomeForm.reference_number" class="form-input" />
            </div>
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Description</label>
              <textarea v-model="incomeForm.description" class="form-input" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showIncomeModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveIncome" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
        </div>
      </div>
    </div>

    <!-- Expense Entry Modal -->
    <div class="modal-overlay" v-if="showExpenseModal" @click.self="showExpenseModal = false">
      <div class="modal" style="max-width: 520px;">
        <div class="modal-header">
          <h3>{{ editExpense ? 'Edit Expense' : 'Add Expense' }}</h3>
          <button class="modal-close" @click="showExpenseModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Title *</label>
              <input v-model="expenseForm.title" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Amount *</label>
              <input v-model="expenseForm.amount" type="number" step="0.01" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Date *</label>
              <input v-model="expenseForm.expense_date" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select v-model="expenseForm.expense_category_id" class="form-input">
                <option value="">Select</option>
                <option v-for="c in expenseCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Payment Method</label>
              <select v-model="expenseForm.payment_method" class="form-input">
                <option value="">Select</option>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cheque">Cheque</option>
                <option value="online">Online</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Reference</label>
              <input v-model="expenseForm.reference_number" class="form-input" />
            </div>
            <div class="form-group" style="grid-column: 1/-1;">
              <label class="form-label">Description</label>
              <textarea v-model="expenseForm.description" class="form-input" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showExpenseModal = false">Cancel</button>
          <button class="btn btn-primary" @click="saveExpense" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
        </div>
      </div>
    </div>

    <!-- Income Categories Modal -->
    <div class="modal-overlay" v-if="showIncomeCatModal" @click.self="showIncomeCatModal = false">
      <div class="modal" style="max-width: 420px;">
        <div class="modal-header">
          <h3>Income Categories</h3>
          <button class="modal-close" @click="showIncomeCatModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
            <input v-model="newIncomeCat" class="form-input" placeholder="Category name" @keyup.enter="addIncomeCategory" />
            <button class="btn btn-primary" @click="addIncomeCategory">Add</button>
          </div>
          <div v-if="!incomeCategories.length" style="color: var(--text-muted); text-align: center; padding: 1rem;">No categories</div>
          <div v-for="c in incomeCategories" :key="c.id" style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid var(--border);">
            <span>{{ c.name }} <span style="color: var(--text-muted); font-size: 0.8rem;">({{ c.incomes_count }})</span></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Expense Categories Modal -->
    <div class="modal-overlay" v-if="showExpenseCatModal" @click.self="showExpenseCatModal = false">
      <div class="modal" style="max-width: 420px;">
        <div class="modal-header">
          <h3>Expense Categories</h3>
          <button class="modal-close" @click="showExpenseCatModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
            <input v-model="newExpenseCat" class="form-input" placeholder="Category name" @keyup.enter="addExpenseCategory" />
            <button class="btn btn-primary" @click="addExpenseCategory">Add</button>
          </div>
          <div v-if="!expenseCategories.length" style="color: var(--text-muted); text-align: center; padding: 1rem;">No categories</div>
          <div v-for="c in expenseCategories" :key="c.id" style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid var(--border);">
            <span>{{ c.name }} <span style="color: var(--text-muted); font-size: 0.8rem;">({{ c.expenses_count }})</span></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { accountingService } from '@/services/api'

const activeTab = ref('income')
const tabs = [
  { key: 'income', label: 'Income' },
  { key: 'expense', label: 'Expenses' },
]

const months = ['January','February','March','April','May','June','July','August','September','October','November','December']
const yearOptions = [new Date().getFullYear(), new Date().getFullYear() - 1, new Date().getFullYear() - 2]

const summary = ref<any>(null)
const incomes = ref<any[]>([])
const expenses = ref<any[]>([])
const incomeCategories = ref<any[]>([])
const expenseCategories = ref<any[]>([])
const saving = ref(false)
const loadingIncome = ref(false)
const loadingExpense = ref(false)
const showIncomeModal = ref(false)
const showExpenseModal = ref(false)
const showIncomeCatModal = ref(false)
const showExpenseCatModal = ref(false)
const editIncome = ref<any>(null)
const editExpense = ref<any>(null)
const newIncomeCat = ref('')
const newExpenseCat = ref('')

const summaryFilters = reactive({ year: new Date().getFullYear() })
const incomeFilters = reactive({ category_id: '', month: '' })
const expenseFilters = reactive({ category_id: '', month: '' })
const incomePagination = reactive({ current_page: 1, last_page: 1 })
const expensePagination = reactive({ current_page: 1, last_page: 1 })

const incomeForm = reactive({ title: '', amount: '', income_date: '', income_category_id: '', payment_method: '', reference_number: '', description: '' })
const expenseForm = reactive({ title: '', amount: '', expense_date: '', expense_category_id: '', payment_method: '', reference_number: '', description: '' })

const maxChartVal = computed(() => {
  if (!summary.value) return 1
  const all = [...(summary.value.income_chart || []), ...(summary.value.expense_chart || [])]
  return Math.max(...all, 1)
})

function barH(val: number, max: number) {
  return Math.max(0, (val / max) * 100)
}

async function loadSummary() {
  try {
    const res = await accountingService.getSummary(summaryFilters)
    summary.value = res.data.data
  } catch {}
}

async function loadIncomes(page = 1) {
  loadingIncome.value = true
  try {
    const params = { ...incomeFilters, year: summaryFilters.year, page }
    const res = await accountingService.getIncomes(params)
    incomes.value = res.data.data
    Object.assign(incomePagination, res.data.pagination)
  } finally {
    loadingIncome.value = false
  }
}

async function loadExpenses(page = 1) {
  loadingExpense.value = true
  try {
    const params = { ...expenseFilters, year: summaryFilters.year, page }
    const res = await accountingService.getExpenses(params)
    expenses.value = res.data.data
    Object.assign(expensePagination, res.data.pagination)
  } finally {
    loadingExpense.value = false
  }
}

async function loadCategories() {
  const [incRes, expRes] = await Promise.all([accountingService.getIncomeCategories(), accountingService.getExpenseCategories()])
  incomeCategories.value = incRes.data.data
  expenseCategories.value = expRes.data.data
}

function openIncomeModal(item?: any) {
  editIncome.value = item || null
  if (item) {
    Object.assign(incomeForm, { title: item.title, amount: item.amount, income_date: item.income_date, income_category_id: item.income_category_id || '', payment_method: item.payment_method || '', reference_number: item.reference_number || '', description: item.description || '' })
  } else {
    Object.assign(incomeForm, { title: '', amount: '', income_date: '', income_category_id: '', payment_method: '', reference_number: '', description: '' })
  }
  showIncomeModal.value = true
}

function openExpenseModal(item?: any) {
  editExpense.value = item || null
  if (item) {
    Object.assign(expenseForm, { title: item.title, amount: item.amount, expense_date: item.expense_date, expense_category_id: item.expense_category_id || '', payment_method: item.payment_method || '', reference_number: item.reference_number || '', description: item.description || '' })
  } else {
    Object.assign(expenseForm, { title: '', amount: '', expense_date: '', expense_category_id: '', payment_method: '', reference_number: '', description: '' })
  }
  showExpenseModal.value = true
}

async function saveIncome() {
  if (!incomeForm.title || !incomeForm.amount || !incomeForm.income_date) return
  saving.value = true
  try {
    if (editIncome.value) {
      await accountingService.updateIncome(editIncome.value.id, incomeForm)
    } else {
      await accountingService.createIncome(incomeForm)
    }
    showIncomeModal.value = false
    await Promise.all([loadIncomes(), loadSummary()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving income')
  } finally {
    saving.value = false
  }
}

async function saveExpense() {
  if (!expenseForm.title || !expenseForm.amount || !expenseForm.expense_date) return
  saving.value = true
  try {
    if (editExpense.value) {
      await accountingService.updateExpense(editExpense.value.id, expenseForm)
    } else {
      await accountingService.createExpense(expenseForm)
    }
    showExpenseModal.value = false
    await Promise.all([loadExpenses(), loadSummary()])
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving expense')
  } finally {
    saving.value = false
  }
}

async function deleteIncome(id: number) {
  if (!confirm('Delete this income record?')) return
  await accountingService.deleteIncome(id)
  await Promise.all([loadIncomes(), loadSummary()])
}

async function deleteExpense(id: number) {
  if (!confirm('Delete this expense record?')) return
  await accountingService.deleteExpense(id)
  await Promise.all([loadExpenses(), loadSummary()])
}

async function addIncomeCategory() {
  if (!newIncomeCat.value.trim()) return
  await accountingService.createIncomeCategory({ name: newIncomeCat.value })
  newIncomeCat.value = ''
  const res = await accountingService.getIncomeCategories()
  incomeCategories.value = res.data.data
}

async function addExpenseCategory() {
  if (!newExpenseCat.value.trim()) return
  await accountingService.createExpenseCategory({ name: newExpenseCat.value })
  newExpenseCat.value = ''
  const res = await accountingService.getExpenseCategories()
  expenseCategories.value = res.data.data
}

function fmtNum(n: number) { return (n || 0).toLocaleString('en-IN') }

onMounted(() => Promise.all([loadSummary(), loadIncomes(), loadExpenses(), loadCategories()]))
</script>
