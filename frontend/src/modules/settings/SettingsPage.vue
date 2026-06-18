<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Settings</h1>
        <p class="page-subtitle">School configuration and preferences</p>
      </div>
      <button class="btn btn-primary" @click="saveSettings" :disabled="saving">
        {{ saving ? 'Saving...' : 'Save Changes' }}
      </button>
    </div>

    <!-- Tab nav -->
    <div class="settings-tabs">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        class="settings-tab"
        :class="{ active: activeTab === tab.key }"
        @click="activeTab = tab.key"
      >{{ tab.label }}</button>
    </div>

    <div v-if="loading" class="card loading-center"><div class="spinner"></div></div>
    <div v-else class="settings-layout">

      <!-- School Information -->
      <div v-if="activeTab === 'school'" class="card">
        <h2 class="section-title mb-4">School Information</h2>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">School Name</label>
            <input v-model="settings.school_name" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Short Name</label>
            <input v-model="settings.school_short_name" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input v-model="settings.school_phone" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input v-model="settings.school_email" type="email" class="form-input" />
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Address</label>
            <input v-model="settings.school_address" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">City</label>
            <input v-model="settings.school_city" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Country</label>
            <input v-model="settings.school_country" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Website</label>
            <input v-model="settings.school_website" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Registration No.</label>
            <input v-model="settings.school_registration_number" class="form-input" />
          </div>
        </div>
      </div>

      <!-- Academic Settings -->
      <div v-if="activeTab === 'academic'" class="card">
        <h2 class="section-title mb-4">Academic Settings</h2>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Academic Year Start Month</label>
            <select v-model="settings.academic_year_start_month" class="form-select">
              <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Attendance Required (%)</label>
            <input v-model="settings.attendance_required_percentage" type="number" min="0" max="100" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Default Grade Type</label>
            <select v-model="settings.default_grade_type" class="form-select">
              <option value="percentage">Percentage</option>
              <option value="grade">Grade</option>
              <option value="gpa">GPA</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Max Students per Class</label>
            <input v-model="settings.max_students_per_class" type="number" class="form-input" />
          </div>
        </div>
      </div>

      <!-- Notifications -->
      <div v-if="activeTab === 'notifications'" class="card">
        <h2 class="section-title mb-4">Notifications & Misc</h2>
        <div class="settings-toggles">
          <div v-for="toggle in toggleSettings" :key="toggle.key" class="toggle-row">
            <div>
              <div class="toggle-label">{{ toggle.label }}</div>
              <div class="toggle-desc text-sm text-gray">{{ toggle.desc }}</div>
            </div>
            <label class="toggle">
              <input type="checkbox" v-model="settings[toggle.key as keyof typeof settings]" />
              <span class="toggle-slider"></span>
            </label>
          </div>
        </div>
      </div>

      <!-- Email Configuration -->
      <div v-if="activeTab === 'email'" class="card">
        <h2 class="section-title mb-4">Email Configuration (SMTP)</h2>
        <div class="config-info">
          <span class="config-info-icon">ℹ</span>
          Configure your SMTP server details for sending automated emails (notifications, fee reminders, report cards, etc.)
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">SMTP Host</label>
            <input v-model="settings.smtp_host" class="form-input" placeholder="smtp.gmail.com" />
          </div>
          <div class="form-group">
            <label class="form-label">SMTP Port</label>
            <input v-model="settings.smtp_port" type="number" class="form-input" placeholder="587" />
          </div>
          <div class="form-group">
            <label class="form-label">SMTP Encryption</label>
            <select v-model="settings.smtp_encryption" class="form-select">
              <option value="">None</option>
              <option value="tls">TLS</option>
              <option value="ssl">SSL</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Username</label>
            <input v-model="settings.smtp_username" class="form-input" placeholder="your@email.com" />
          </div>
          <div class="form-group">
            <label class="form-label">Password</label>
            <input v-model="settings.smtp_password" type="password" class="form-input" placeholder="App password" autocomplete="new-password" />
          </div>
          <div class="form-group">
            <label class="form-label">From Name</label>
            <input v-model="settings.smtp_from_name" class="form-input" placeholder="School Name" />
          </div>
          <div class="form-group">
            <label class="form-label">From Email</label>
            <input v-model="settings.smtp_from_email" type="email" class="form-input" placeholder="noreply@school.edu" />
          </div>
        </div>
        <div style="margin-top:1rem;">
          <button class="btn btn-secondary" @click="testEmail" :disabled="testingEmail">
            {{ testingEmail ? 'Sending...' : 'Send Test Email' }}
          </button>
          <span v-if="testEmailResult" class="test-result" :class="testEmailOk ? 'test-ok' : 'test-fail'">
            {{ testEmailResult }}
          </span>
        </div>
      </div>

      <!-- SMS Gateway -->
      <div v-if="activeTab === 'sms'" class="card">
        <h2 class="section-title mb-4">SMS Gateway</h2>
        <div class="config-info">
          <span class="config-info-icon">ℹ</span>
          Configure an SMS provider to send attendance alerts, fee reminders, and urgent notices to parents.
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">SMS Provider</label>
            <select v-model="settings.sms_provider" class="form-select">
              <option value="">Select provider</option>
              <option value="twilio">Twilio</option>
              <option value="msg91">MSG91</option>
              <option value="textlocal">Textlocal</option>
              <option value="fast2sms">Fast2SMS</option>
              <option value="custom">Custom / Other</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">API Key / Auth Token</label>
            <input v-model="settings.sms_api_key" class="form-input" placeholder="API key or auth token" />
          </div>
          <div class="form-group" v-if="settings.sms_provider === 'twilio'">
            <label class="form-label">Account SID (Twilio)</label>
            <input v-model="settings.sms_account_sid" class="form-input" placeholder="ACxxxxxxxxxxxxxxxx" />
          </div>
          <div class="form-group">
            <label class="form-label">Sender ID / From Number</label>
            <input v-model="settings.sms_sender_id" class="form-input" placeholder="SCHOOL or +1234567890" />
          </div>
          <div class="form-group" v-if="settings.sms_provider === 'custom'">
            <label class="form-label">Custom API Endpoint</label>
            <input v-model="settings.sms_api_url" class="form-input" placeholder="https://api.example.com/send" />
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">DLT Template ID (India — required for transactional SMS)</label>
            <input v-model="settings.sms_dlt_template_id" class="form-input" placeholder="DLT registered template ID" />
          </div>
        </div>
        <div style="margin-top:1rem;">
          <button class="btn btn-secondary" @click="testSms" :disabled="testingSms">
            {{ testingSms ? 'Sending...' : 'Send Test SMS' }}
          </button>
          <span v-if="testSmsResult" class="test-result" :class="testSmsOk ? 'test-ok' : 'test-fail'">
            {{ testSmsResult }}
          </span>
        </div>
      </div>

      <!-- Payment Gateway -->
      <div v-if="activeTab === 'payment'" class="card">
        <h2 class="section-title mb-4">Payment Gateway</h2>
        <div class="config-info">
          <span class="config-info-icon">ℹ</span>
          Configure payment gateway credentials for online fee collection. Only one gateway should be active at a time.
        </div>

        <!-- Gateway selector -->
        <div class="gw-selector">
          <label
            v-for="gw in ['razorpay', 'stripe', 'payumoney', 'ccavenue']"
            :key="gw"
            class="gw-option"
            :class="{ selected: settings.payment_gateway === gw }"
            @click="settings.payment_gateway = gw"
          >
            <input type="radio" v-model="settings.payment_gateway" :value="gw" style="display:none;" />
            <span class="gw-name">{{ gwLabel(gw) }}</span>
          </label>
        </div>

        <!-- Razorpay -->
        <div v-if="settings.payment_gateway === 'razorpay'" class="form-grid" style="margin-top:1.5rem;">
          <div class="form-group">
            <label class="form-label">Razorpay Key ID</label>
            <input v-model="settings.razorpay_key_id" class="form-input" placeholder="rzp_live_xxxxxxxx" />
          </div>
          <div class="form-group">
            <label class="form-label">Razorpay Key Secret</label>
            <input v-model="settings.razorpay_key_secret" type="password" class="form-input" placeholder="Secret key" autocomplete="new-password" />
          </div>
          <div class="form-group">
            <label class="form-label">Webhook Secret</label>
            <input v-model="settings.razorpay_webhook_secret" class="form-input" placeholder="Webhook secret" />
          </div>
          <div class="form-group">
            <label class="form-label">Mode</label>
            <select v-model="settings.razorpay_mode" class="form-select">
              <option value="test">Test</option>
              <option value="live">Live</option>
            </select>
          </div>
        </div>

        <!-- Stripe -->
        <div v-if="settings.payment_gateway === 'stripe'" class="form-grid" style="margin-top:1.5rem;">
          <div class="form-group">
            <label class="form-label">Stripe Publishable Key</label>
            <input v-model="settings.stripe_publishable_key" class="form-input" placeholder="pk_live_xxxxxxxx" />
          </div>
          <div class="form-group">
            <label class="form-label">Stripe Secret Key</label>
            <input v-model="settings.stripe_secret_key" type="password" class="form-input" placeholder="sk_live_xxxxxxxx" autocomplete="new-password" />
          </div>
          <div class="form-group">
            <label class="form-label">Webhook Secret (signing secret)</label>
            <input v-model="settings.stripe_webhook_secret" class="form-input" placeholder="whsec_xxxxxxxx" />
          </div>
          <div class="form-group">
            <label class="form-label">Mode</label>
            <select v-model="settings.stripe_mode" class="form-select">
              <option value="test">Test</option>
              <option value="live">Live</option>
            </select>
          </div>
        </div>

        <!-- PayU -->
        <div v-if="settings.payment_gateway === 'payumoney'" class="form-grid" style="margin-top:1.5rem;">
          <div class="form-group">
            <label class="form-label">PayU Merchant Key</label>
            <input v-model="settings.payu_merchant_key" class="form-input" placeholder="Merchant Key" />
          </div>
          <div class="form-group">
            <label class="form-label">PayU Merchant Salt</label>
            <input v-model="settings.payu_merchant_salt" type="password" class="form-input" placeholder="Merchant Salt" autocomplete="new-password" />
          </div>
          <div class="form-group">
            <label class="form-label">Mode</label>
            <select v-model="settings.payu_mode" class="form-select">
              <option value="test">Test</option>
              <option value="live">Live</option>
            </select>
          </div>
        </div>

        <!-- CCAvenue -->
        <div v-if="settings.payment_gateway === 'ccavenue'" class="form-grid" style="margin-top:1.5rem;">
          <div class="form-group">
            <label class="form-label">Merchant ID</label>
            <input v-model="settings.ccavenue_merchant_id" class="form-input" placeholder="Merchant ID" />
          </div>
          <div class="form-group">
            <label class="form-label">Access Code</label>
            <input v-model="settings.ccavenue_access_code" class="form-input" placeholder="Access Code" />
          </div>
          <div class="form-group">
            <label class="form-label">Working Key</label>
            <input v-model="settings.ccavenue_working_key" type="password" class="form-input" placeholder="Working Key" autocomplete="new-password" />
          </div>
          <div class="form-group">
            <label class="form-label">Mode</label>
            <select v-model="settings.ccavenue_mode" class="form-select">
              <option value="test">Test</option>
              <option value="live">Live</option>
            </select>
          </div>
        </div>
      </div>

    </div>

    <div v-if="saveError" class="error-alert mt-4">{{ saveError }}</div>
    <div v-if="saveSuccess" class="success-alert mt-4">Settings saved successfully!</div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { settingsService } from '@/services/api'

