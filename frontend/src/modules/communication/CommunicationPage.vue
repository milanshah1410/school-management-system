<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Communication</h1>
        <p class="page-subtitle">Send SMS, Email and Push notifications in bulk</p>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

      <!-- Compose -->
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Compose Message</h3>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Channel *</label>
            <div style="display:flex;gap:0.75rem;">
              <label v-for="ch in channels" :key="ch.value" style="display:flex;align-items:center;gap:0.375rem;cursor:pointer;">
                <input type="radio" :value="ch.value" v-model="compose.type" />
                <span style="font-size:0.875rem;">{{ ch.label }}</span>
              </label>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Send To *</label>
            <select v-model="compose.audience" class="form-input">
              <option value="all_students">All Students</option>
              <option value="all_teachers">All Teachers</option>
              <option value="all_parents">All Parents</option>
            </select>
          </div>
          <div class="form-group" v-if="compose.type === 'email'">
            <label class="form-label">Subject</label>
            <input v-model="compose.subject" class="form-input" placeholder="Email subject" />
          </div>
          <div class="form-group">
            <label class="form-label">Message *</label>
            <textarea v-model="compose.message" class="form-input" rows="5" placeholder="Type your message here..." style="resize:vertical;"></textarea>
            <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.25rem;">{{ compose.message.length }} characters</div>
          </div>
          <div class="form-group">
            <label class="form-label">Use Template</label>
            <select v-model="selectedTemplate" class="form-input" @change="applyTemplate">
              <option value="">— Select a template —</option>
              <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </div>
          <button class="btn btn-primary" :disabled="sending" @click="sendMessage" style="width:100%;">
            {{ sending ? 'Sending…' : 'Send Message' }}
          </button>
        </div>
      </div>

      <!-- Templates + History -->
      <div>
        <!-- Templates -->
        <div class="card" style="margin-bottom:1.5rem;">
          <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 class="card-title">Templates</h3>
            <button class="btn btn-sm btn-ghost" @click="showTemplateModal = true">+ New</button>
          </div>
          <div class="card-body" style="padding-top:0;">
            <div v-if="!templates.length" style="color:var(--text-muted);font-size:0.875rem;padding:1rem 0;">No templates yet</div>
            <div v-for="t in templates" :key="t.id" style="display:flex;justify-content:space-between;align-items:center;padding:0.5rem 0;border-bottom:1px solid #f0f4f8;">
              <div>
                <div style="font-size:0.875rem;font-weight:500;">{{ t.name }}</div>
                <span class="badge badge-secondary" style="font-size:0.7rem;">{{ t.type }}</span>
              </div>
              <button class="btn btn-sm btn-danger" @click="deleteTemplate(t.id)">Delete</button>
            </div>
          </div>
        </div>

        <!-- Send History -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Send History</h3>
          </div>
          <div class="card-body" style="padding-top:0;max-height:320px;overflow-y:auto;">
            <div v-if="!history.length" style="color:var(--text-muted);font-size:0.875rem;padding:1rem 0;">No messages sent yet</div>
            <div v-for="h in history" :key="h.id" style="padding:0.5rem 0;border-bottom:1px solid #f0f4f8;">
              <div style="display:flex;justify-content:space-between;">
                <span class="badge" :class="channelBadge(h.type)">{{ h.type }}</span>
                <span style="font-size:0.75rem;color:var(--text-muted);">{{ formatDate(h.created_at) }}</span>
              </div>
              <div style="font-size:0.8rem;color:#64748b;margin-top:0.25rem;">To: {{ h.audience }}</div>
              <div style="font-size:0.8rem;margin-top:0.125rem;">{{ truncate(h.message) }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Template Modal -->
    <div class="modal-overlay" v-if="showTemplateModal" @click.self="showTemplateModal = false">
      <div class="modal" style="max-width:440px;">
        <div class="modal-header">
          <h3>New Template</h3>
          <button class="modal-close" @click="showTemplateModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Template Name *</label>
            <input v-model="tForm.name" class="form-input" placeholder="e.g. Fee Reminder" />
          </div>
          <div class="form-group">
            <label class="form-label">Type *</label>
            <select v-model="tForm.type" class="form-input">
              <option value="sms">SMS</option>
              <option value="email">Email</option>
              <option value="push">Push</option>
            </select>
          </div>
          <div class="form-group" v-if="tForm.type === 'email'">
            <label class="form-label">Subject</label>
            <input v-model="tForm.subject" class="form-input" placeholder="Subject" />
          </div>
          <div class="form-group">
            <label class="form-label">Body *</label>
            <textarea v-model="tForm.body" class="form-input" rows="4" placeholder="Template body..." style="resize:vertical;"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showTemplateModal = false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="saveTemplate">{{ saving ? 'Saving…' : 'Save' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { communicationService } from '@/services/api'

const templates = ref<any[]>([])
const history = ref<any[]>([])
const sending = ref(false)
const saving = ref(false)
const showTemplateModal = ref(false)
const selectedTemplate = ref('')

const channels = [
  { value: 'sms', label: 'SMS' },
  { value: 'email', label: 'Email' },
  { value: 'push', label: 'Push' },
]

const compose = reactive({ type: 'sms', audience: 'all_students', subject: '', message: '' })
const tForm = reactive({ name: '', type: 'sms', subject: '', body: '' })

async function loadTemplates() {
  try {
    const res = await communicationService.getTemplates()
    templates.value = res.data.data || res.data
  } catch {}
}

async function loadHistory() {
  try {
    const res = await communicationService.getHistory()
    history.value = res.data.data || res.data
  } catch {}
}

function applyTemplate() {
  if (!selectedTemplate.value) return
  const t = templates.value.find(x => String(x.id) === String(selectedTemplate.value))
  if (t) {
    compose.type = t.type
    compose.subject = t.subject || ''
    compose.message = t.body
  }
}

async function sendMessage() {
  if (!compose.message.trim()) return
  sending.value = true
  try {
    await communicationService.send({ ...compose })
    compose.message = ''
    compose.subject = ''
    await loadHistory()
    alert('Message sent successfully.')
  } catch (e: any) {
    alert(e.response?.data?.message || 'Error sending message')
  } finally {
    sending.value = false
  }
}

async function saveTemplate() {
  saving.value = true
  try {
    await communicationService.createTemplate({ ...tForm })
    showTemplateModal.value = false
    Object.assign(tForm, { name: '', type: 'sms', subject: '', body: '' })
    await loadTemplates()
  } catch (e: any) {
    alert(e.response?.data?.message || 'Error saving template')
  } finally {
    saving.value = false
  }
}

async function deleteTemplate(id: number) {
  if (!confirm('Delete this template?')) return
  await communicationService.deleteTemplate(id)
  await loadTemplates()
}

function channelBadge(type: string) {
  const map: Record<string, string> = { sms: 'badge-secondary', email: 'badge-warning', push: 'badge-success' }
  return map[type] || 'badge-secondary'
}

function formatDate(dt: string) {
  if (!dt) return ''
  return new Date(dt).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}

function truncate(s: string, n = 80) {
  return s?.length > n ? s.substring(0, n) + '…' : s
}

onMounted(() => Promise.all([loadTemplates(), loadHistory()]))
</script>
