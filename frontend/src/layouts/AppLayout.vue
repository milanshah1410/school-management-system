<template>
  <div class="app-shell" :class="{ 'sidebar-collapsed': !appStore.sidebarOpen }">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-brand">
        <div class="brand-logo">
          <svg viewBox="0 0 24 24" fill="white" width="28" height="28">
            <path d="M12 3L1 9l4 2.18v6L12 21l7-3.82v-6l2-1.09V17h2V9L12 3zm6.82 6L12 12.72 5.18 9 12 5.28 18.82 9zM17 15.99l-5 2.73-5-2.73v-3.72L12 15l5-2.73v3.72z"/>
          </svg>
        </div>
        <div class="brand-text" v-show="appStore.sidebarOpen">
          <div class="brand-name">School MS</div>
          <div class="brand-tagline">Management System</div>
        </div>
        <button class="sidebar-toggle" @click="appStore.toggleSidebar">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>

      <nav class="sidebar-nav">
        <div v-for="group in navigation" :key="group.label">
          <div class="sidebar-group-label" v-show="appStore.sidebarOpen">{{ group.label }}</div>
          <RouterLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            class="sidebar-nav-item"
            :class="{ active: $route.path.startsWith(item.to) && item.to !== '/' }"
            :title="!appStore.sidebarOpen ? item.label : ''"
          >
            <component :is="item.icon" class="sidebar-nav-icon" />
            <span v-show="appStore.sidebarOpen">{{ item.label }}</span>
          </RouterLink>
        </div>
      </nav>
    </aside>

    <!-- Main content -->
    <div class="main-content">
      <!-- Topbar -->
      <header class="topbar">
        <div class="topbar-left">
          <nav class="breadcrumb">
            <span class="breadcrumb-home">Home</span>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-current">{{ $route.meta.title }}</span>
          </nav>
        </div>
        <div class="topbar-right">
          <button class="icon-btn" @click="appStore.toggleDarkMode" title="Toggle dark mode">
            <svg v-if="!appStore.darkMode" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
              <circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
            </svg>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
              <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
            </svg>
          </button>

          <RouterLink to="/notification-center" class="icon-btn notif-btn" title="Notifications">
            <BellIcon style="width:20px;height:20px;" />
            <span v-if="unreadCount > 0" class="notif-badge">{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
          </RouterLink>

          <div class="user-menu" @click="toggleUserMenu" ref="userMenuRef">
            <div class="user-avatar">{{ userInitials }}</div>
            <div class="user-info" v-show="appStore.sidebarOpen">
              <div class="user-name">{{ authStore.user?.name }}</div>
              <div class="user-role">{{ userRole }}</div>
            </div>
            <div class="user-dropdown" v-if="userMenuOpen">
              <RouterLink to="/profile" class="dropdown-item">Profile</RouterLink>
              <button class="dropdown-item text-danger" @click="handleLogout">Logout</button>
            </div>
          </div>
        </div>
      </header>

      <!-- Page content -->
      <main class="page-content">
        <RouterView v-slot="{ Component }">
          <Transition name="page" mode="out-in">
            <component :is="Component" />
          </Transition>
        </RouterView>
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { RouterView, RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import { notificationService } from '@/services/api'
import {
  HomeIcon, UserGroupIcon, AcademicCapIcon, BookOpenIcon,
  ClipboardDocumentListIcon, CalendarIcon, BanknotesIcon,
  TruckIcon, BuildingLibraryIcon, BellIcon, Cog6ToothIcon,
  ChartBarIcon, UsersIcon, TableCellsIcon, SparklesIcon,
  ClipboardDocumentCheckIcon, PencilSquareIcon, BuildingOffice2Icon,
  CurrencyRupeeIcon, CalculatorIcon, PresentationChartBarIcon,
  DocumentTextIcon, CubeIcon, ShieldCheckIcon, ClockIcon,
  IdentificationIcon, ChatBubbleLeftRightIcon, FolderIcon,
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const appStore = useAppStore()
const router = useRouter()
const userMenuOpen = ref(false)
const userMenuRef = ref<HTMLElement>()
const unreadCount = ref(0)

async function fetchUnreadCount() {
  try {
    const res = await notificationService.getUnreadCount()
    unreadCount.value = res.data.data?.count ?? 0
  } catch {}
}

let unreadTimer: ReturnType<typeof setInterval> | null = null

const userInitials = computed(() => {
  const name = authStore.user?.name ?? ''
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
})

const userRole = computed(() => {
  const roles = authStore.userRoles
  return roles.length > 0 ? roles[0].replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) : ''
})

const navigation = [
  {
    label: 'Overview',
    items: [
      { to: '/dashboard', label: 'Dashboard', icon: HomeIcon },
    ],
  },
  {
    label: 'Academic',
    items: [
      { to: '/academic-years', label: 'Academic Years', icon: CalendarIcon },
      { to: '/classes', label: 'Classes', icon: AcademicCapIcon },
      { to: '/subjects', label: 'Subjects', icon: BookOpenIcon },
    ],
  },
  {
    label: 'People',
    items: [
      { to: '/students', label: 'Students', icon: UserGroupIcon },
      { to: '/teachers', label: 'Teachers', icon: UsersIcon },
      { to: '/staff', label: 'Staff', icon: UsersIcon },
      { to: '/parents', label: 'Parents', icon: UsersIcon },
    ],
  },
  {
    label: 'Learning',
    items: [
      { to: '/attendance', label: 'Attendance', icon: ClipboardDocumentListIcon },
      { to: '/timetable', label: 'Timetable', icon: TableCellsIcon },
      { to: '/examinations', label: 'Examinations', icon: ChartBarIcon },
      { to: '/homework', label: 'Homework', icon: PencilSquareIcon },
    ],
  },
  {
    label: 'Finance',
    items: [
      { to: '/fees', label: 'Fees', icon: BanknotesIcon },
      { to: '/payroll', label: 'Payroll', icon: CurrencyRupeeIcon },
      { to: '/accounting', label: 'Accounting', icon: CalculatorIcon },
    ],
  },
  {
    label: 'Operations',
    items: [
      { to: '/transport', label: 'Transport', icon: TruckIcon },
      { to: '/library', label: 'Library', icon: BuildingLibraryIcon },
      { to: '/hostel', label: 'Hostel', icon: BuildingOffice2Icon },
      { to: '/inventory', label: 'Inventory', icon: CubeIcon },
      { to: '/leave', label: 'Leave', icon: ClipboardDocumentCheckIcon },
    ],
  },
  {
    label: 'Communications',
    items: [
      { to: '/notices', label: 'Notices', icon: BellIcon },
      { to: '/events', label: 'Events & Calendar', icon: SparklesIcon },
      { to: '/notification-center', label: 'Notifications', icon: BellIcon },
      { to: '/communication', label: 'Messaging', icon: ChatBubbleLeftRightIcon },
    ],
  },
  {
    label: 'Documents',
    items: [
      { to: '/certificates', label: 'Certificates', icon: DocumentTextIcon },
      { to: '/id-cards', label: 'ID Cards', icon: IdentificationIcon },
      { to: '/documents', label: 'Documents', icon: FolderIcon },
    ],
  },
  {
    label: 'Reports & System',
    items: [
      { to: '/reports', label: 'Reports', icon: PresentationChartBarIcon },
      { to: '/rbac', label: 'Roles & Permissions', icon: ShieldCheckIcon },
      { to: '/audit-logs', label: 'Audit Logs', icon: ClockIcon },
      { to: '/settings', label: 'Settings', icon: Cog6ToothIcon },
    ],
  },
]

function toggleUserMenu() {
  userMenuOpen.value = !userMenuOpen.value
}

async function handleLogout() {
  authStore.logout()
  await router.push('/login')
}

function handleClickOutside(e: MouseEvent) {
  if (userMenuRef.value && !userMenuRef.value.contains(e.target as Node)) {
    userMenuOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  fetchUnreadCount()
  unreadTimer = setInterval(fetchUnreadCount, 60000)
})
onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  if (unreadTimer) clearInterval(unreadTimer)
})
</script>