const loading = ref(true)
const saving = ref(false)
const saveError = ref('')
const saveSuccess = ref(false)
const activeTab = ref('school')
const testingEmail = ref(false)
const testEmailResult = ref('')
const testEmailOk = ref(false)
const testingSms = ref(false)
const testSmsResult = ref('')
const testSmsOk = ref(false)

const tabs = [
  { key: 'school', label: 'School Info' },
  { key: 'academic', label: 'Academic' },
  { key: 'notifications', label: 'Notifications' },
  { key: 'email', label: 'Email Config' },
  { key: 'sms', label: 'SMS Gateway' },
  { key: 'payment', label: 'Payment Gateway' },
]

const settings = ref<Record<string, any>>({
  school_name: '', school_short_name: '', school_phone: '', school_email: '',
  school_address: '', school_city: '', school_country: '', school_website: '',
  school_registration_number: '', academic_year_start_month: '1',
  attendance_required_percentage: '75', default_grade_type: 'percentage',
  max_students_per_class: '40', enable_sms_notifications: false,
  enable_email_notifications: true, enable_parent_portal: true,
  enable_student_portal: true,
  // Email
  smtp_host: '', smtp_port: '587', smtp_encryption: 'tls',
  smtp_username: '', smtp_password: '', smtp_from_name: '', smtp_from_email: '',
  // SMS
  sms_provider: '', sms_api_key: '', sms_sender_id: '',
  sms_account_sid: '', sms_api_url: '', sms_dlt_template_id: '',
  // Payment
  payment_gateway: 'razorpay',
  razorpay_key_id: '', razorpay_key_secret: '', razorpay_webhook_secret: '', razorpay_mode: 'test',
  stripe_publishable_key: '', stripe_secret_key: '', stripe_webhook_secret: '', stripe_mode: 'test',
  payu_merchant_key: '', payu_merchant_salt: '', payu_mode: 'test',
  ccavenue_merchant_id: '', ccavenue_access_code: '', ccavenue_working_key: '', ccavenue_mode: 'test',
})

