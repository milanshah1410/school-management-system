<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Roles & Permissions</h1>
        <p class="page-subtitle">Manage access control and user roles</p>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs-nav" style="margin-bottom: 1.5rem;">
      <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        {{ tab.label }}
      </button>
    </div>

    <!-- Roles Tab -->
    <div v-if="activeTab === 'roles'">
      <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem;">
        <!-- Role list -->
        <div class="card">
          <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3 class="card-title">Roles</h3>
            <button class="btn btn-sm btn-primary" @click="openRoleModal()">+ New</button>
          </div>
          <div class="card-body" style="padding: 0;">
            <div v-if="loading" class="text-center" style="padding: 1.5rem;">Loading...</div>
            <div
              v-for="role in roles"
              :key="role.id"
              class="role-item"
              :class="{ selected: selectedRole?.id === role.id }"
              @click="selectRole(role)"
              style="padding: 0.875rem 1.25rem; cursor: pointer; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;"
            >
              <div>
                <div style="font-weight: 500;">{{ role.name }}</div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ role.users_count }} users · {{ role.permissions?.length ?? 0 }} permissions</div>
              </div>
              <button class="btn btn-sm btn-danger-ghost" @click.stop="deleteRole(role.id)" v-if="role.users_count === 0">✕</button>
            </div>
          </div>
        </div>

        <!-- Permissions for selected role -->
        <div class="card" v-if="selectedRole">
          <div class="card-header">
            <h3 class="card-title">Permissions — {{ selectedRole.name }}</h3>
            <p class="card-subtitle" style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Click groups to toggle all, or individual permissions</p>
          </div>
          <div class="card-body" style="max-height: 60vh; overflow-y: auto;">
            <div v-for="(perms, group) in permissionsGrouped" :key="group" style="margin-bottom: 1.5rem;">
              <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem;">
                <input type="checkbox" :id="'group-' + group" :checked="allGroupChecked(perms)" :indeterminate.prop="someGroupChecked(perms) && !allGroupChecked(perms)" @change="toggleGroup(perms, $event)" />
                <label :for="'group-' + group" style="font-weight: 600; cursor: pointer; text-transform: capitalize;">{{ group }}</label>
              </div>
              <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; padding-left: 1.5rem;">
                <label v-for="perm in perms" :key="perm.id" style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; cursor: pointer; background: var(--bg-secondary); padding: 0.3rem 0.6rem; border-radius: 4px;">
                  <input type="checkbox" :value="perm.name" v-model="selectedPerms" />
                  {{ perm.name.split('.')[1] || perm.name }}
                </label>
              </div>
            </div>
          </div>
          <div class="card-footer" style="padding: 1rem 1.25rem; border-top: 1px solid var(--border); display: flex; justify-content: flex-end;">
            <button class="btn btn-primary" @click="savePermissions" :disabled="saving">{{ saving ? 'Saving...' : 'Save Permissions' }}</button>
          </div>
        </div>

        <div class="card" v-else style="display: flex; align-items: center; justify-content: center;">
          <p style="color: var(--text-muted);">Select a role to manage its permissions</p>
        </div>
      </div>
    </div>

    <!-- Users Tab -->
    <div v-if="activeTab === 'users'">
      <div class="card">
        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; gap: 1rem;">
          <select v-model="userFilters.role" class="form-input" style="width: 160px;" @change="() => loadUsers()">
            <option value="">All Roles</option>
            <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.name }}</option>
          </select>
          <input v-model="userFilters.search" class="form-input" placeholder="Search users..." style="width: 220px;" @input="() => loadUsers()" />
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th>User</th><th>Email</th><th>Current Role</th><th>Assign Role</th></tr>
            </thead>
            <tbody>
              <tr v-if="loadingUsers"><td colspan="4" class="text-center" style="padding: 2rem;">Loading...</td></tr>
              <tr v-else-if="!users.length"><td colspan="4" class="text-center" style="padding: 2rem; color: var(--text-muted);">No users</td></tr>
              <tr v-for="u in users" :key="u.id">
                <td style="font-weight: 500;">{{ u.name }}</td>
                <td>{{ u.email }}</td>
                <td>
                  <span v-for="r in u.roles" :key="r.id" class="badge badge-primary" style="margin-right: 0.3rem;">{{ r.name }}</span>
                  <span v-if="!u.roles?.length" style="color: var(--text-muted);">No role</span>
                </td>
                <td>
                  <div style="display: flex; gap: 0.5rem;">
                    <select class="form-input" style="width: 160px;" :value="u.roles?.[0]?.name || ''" @change="(e) => assignRole(u.id, (e.target as HTMLSelectElement).value)">
                      <option value="">Remove role</option>
                      <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.name }}</option>
                    </select>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" v-if="usersPagination.last_page > 1">
          <button class="btn btn-sm btn-ghost" :disabled="usersPagination.current_page === 1" @click="loadUsers(usersPagination.current_page - 1)">Prev</button>
          <span>Page {{ usersPagination.current_page }} of {{ usersPagination.last_page }}</span>
          <button class="btn btn-sm btn-ghost" :disabled="usersPagination.current_page === usersPagination.last_page" @click="loadUsers(usersPagination.current_page + 1)">Next</button>
        </div>
      </div>
    </div>

    <!-- New Role Modal -->
    <div class="modal-overlay" v-if="showRoleModal" @click.self="showRoleModal = false">
      <div class="modal" style="max-width: 360px;">
        <div class="modal-header">
          <h3>New Role</h3>
          <button class="modal-close" @click="showRoleModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Role Name *</label>
            <input v-model="newRoleName" class="form-input" placeholder="e.g. librarian" @keyup.enter="createRole" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showRoleModal = false">Cancel</button>
          <button class="btn btn-primary" @click="createRole" :disabled="saving">{{ saving ? 'Creating...' : 'Create' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { rbacService } from '@/services/api'

const activeTab = ref('roles')
const tabs = [
  { key: 'roles', label: 'Roles & Permissions' },
  { key: 'users', label: 'User Roles' },
]

const roles = ref<any[]>([])
const permissionsGrouped = ref<any>({})
const users = ref<any[]>([])
const selectedRole = ref<any>(null)
const selectedPerms = ref<string[]>([])
const loading = ref(false)
const loadingUsers = ref(false)
const saving = ref(false)
const showRoleModal = ref(false)
const newRoleName = ref('')
const usersPagination = reactive({ current_page: 1, last_page: 1 })
const userFilters = reactive({ role: '', search: '' })

async function loadRoles() {
  loading.value = true
  try {
    const res = await rbacService.getRoles()
    roles.value = res.data.data
  } finally {
    loading.value = false
  }
}

async function loadPermissions() {
  try {
    const res = await rbacService.getPermissions()
    permissionsGrouped.value = res.data.data
  } catch {}
}

async function loadUsers(page = 1) {
  loadingUsers.value = true
  try {
    const res = await rbacService.getUsers({ ...userFilters, page })
    users.value = res.data.data
    Object.assign(usersPagination, res.data.pagination)
  } finally {
    loadingUsers.value = false
  }
}

function selectRole(role: any) {
  selectedRole.value = role
  selectedPerms.value = role.permissions?.map((p: any) => p.name) ?? []
}

function allGroupChecked(perms: any[]) {
  return perms.every(p => selectedPerms.value.includes(p.name))
}

function someGroupChecked(perms: any[]) {
  return perms.some(p => selectedPerms.value.includes(p.name))
}

function toggleGroup(perms: any[], e: Event) {
  const checked = (e.target as HTMLInputElement).checked
  const names = perms.map(p => p.name)
  if (checked) {
    names.forEach(n => { if (!selectedPerms.value.includes(n)) selectedPerms.value.push(n) })
  } else {
    selectedPerms.value = selectedPerms.value.filter(n => !names.includes(n))
  }
}

async function savePermissions() {
  if (!selectedRole.value) return
  saving.value = true
  try {
    await rbacService.updateRole(selectedRole.value.id, { permissions: selectedPerms.value })
    await loadRoles()
    const updated = roles.value.find(r => r.id === selectedRole.value.id)
    if (updated) selectRole(updated)
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error saving')
  } finally {
    saving.value = false
  }
}

function openRoleModal() {
  newRoleName.value = ''
  showRoleModal.value = true
}

async function createRole() {
  if (!newRoleName.value.trim()) return
  saving.value = true
  try {
    await rbacService.createRole({ name: newRoleName.value })
    showRoleModal.value = false
    await loadRoles()
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error creating role')
  } finally {
    saving.value = false
  }
}

async function deleteRole(id: number) {
  if (!confirm('Delete this role?')) return
  await rbacService.deleteRole(id)
  if (selectedRole.value?.id === id) selectedRole.value = null
  await loadRoles()
}

async function assignRole(userId: number, role: string) {
  try {
    await rbacService.assignRole(userId, role)
    await loadUsers()
  } catch (err: any) {
    alert(err.response?.data?.message || 'Error assigning role')
  }
}

onMounted(() => Promise.all([loadRoles(), loadPermissions(), loadUsers()]))
</script>

<style scoped>
.role-item:hover { background: var(--bg-secondary); }
.role-item.selected { background: var(--primary-light, #eff6ff); border-left: 3px solid var(--primary); }
</style>