<style scoped>
.app-shell {
  display: flex;
  min-height: 100vh;
}

.sidebar {
  width: 260px;
  min-height: 100vh;
  background: #1e293b;
  display: flex;
  flex-direction: column;
  position: fixed;
  left: 0;
  top: 0;
  bottom: 0;
  overflow-y: auto;
  overflow-x: hidden;
  z-index: 100;
  transition: width 0.25s ease;
}

.app-shell.sidebar-collapsed .sidebar {
  width: 64px;
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1.25rem 1rem;
  border-bottom: 1px solid rgba(255,255,255,0.07);
}

.brand-logo {
  width: 40px;
  height: 40px;
  background: #4f46e5;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.brand-name {
  font-weight: 700;
  font-size: 1rem;
  color: white;
}

.brand-tagline {
  font-size: 0.7rem;
  color: #64748b;
}

.sidebar-toggle {
  margin-left: auto;
  background: none;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 0.25rem;
  border-radius: 6px;
  flex-shrink: 0;
}

.sidebar-toggle:hover {
  color: white;
  background: rgba(255,255,255,0.1);
}

.sidebar-nav {
  padding: 0.75rem;
  flex: 1;
}

.main-content {
  flex: 1;
  margin-left: 260px;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  transition: margin-left 0.25s ease;
}