const months = [
  { value: '1', label: 'January' }, { value: '2', label: 'February' },
  { value: '3', label: 'March' }, { value: '4', label: 'April' },
  { value: '5', label: 'May' }, { value: '6', label: 'June' },
  { value: '7', label: 'July' }, { value: '8', label: 'August' },
  { value: '9', label: 'September' }, { value: '10', label: 'October' },
  { value: '11', label: 'November' }, { value: '12', label: 'December' }
]

const toggleSettings = [
  { key: 'enable_sms_notifications', label: 'SMS Notifications', desc: 'Send SMS alerts for attendance, fees, and events' },
  { key: 'enable_email_notifications', label: 'Email Notifications', desc: 'Send email alerts to parents and teachers' },
  { key: 'enable_parent_portal', label: 'Parent Portal', desc: 'Allow parents to log in and view student info' },
  { key: 'enable_student_portal', label: 'Student Portal', desc: 'Allow students to log in and view their records' },
]

function gwLabel(key: string) {
  const map: Record<string, string> = { razorpay: 'Razorpay', stripe: 'Stripe', payumoney: 'PayU Money', ccavenue: 'CCAvenue' }
  return map[key] ?? key
}

async function loadSettings() {
  loading.value = true
  try {
    const res = await settingsService.getAll()
    const data: any[] = res.data.data ?? []
    data.forEach(s => { settings.value[s.key] = s.value })
  } finally {
    loading.value = false
  }
}

