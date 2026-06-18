<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Library</h1>
        <p class="page-subtitle">Manage books, issues and returns</p>
      </div>
      <button class="btn btn-primary" @click="openAddBook">
        <PlusIcon width="18" height="18" /> Add Book
      </button>
    </div>

    <!-- Stats row -->
    <div class="stats-row" v-if="stats">
      <div class="stat-mini" v-for="s in statCards" :key="s.key">
        <div class="stat-mini-value" :style="{ color: s.color }">{{ stats[s.key] ?? 0 }}</div>
        <div class="stat-mini-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tab-bar">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Books tab -->
    <div class="card" v-show="activeTab === 'books'">
      <div class="table-toolbar">
        <input v-model="bookSearch" placeholder="Search by title or ISBN..." class="form-input search-input" @input="loadBooks" />
        <select v-model="catFilter" class="form-select" style="width:180px" @change="loadBooks">
          <option value="">All Categories</option>
          <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </div>
      <div v-if="booksLoading" class="loading-center"><div class="spinner"></div></div>
      <table v-else class="data-table">
        <thead><tr>
          <th>Title</th><th>Author</th><th>Category</th><th>ISBN</th>
          <th>Total</th><th>Available</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
          <tr v-for="book in books" :key="book.id">
            <td><div class="font-semibold">{{ book.title }}</div><div class="text-sm text-gray">{{ book.publisher }}</div></td>
            <td>{{ book.author?.name ?? '—' }}</td>
            <td>{{ book.category?.name ?? '—' }}</td>
            <td>{{ book.isbn ?? '—' }}</td>
            <td>{{ book.total_copies }}</td>
            <td><span :class="book.available_copies > 0 ? 'text-success' : 'text-danger'">{{ book.available_copies }}</span></td>
            <td><span class="badge" :class="book.status === 'available' ? 'badge-success' : 'badge-gray'">{{ book.status }}</span></td>
            <td>
              <div class="flex gap-1">
                <button class="btn btn-secondary btn-sm" @click="openIssueModal(book)">Issue</button>
                <button class="btn btn-secondary btn-sm" @click="openEditBook(book)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDeleteBook(book)">Del</button>
              </div>
            </td>
          </tr>
          <tr v-if="books.length === 0"><td colspan="8" class="empty-state">No books found</td></tr>
        </tbody>
      </table>
      <div class="pagination-row" v-if="bookPagination">
        <span class="text-sm text-gray">{{ bookPagination.total }} books</span>
        <div class="pagination">
          <button class="page-btn" :disabled="bookPage <= 1" @click="bookPage--; loadBooks()">‹</button>
          <span class="page-btn active">{{ bookPage }}</span>
          <button class="page-btn" :disabled="bookPage >= (bookPagination.last_page ?? 1)" @click="bookPage++; loadBooks()">›</button>
        </div>
      </div>
    </div>

    <!-- Issues tab -->
    <div class="card" v-show="activeTab === 'issues'">
      <div class="table-toolbar">
        <select v-model="issueStatusFilter" class="form-select" style="width:160px" @change="loadIssues">
          <option value="">All Statuses</option>
          <option value="issued">Issued</option>
          <option value="returned">Returned</option>
          <option value="overdue">Overdue</option>
        </select>
      </div>
      <div v-if="issuesLoading" class="loading-center"><div class="spinner"></div></div>
      <table v-else class="data-table">
        <thead><tr>
          <th>Book</th><th>Issue Date</th><th>Due Date</th><th>Return Date</th>
          <th>Fine</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
          <tr v-for="issue in issues" :key="issue.id">
            <td>{{ issue.book?.title }}</td>
            <td>{{ formatDate(issue.issue_date) }}</td>
            <td :class="isOverdue(issue) ? 'text-danger' : ''">{{ formatDate(issue.due_date) }}</td>
            <td>{{ issue.return_date ? formatDate(issue.return_date) : '—' }}</td>
            <td>{{ issue.fine_amount > 0 ? '₹' + issue.fine_amount : '—' }}</td>
            <td><span class="badge" :class="issueBadge(issue)">{{ isOverdue(issue) ? 'Overdue' : issue.status }}</span></td>
            <td>
              <button v-if="issue.status === 'issued'" class="btn btn-primary btn-sm" @click="returnBook(issue)">Return</button>
            </td>
          </tr>
          <tr v-if="issues.length === 0"><td colspan="7" class="empty-state">No issue records</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Categories tab -->
    <div class="card" v-show="activeTab === 'categories'">
      <div class="cat-grid">
        <div v-for="cat in categories" :key="cat.id" class="cat-card">
          <div class="cat-name">{{ cat.name }}</div>
          <div class="cat-count">{{ cat.books_count ?? 0 }} books</div>
          <button class="btn btn-danger btn-sm" @click="deleteCategory(cat.id)">Delete</button>
        </div>
        <div v-if="categories.length === 0" class="empty-state">No categories</div>
      </div>
      <div class="add-cat-form">
        <input v-model="newCatName" placeholder="Category name" class="form-input" style="flex:1" @keyup.enter="addCategory" />
        <button class="btn btn-primary" @click="addCategory">Add Category</button>
      </div>
    </div>

    <!-- Modals -->
    <Teleport to="body">
      <!-- Add/Edit Book -->
      <div class="modal-overlay" v-if="showBookModal" @click.self="showBookModal = false">
        <div class="modal" style="min-width:560px">
          <div class="modal-header">
            <h3 class="modal-title">{{ editingBook ? 'Edit Book' : 'Add Book' }}</h3>
            <button class="close-btn" @click="showBookModal = false">×</button>
          </div>
          <form @submit.prevent="saveBook">
            <div class="form-group">
              <label class="form-label">Title *</label>
              <input v-model="bookForm.title" class="form-input" required />
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Category</label>
                <select v-model="bookForm.category_id" class="form-select">
                  <option value="">None</option>
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Author</label>
                <select v-model="bookForm.author_id" class="form-select">
                  <option value="">None</option>
                  <option v-for="a in authors" :key="a.id" :value="a.id">{{ a.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">ISBN</label>
                <input v-model="bookForm.isbn" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Publisher</label>
                <input v-model="bookForm.publisher" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Total Copies *</label>
                <input v-model="bookForm.total_copies" type="number" min="1" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Shelf Number</label>
                <input v-model="bookForm.shelf_number" class="form-input" />
              </div>
            </div>
            <div v-if="bookFormError" class="error-alert">{{ bookFormError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showBookModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="bookSaving">{{ bookSaving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Issue Book -->
      <div class="modal-overlay" v-if="showIssueModal" @click.self="showIssueModal = false">
        <div class="modal" style="min-width:400px">
          <div class="modal-header">
            <h3 class="modal-title">Issue Book</h3>
            <button class="close-btn" @click="showIssueModal = false">×</button>
          </div>
          <form @submit.prevent="submitIssue">
            <div class="form-group">
              <label class="form-label">Book</label>
              <input :value="issuingBook?.title" class="form-input" disabled />
            </div>
            <div class="form-group">
              <label class="form-label">Borrower Type</label>
              <select v-model="issueForm.borrowable_type" class="form-select">
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Borrower ID</label>
              <input v-model="issueForm.borrowable_id" type="number" class="form-input" required placeholder="Student or Teacher ID" />
            </div>
            <div class="form-group">
              <label class="form-label">Due Date *</label>
              <input v-model="issueForm.due_date" type="date" class="form-input" required :min="tomorrow" />
            </div>
            <div v-if="issueFormError" class="error-alert">{{ issueFormError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showIssueModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="issueSaving">{{ issueSaving ? 'Issuing...' : 'Issue Book' }}</button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { libraryService } from '@/services/api'

const activeTab = ref('books')
const tabs = [
  { key: 'books', label: 'Books' },
  { key: 'issues', label: 'Issues & Returns' },
  { key: 'categories', label: 'Categories' },
]
const statCards = [
  { key: 'total_titles', label: 'Total Titles', color: '#7c3aed' },
  { key: 'total_books', label: 'Total Copies', color: '#1d4ed8' },
  { key: 'available_books', label: 'Available', color: '#15803d' },
  { key: 'issued_books', label: 'Issued', color: '#d97706' },
  { key: 'overdue_books', label: 'Overdue', color: '#dc2626' },
  { key: 'categories', label: 'Categories', color: '#0ea5e9' },
]

const stats = ref<any>(null)
const books = ref<any[]>([])
const bookPagination = ref<any>(null)
const issues = ref<any[]>([])
const categories = ref<any[]>([])
const authors = ref<any[]>([])

const booksLoading = ref(false)
const issuesLoading = ref(false)
const bookSearch = ref('')
const catFilter = ref('')
const issueStatusFilter = ref('')
const bookPage = ref(1)

const showBookModal = ref(false)
const editingBook = ref<any>(null)
const bookSaving = ref(false)
const bookFormError = ref('')
const bookForm = ref({ title: '', category_id: '', author_id: '', isbn: '', publisher: '', total_copies: 1, shelf_number: '' })

const showIssueModal = ref(false)
const issuingBook = ref<any>(null)
const issueSaving = ref(false)
const issueFormError = ref('')
const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0]
const issueForm = ref({ borrowable_type: 'student', borrowable_id: '', due_date: '' })

const newCatName = ref('')

function formatDate(d: string) {
  if (!d) return ''
  return new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })
}

function isOverdue(issue: any) {
  return issue.status === 'issued' && new Date(issue.due_date) < new Date()
}

function issueBadge(issue: any) {
  if (isOverdue(issue)) return 'badge-danger'
  if (issue.status === 'issued') return 'badge-warning'
  return 'badge-success'
}

async function loadBooks() {
  booksLoading.value = true
  try {
    const res = await libraryService.getBooks({ search: bookSearch.value, category_id: catFilter.value || undefined, page: bookPage.value })
    books.value = res.data.data
    bookPagination.value = res.data.pagination ?? null
  } finally {
    booksLoading.value = false
  }
}

async function loadIssues() {
  issuesLoading.value = true
  try {
    const params: any = {}
    if (issueStatusFilter.value === 'overdue') params.overdue = true
    else if (issueStatusFilter.value) params.status = issueStatusFilter.value
    const res = await libraryService.getIssues(params)
    issues.value = res.data.data
  } finally {
    issuesLoading.value = false
  }
}

async function loadMeta() {
  const [catRes, authRes, statsRes] = await Promise.all([
    libraryService.getCategories(),
    libraryService.getAuthors(),
    libraryService.getStats(),
  ])
  categories.value = catRes.data.data ?? []
  authors.value = authRes.data.data ?? []
  stats.value = statsRes.data.data
}

function openAddBook() {
  editingBook.value = null
  bookForm.value = { title: '', category_id: '', author_id: '', isbn: '', publisher: '', total_copies: 1, shelf_number: '' }
  bookFormError.value = ''
  showBookModal.value = true
}

function openEditBook(book: any) {
  editingBook.value = book
  bookForm.value = {
    title: book.title,
    category_id: book.category_id ?? '',
    author_id: book.author_id ?? '',
    isbn: book.isbn ?? '',
    publisher: book.publisher ?? '',
    total_copies: book.total_copies,
    shelf_number: book.shelf_number ?? '',
  }
  bookFormError.value = ''
  showBookModal.value = true
}

async function saveBook() {
  bookSaving.value = true
  bookFormError.value = ''
  try {
    if (editingBook.value) {
      await libraryService.updateBook(editingBook.value.id, bookForm.value)
    } else {
      await libraryService.createBook(bookForm.value)
    }
    showBookModal.value = false
    await Promise.all([loadBooks(), loadMeta()])
  } catch (e: any) {
    bookFormError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    bookSaving.value = false
  }
}

async function confirmDeleteBook(book: any) {
  if (!confirm(`Delete book "${book.title}"?`)) return
  await libraryService.deleteBook(book.id)
  await Promise.all([loadBooks(), loadMeta()])
}

function openIssueModal(book: any) {
  issuingBook.value = book
  issueForm.value = { borrowable_type: 'student', borrowable_id: '', due_date: '' }
  issueFormError.value = ''
  showIssueModal.value = true
}

async function submitIssue() {
  issueSaving.value = true
  issueFormError.value = ''
  try {
    await libraryService.issueBook({ book_id: issuingBook.value.id, ...issueForm.value })
    showIssueModal.value = false
    await Promise.all([loadBooks(), loadIssues(), loadMeta()])
  } catch (e: any) {
    issueFormError.value = e?.response?.data?.message ?? 'Failed to issue book'
  } finally {
    issueSaving.value = false
  }
}

async function returnBook(issue: any) {
  if (!confirm(`Mark "${issue.book?.title}" as returned?`)) return
  await libraryService.returnBook(issue.id)
  await Promise.all([loadBooks(), loadIssues(), loadMeta()])
}

async function addCategory() {
  if (!newCatName.value.trim()) return
  await libraryService.createCategory({ name: newCatName.value })
  newCatName.value = ''
  await loadMeta()
}

async function deleteCategory(id: number | string) {
  if (!confirm('Delete this category?')) return
  await libraryService.deleteCategory(id)
  await loadMeta()
}

onMounted(async () => {
  await loadMeta()
  await Promise.all([loadBooks(), loadIssues()])
})
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 2rem; color: #94a3b8; }

.stats-row { display: flex; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap; }
.stat-mini { background: white; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.875rem 1.25rem; flex: 1; min-width: 110px; }
.stat-mini-value { font-size: 1.5rem; font-weight: 700; }
.stat-mini-label { font-size: 0.75rem; color: #94a3b8; margin-top: 2px; }

.tab-bar { display: flex; gap: 0.25rem; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; }
.tab-btn { padding: 0.6rem 1.25rem; border: none; background: none; cursor: pointer; font-size: 0.875rem; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab-btn.active { color: #6366f1; border-bottom-color: #6366f1; font-weight: 600; }

.table-toolbar { display: flex; gap: 0.75rem; margin-bottom: 1rem; }
.search-input { flex: 1; max-width: 320px; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f8fafc; text-align: left; padding: 0.75rem 1rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; border-bottom: 1px solid #e2e8f0; }
.data-table td { padding: 0.875rem 1rem; border-bottom: 1px solid #f1f5f9; font-size: 0.875rem; vertical-align: middle; }
.text-sm { font-size: 0.8rem; }
.text-gray { color: #94a3b8; }
.text-success { color: #16a34a; font-weight: 600; }
.text-danger { color: #dc2626; font-weight: 600; }
.font-semibold { font-weight: 600; }

.pagination-row { display: flex; align-items: center; justify-content: space-between; padding-top: 1rem; margin-top: 1rem; border-top: 1px solid #f1f5f9; }

.cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
.cat-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; display: flex; flex-direction: column; gap: 0.4rem; }
.cat-name { font-weight: 600; }
.cat-count { font-size: 0.8rem; color: #94a3b8; flex: 1; }
.add-cat-form { display: flex; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; }

.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>