.app-shell.sidebar-collapsed .main-content {
  margin-left: 64px;
}

.topbar {
  height: 64px;
  background: white;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 1.5rem;
  position: sticky;
  top: 0;
  z-index: 50;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.breadcrumb-home { color: #64748b; }
.breadcrumb-sep { color: #cbd5e1; }
.breadcrumb-current { font-weight: 600; color: #1e293b; }

.topbar-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.icon-btn {
  background: none;
  border: none;
  cursor: pointer;
  color: #64748b;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  transition: background 0.15s;
}

.icon-btn:hover {
  background: #f1f5f9;
  color: #1e293b;
}

.user-menu {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  cursor: pointer;
  padding: 0.375rem 0.75rem;
  border-radius: 8px;
  position: relative;
  transition: background 0.15s;
}

.user-menu:hover {
  background: #f1f5f9;
}

.user-avatar {
  width: 36px;
  height: 36px;
  background: #4f46e5;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  font-size: 0.875rem;
  flex-shrink: 0;
}

.user-name {
  font-weight: 600;
  font-size: 0.875rem;
  white-space: nowrap;
}

.user-role {
  font-size: 0.75rem;
  color: #64748b;
  white-space: nowrap;
}

.user-dropdown {
  position: absolute;
  right: 0;
  top: calc(100% + 0.5rem);
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.375rem;
  min-width: 160px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  z-index: 200;
}

.dropdown-item {
  display: block;
  padding: 0.5rem 0.75rem;
  border-radius: 6px;
  font-size: 0.875rem;
  color: #374151;
  text-decoration: none;
  border: none;
  background: none;
  width: 100%;
  text-align: left;
  cursor: pointer;
  transition: background 0.15s;
}

.dropdown-item:hover {
  background: #f8fafc;
}

.text-danger {
  color: #ef4444 !important;
}

.page-content {
  flex: 1;
  padding: 1.5rem;
  background: #f8fafc;
}

.notif-btn {
  position: relative;
  text-decoration: none;
}

.notif-badge {
  position: absolute;
  top: 2px;
  right: 2px;
  background: #ef4444;
  color: white;
  font-size: 0.6rem;
  font-weight: 700;
  min-width: 16px;
  height: 16px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 3px;
  pointer-events: none;
}

.page-enter-active,
.page-leave-active {
  transition: opacity 0.2s, transform 0.2s;
}

.page-enter-from {
  opacity: 0;
  transform: translateY(8px);
}

.page-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