async function saveSettings() {
  saving.value = true
  saveError.value = ''
  saveSuccess.value = false
  try {
    await settingsService.update(settings.value)
    saveSuccess.value = true
    setTimeout(() => saveSuccess.value = false, 3000)
  } catch (e: any) {
    saveError.value = e?.response?.data?.message ?? 'Failed to save settings'
  } finally {
    saving.value = false
  }
}

async function testEmail() {
  testingEmail.value = true
  testEmailResult.value = ''
  try {
    await settingsService.update({ _test_email: true, smtp_from_email: settings.value.smtp_from_email })
    testEmailOk.value = true
    testEmailResult.value = 'Test email sent!'
  } catch {
    testEmailOk.value = false
    testEmailResult.value = 'Failed to send test email. Check SMTP settings.'
  } finally {
    testingEmail.value = false
  }
}

async function testSms() {
  testingSms.value = true
  testSmsResult.value = ''
  try {
    await settingsService.update({ _test_sms: true })
    testSmsOk.value = true
    testSmsResult.value = 'Test SMS queued!'
  } catch {
    testSmsOk.value = false
    testSmsResult.value = 'Failed. Check SMS gateway settings.'
  } finally {
    testingSms.value = false
  }
}

onMounted(loadSettings)
</script>

<style scoped>
.settings-tabs {
  display: flex;
  gap: 0.25rem;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
}

