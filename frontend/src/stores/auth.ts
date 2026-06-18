import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authService } from '@/services/api'
import type { User } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(localStorage.getItem('auth_token'))

  const isAuthenticated = computed(() => !!token.value && !!user.value)
  const userRoles = computed(() => user.value?.roles ?? [])
  const userPermissions = computed(() => user.value?.permissions ?? [])

  function hasPermission(permission: string): boolean {
    return userPermissions.value.includes(permission)
  }

  function hasRole(role: string): boolean {
    return userRoles.value.includes(role)
  }

  async function login(email: string, password: string) {
    const response = await authService.login({ email, password })
    const { data } = response.data

    if (data?.token) {
      token.value = data.token
      localStorage.setItem('auth_token', data.token)
      user.value = data.user as User
    }

    return response.data
  }

  async function fetchUser() {
    try {
      const response = await authService.me()
      user.value = response.data.data as User
    } catch {
      logout()
    }
  }

  function logout() {
    user.value = null
    token.value = null
    localStorage.removeItem('auth_token')
  }

  return {
    user,
    token,
    isAuthenticated,
    userRoles,
    userPermissions,
    hasPermission,
    hasRole,
    login,
    fetchUser,
    logout,
  }
})
