<template>
  <div class="app-shell" :class="{ 'sidebar-collapsed': !sidebarOpen }">
    <aside class="sidebar teacher-sidebar">
      <div class="sidebar-brand">
        <div class="brand-logo" style="background:#2563eb;">
          <svg viewBox="0 0 24 24" fill="white" width="26" height="26">
            <path d="M12 3L1 9l4 2.18v6L12 21l7-3.82v-6l2-1.09V17h2V9L12 3z"/>
          </svg>
        </div>
        <div class="brand-text" v-show="sidebarOpen">
          <div class="brand-name">Teacher Portal</div>
          <div class="brand-tagline">{{ authStore.user?.name }}</div>
        </div>
        <button class="sidebar-toggle" @click="sidebarOpen = !sidebarOpen">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>

      <nav class="sidebar-nav">
        <div v-for="group in navigation" :key="group.label">
          <div class="sidebar-group-label" v-show="sidebarOpen">{{ group.label }}</div>
          <RouterLink
            v-for="item in group.items" :key="item.to" :to="item.to"
            class="sidebar-nav-item"
            :class="{ active: $route.path === item.to || $route.path.startsWith(item.to + '/') }"
            :title="!sidebarOpen ? item.label : ''"
          >
            <component :is="item.icon" class="sidebar-nav-icon" />
            <span v-show="sidebarOpen">{{ item.label }}</span>
          </RouterLink>
        </div>
      </nav>
    </aside>

    <div class="main-content">
      <header class="topbar">
        <div class="topbar-left">
          <nav class="breadcrumb">
            <span class="breadcrumb-home" style="color:#2563eb;">Teacher</span>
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
          <div class="user-menu" @click="userMenuOpen = !userMenuOpen" ref="userMenuRef" style="position:relative;">
            <div class="user-avatar" style="background:#2563eb;">{{ initials }}</div>
            <div class="user-info" v-show="sidebarOpen">
              <div class="user-name">{{ authStore.user?.name }}</div>
              <div class="user-role">Teacher</div>
            </div>
            <div class="user-dropdown" v-if="userMenuOpen">
              <RouterLink to="/profile" class="dropdown-item">Profile</RouterLink>
              <button class="dropdown-item text-danger" @click="handleLogout">Logout</button>
            </div>
          </div>
        </div>
      </header>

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
import {
  HomeIcon, UserGroupIcon, ClipboardDocumentListIcon,
  CalendarIcon, PencilSquareIcon, ChartBarIcon,
  ClipboardDocumentCheckIcon, Cog6ToothIcon,
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const appStore = useAppStore()
const router = useRouter()
const sidebarOpen = ref(true)
const userMenuOpen = ref(false)
const userMenuRef = ref<HTMLElement>()

const initials = computed(() => {
  const n = authStore.user?.name ?? ''
  return n.split(' ').map((x: string) => x[0]).slice(0, 2).join('').toUpperCase()
})

const navigation = [
  {
    label: 'Overview',
    items: [
      { to: '/teacher-portal/dashboard', label: 'Dashboard', icon: HomeIcon },
    ],
  },
  {
    label: 'My Classes',
    items: [
      { to: '/teacher-portal/students', label: 'My Students', icon: UserGroupIcon },
      { to: '/teacher-portal/timetable', label: 'My Timetable', icon: CalendarIcon },
      { to: '/teacher-portal/attendance', label: 'Mark Attendance', icon: ClipboardDocumentListIcon },
    ],
  },
  {
    label: 'Academic',
    items: [
      { to: '/teacher-portal/homework', label: 'Homework', icon: PencilSquareIcon },
      { to: '/teacher-portal/marks', label: 'Exam Marks', icon: ChartBarIcon },
    ],
  },
  {
    label: 'Self Service',
    items: [
      { to: '/teacher-portal/leave', label: 'Leave', icon: ClipboardDocumentCheckIcon },
      { to: '/profile', label: 'Profile', icon: Cog6ToothIcon },
    ],
  },
]

async function handleLogout() {
  authStore.logout()
  await router.push('/login')
}

function handleClickOutside(e: MouseEvent) {
  if (userMenuRef.value && !userMenuRef.value.contains(e.target as Node)) {
    userMenuOpen.value = false
  }
}

onMounted(() => document.addEventListener('click', handleClickOutside))
onUnmounted(() => document.removeEventListener('click', handleClickOutside))
</script>

<style scoped>
.app-shell { display: flex; min-height: 100vh; }

.sidebar {
  width: 240px; min-height: 100vh; background: #1e293b;
  display: flex; flex-direction: column; position: fixed;
  left: 0; top: 0; bottom: 0; overflow-y: auto; overflow-x: hidden;
  z-index: 100; transition: width 0.25s ease;
}
.app-shell.sidebar-collapsed .sidebar { width: 60px; }

.sidebar-brand {
  display: flex; align-items: center; gap: 0.75rem;
  padding: 1rem; border-bottom: 1px solid rgba(255,255,255,0.07);
}
.brand-logo { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.brand-name { font-weight: 700; font-size: 0.9rem; color: white; }
.brand-tagline { font-size: 0.7rem; color: #64748b; }
.sidebar-toggle { margin-left: auto; background: none; border: none; color: #64748b; cursor: pointer; padding: 0.25rem; border-radius: 6px; flex-shrink: 0; }
.sidebar-toggle:hover { color: white; background: rgba(255,255,255,0.1); }
.sidebar-nav { padding: 0.75rem; flex: 1; }

.main-content { flex: 1; margin-left: 240px; display: flex; flex-direction: column; min-height: 100vh; transition: margin-left 0.25s ease; }
.app-shell.sidebar-collapsed .main-content { margin-left: 60px; }

.topbar {
  height: 60px; background: white; border-bottom: 1px solid #e2e8f0;
  display: flex; align-items: center; justify-content: space-between;
  padding: 0 1.5rem; position: sticky; top: 0; z-index: 50;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.breadcrumb { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; }
.breadcrumb-sep { color: #cbd5e1; }
.breadcrumb-current { font-weight: 600; color: #1e293b; }
.topbar-right { display: flex; align-items: center; gap: 0.75rem; }

.icon-btn { background: none; border: none; cursor: pointer; color: #64748b; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 8px; transition: background 0.15s; }
.icon-btn:hover { background: #f1f5f9; color: #1e293b; }

.user-menu { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; padding: 0.375rem 0.5rem; border-radius: 8px; }
.user-menu:hover { background: #f1f5f9; }
.user-avatar { width: 32px; height: 32px; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.8rem; flex-shrink: 0; }
.user-name { font-weight: 600; font-size: 0.8rem; }
.user-role { font-size: 0.7rem; color: #64748b; }
.user-dropdown { position: absolute; right: 0; top: calc(100% + 0.5rem); background: white; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.375rem; min-width: 150px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); z-index: 200; }
.dropdown-item { display: block; padding: 0.5rem 0.75rem; border-radius: 6px; font-size: 0.875rem; color: #374151; text-decoration: none; border: none; background: none; width: 100%; text-align: left; cursor: pointer; transition: background 0.15s; }
.dropdown-item:hover { background: #f8fafc; }
.text-danger { color: #ef4444 !important; }

.page-content { flex: 1; padding: 1.5rem; background: #f8fafc; }

.page-enter-active, .page-leave-active { transition: opacity 0.2s, transform 0.2s; }
.page-enter-from { opacity: 0; transform: translateY(8px); }
.page-leave-to { opacity: 0; transform: translateY(-8px); }

body.dark .topbar { background: #0f172a; border-color: #1e293b; }
body.dark .breadcrumb-current { color: #f1f5f9; }
body.dark .page-content { background: #0f172a; }
body.dark .user-dropdown { background: #1e293b; border-color: #334155; }
body.dark .dropdown-item { color: #cbd5e1; }
body.dark .dropdown-item:hover { background: #334155; }
body.dark .icon-btn { color: #94a3b8; }
body.dark .icon-btn:hover { background: #334155; color: #e2e8f0; }
</style>