.settings-tab {
  padding: 0.5rem 1rem;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  font-size: 0.875rem;
  font-weight: 500;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s;
}

.settings-tab:hover { border-color: #4f46e5; color: #4f46e5; }
.settings-tab.active { background: #4f46e5; color: white; border-color: #4f46e5; }

.settings-layout { display: flex; flex-direction: column; gap: 1.5rem; }
.loading-center { display: flex; justify-content: center; padding: 4rem; }
.section-title { font-size: 1rem; font-weight: 600; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }

.config-info {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  font-size: 0.875rem;
  color: #1d4ed8;
  margin-bottom: 1.25rem;
  display: flex;
  gap: 0.5rem;
  align-items: flex-start;
}
.config-info-icon { font-weight: 700; flex-shrink: 0; }

/* Gateway selector */
.gw-selector {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.5rem;
}
.gw-option {
  padding: 0.5rem 1.25rem;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.15s;
  font-size: 0.875rem;
  font-weight: 500;
  color: #64748b;
}
.gw-option:hover { border-color: #4f46e5; color: #4f46e5; }
.gw-option.selected { border-color: #4f46e5; background: #ede9fe; color: #4f46e5; }
.gw-name { pointer-events: none; }

/* Test buttons */
.test-result { margin-left: 0.75rem; font-size: 0.875rem; }
.test-ok { color: #15803d; }
.test-fail { color: #dc2626; }

/* Toggles */
.settings-toggles { display: flex; flex-direction: column; gap: 0; }
.toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 1rem 0; border-bottom: 1px solid #f1f5f9; }
.toggle-row:last-child { border-bottom: none; }
.toggle-label { font-weight: 500; font-size: 0.875rem; }

.toggle { position: relative; display: inline-block; width: 44px; height: 24px; }
.toggle input { opacity: 0; width: 0; height: 0; }
.toggle-slider { position: absolute; inset: 0; background: #cbd5e1; border-radius: 12px; cursor: pointer; transition: 0.25s; }
.toggle-slider::before { content: ''; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: white; border-radius: 50%; transition: 0.25s; }
.toggle input:checked + .toggle-slider { background: #4f46e5; }
.toggle input:checked + .toggle-slider::before { transform: translateX(20px); }

.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
.success-alert { background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }

/* Dark mode */
body.dark .settings-tab { background: #1e293b; border-color: #334155; color: #94a3b8; }
body.dark .settings-tab.active { background: #4f46e5; color: white; }
body.dark .settings-tab:hover:not(.active) { border-color: #4f46e5; color: #818cf8; }
body.dark .config-info { background: #1e293b; border-color: #1d4ed8; color: #93c5fd; }
body.dark .gw-option { background: #1e293b; border-color: #334155; color: #94a3b8; }
body.dark .gw-option.selected { background: #312e81; border-color: #4f46e5; color: #a5b4fc; }
body.dark .toggle-row { border-color: #1e293b; }
</style>
