import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useAppStore = defineStore('app', () => {
  const sidebarOpen = ref(true)
  const darkMode = ref(localStorage.getItem('darkMode') === 'true')
  const loading = ref(false)

  const sidebarClass = computed(() =>
    sidebarOpen.value ? 'w-64' : 'w-16'
  )

  function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value
  }

  function toggleDarkMode() {
    darkMode.value = !darkMode.value
    localStorage.setItem('darkMode', String(darkMode.value))
    document.documentElement.classList.toggle('dark', darkMode.value)
  }

  function setLoading(val: boolean) {
    loading.value = val
  }

  if (darkMode.value) {
    document.documentElement.classList.add('dark')
  }

  return { sidebarOpen, darkMode, loading, sidebarClass, toggleSidebar, toggleDarkMode, setLoading }
})
