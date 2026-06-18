import axios from 'axios'
import type { ApiResponse } from '@/types'

const api = axios.create({
  baseURL: '/api/v1',
  headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
  withCredentials: true,
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  },
)

export default api

export const authService = {
  login: (credentials: { email: string; password: string }) =>
    api.post<ApiResponse<{ user: unknown; token: string }>>('/auth/login', credentials),
  logout: () => api.post('/auth/logout'),
  me: () => api.get('/auth/me'),
  changePassword: (data: { current_password: string; password: string; password_confirmation: string }) =>
    api.post('/auth/change-password', data),
  updateProfile: (data: unknown) => api.put('/auth/profile', data),
  getLoginHistory: (params?: unknown) => api.get('/auth/login-history', { params }),
}

export const dashboardService = {
  getStats: () => api.get('/dashboard'),
}

export const academicYearService = {
  getAll: () => api.get('/academic-years'),
  getById: (id: number | string) => api.get(`/academic-years/${id}`),
  create: (data: unknown) => api.post('/academic-years', data),
  update: (id: number | string, data: unknown) => api.put(`/academic-years/${id}`, data),
  delete: (id: number | string) => api.delete(`/academic-years/${id}`),
  setCurrent: (id: number | string) => api.patch(`/academic-years/${id}/set-current`),
}

export const classService = {
  getAll: (params?: unknown) => api.get('/classes', { params }),
  getById: (id: number | string) => api.get(`/classes/${id}`),
  create: (data: unknown) => api.post('/classes', data),
  update: (id: number | string, data: unknown) => api.put(`/classes/${id}`, data),
  delete: (id: number | string) => api.delete(`/classes/${id}`),
  getSections: (classId: number | string) => api.get(`/classes/${classId}/sections`),
  addSection: (classId: number | string, data: unknown) => api.post(`/classes/${classId}/sections`, data),
}

export const subjectService = {
  getAll: (params?: unknown) => api.get('/subjects', { params }),
  create: (data: unknown) => api.post('/subjects', data),
  update: (id: number | string, data: unknown) => api.put(`/subjects/${id}`, data),
  delete: (id: number | string) => api.delete(`/subjects/${id}`),
  getGroups: () => api.get('/subject-groups'),
}

export const studentService = {
  getAll: (params?: unknown) => api.get('/students', { params }),
  getById: (id: number | string) => api.get(`/students/${id}`),
  create: (data: unknown) => api.post('/students', data),
  update: (id: number | string, data: unknown) => api.put(`/students/${id}`, data),
  delete: (id: number | string) => api.delete(`/students/${id}`),
  promote: (data: unknown) => api.post('/students/promote', data),
  export: (params?: unknown) => api.get('/students/export', { params, responseType: 'blob' }),
}

export const teacherService = {
  getAll: (params?: unknown) => api.get('/teachers', { params }),
  getById: (id: number | string) => api.get(`/teachers/${id}`),
  create: (data: unknown) => api.post('/teachers', data),
  update: (id: number | string, data: unknown) => api.put(`/teachers/${id}`, data),
  delete: (id: number | string) => api.delete(`/teachers/${id}`),
}

export const attendanceService = {
  getStudentAttendance: (params: unknown) => api.get('/attendance/students', { params }),
  markStudents: (data: unknown) => api.post('/attendance/students', data),
  getMonthlyReport: (params: unknown) => api.get('/attendance/students/monthly-report', { params }),
  markTeacher: (data: unknown) => api.post('/attendance/teachers', data),
  getStaffAttendance: (params: unknown) => api.get('/attendance/staff', { params }),
  markStaff: (data: unknown) => api.post('/attendance/staff', data),
  getStaffMonthlyReport: (params: unknown) => api.get('/attendance/staff/monthly-report', { params }),
}

export const examinationService = {
  getExamTypes: () => api.get('/exam-types'),
  createExamType: (data: unknown) => api.post('/exam-types', data),
  deleteExamType: (id: number | string) => api.delete(`/exam-types/${id}`),
  getExams: (params?: unknown) => api.get('/exams', { params }),
  getAll: (params?: unknown) => api.get('/exams', { params }),
  getById: (id: number | string) => api.get(`/exams/${id}`),
  createExam: (data: unknown) => api.post('/exams', data),
  create: (data: unknown) => api.post('/exams', data),
  updateExam: (id: number | string, data: unknown) => api.put(`/exams/${id}`, data),
  update: (id: number | string, data: unknown) => api.put(`/exams/${id}`, data),
  deleteExam: (id: number | string) => api.delete(`/exams/${id}`),
  addSchedule: (examId: number, data: unknown) => api.post(`/exams/${examId}/schedules`, data),
  enterMarks: (examId: number, data: unknown) => api.post(`/exams/${examId}/marks`, data),
  getStudentResult: (params: unknown) => api.get('/results/student', { params }),
}

export const feeService = {
  getCategories: () => api.get('/fees/categories'),
  createCategory: (data: unknown) => api.post('/fees/categories', data),
  deleteCategory: (id: number | string) => api.delete(`/fees/categories/${id}`),
  getStructures: (params?: unknown) => api.get('/fees/structures', { params }),
  createStructure: (data: unknown) => api.post('/fees/structures', data),
  getStudentFees: (params?: unknown) => api.get('/fees/student-fees', { params }),
  recordPayment: (studentFeeId: number, data: unknown) => api.post(`/fees/student-fees/${studentFeeId}/pay`, data),
  getOutstanding: (params?: unknown) => api.get('/fees/outstanding', { params }),
}

export const noticeService = {
  getAll: (params?: unknown) => api.get('/notices', { params }),
  getById: (id: number | string) => api.get(`/notices/${id}`),
  create: (data: unknown) => api.post('/notices', data),
  update: (id: number | string, data: unknown) => api.put(`/notices/${id}`, data),
  delete: (id: number | string) => api.delete(`/notices/${id}`),
}

export const settingsService = {
  getAll: (group?: string) => api.get('/settings', { params: { group } }),
  update: (settings: Record<string, unknown>, group?: string) =>
    api.put('/settings', { settings, group }),
}

export const timetableService = {
  getPeriods: () => api.get('/timetable/periods'),
  createPeriod: (data: unknown) => api.post('/timetable/periods', data),
  updatePeriod: (id: number | string, data: unknown) => api.put(`/timetable/periods/${id}`, data),
  deletePeriod: (id: number | string) => api.delete(`/timetable/periods/${id}`),
  getByClass: (classId: number | string, params?: unknown) => api.get('/timetable', { params: { class_id: classId, ...params as object } }),
  createEntry: (data: unknown) => api.post('/timetable', data),
  deleteEntry: (id: number | string) => api.delete(`/timetable/${id}`),
}

export const libraryService = {
  getStats: () => api.get('/library/stats'),
  getCategories: () => api.get('/library/categories'),
  createCategory: (data: unknown) => api.post('/library/categories', data),
  deleteCategory: (id: number | string) => api.delete(`/library/categories/${id}`),
  getAuthors: () => api.get('/library/authors'),
  createAuthor: (data: unknown) => api.post('/library/authors', data),
  getBooks: (params?: unknown) => api.get('/library/books', { params }),
  createBook: (data: unknown) => api.post('/library/books', data),
  updateBook: (id: number | string, data: unknown) => api.put(`/library/books/${id}`, data),
  deleteBook: (id: number | string) => api.delete(`/library/books/${id}`),
  getIssues: (params?: unknown) => api.get('/library/issues', { params }),
  issueBook: (data: unknown) => api.post('/library/issues', data),
  returnBook: (issueId: number | string, data?: unknown) => api.post(`/library/issues/${issueId}/return`, data),
}

export const transportService = {
  getStats: () => api.get('/transport/stats'),
  getRoutes: (params?: unknown) => api.get('/transport/routes', { params }),
  createRoute: (data: unknown) => api.post('/transport/routes', data),
  updateRoute: (id: number | string, data: unknown) => api.put(`/transport/routes/${id}`, data),
  deleteRoute: (id: number | string) => api.delete(`/transport/routes/${id}`),
  getVehicles: (params?: unknown) => api.get('/transport/vehicles', { params }),
  createVehicle: (data: unknown) => api.post('/transport/vehicles', data),
  updateVehicle: (id: number | string, data: unknown) => api.put(`/transport/vehicles/${id}`, data),
  deleteVehicle: (id: number | string) => api.delete(`/transport/vehicles/${id}`),
  getDrivers: (params?: unknown) => api.get('/transport/drivers', { params }),
  createDriver: (data: unknown) => api.post('/transport/drivers', data),
  updateDriver: (id: number | string, data: unknown) => api.put(`/transport/drivers/${id}`, data),
  deleteDriver: (id: number | string) => api.delete(`/transport/drivers/${id}`),
  getPickupPoints: (params?: unknown) => api.get('/transport/pickup-points', { params }),
  createPickupPoint: (data: unknown) => api.post('/transport/pickup-points', data),
  updatePickupPoint: (id: number | string, data: unknown) => api.put(`/transport/pickup-points/${id}`, data),
  deletePickupPoint: (id: number | string) => api.delete(`/transport/pickup-points/${id}`),
  getStudentAllocations: (params?: unknown) => api.get('/transport/student-allocations', { params }),
  allocateStudent: (data: unknown) => api.post('/transport/student-allocations', data),
  deallocateStudent: (studentId: number | string) => api.delete(`/transport/student-allocations/${studentId}`),
}

export const eventService = {
  getAll: (params?: unknown) => api.get('/events', { params }),
  create: (data: unknown) => api.post('/events', data),
  update: (id: number | string, data: unknown) => api.put(`/events/${id}`, data),
  delete: (id: number | string) => api.delete(`/events/${id}`),
  getCalendar: (params?: unknown) => api.get('/events/calendar', { params }),
  getHolidays: (params?: unknown) => api.get('/events/holidays', { params }),
  createHoliday: (data: unknown) => api.post('/events/holidays', data),
  deleteHoliday: (id: number | string) => api.delete(`/events/holidays/${id}`),
}

export const leaveService = {
  getStats: () => api.get('/leave/stats'),
  getTypes: () => api.get('/leave/types'),
  createType: (data: unknown) => api.post('/leave/types', data),
  deleteType: (id: number | string) => api.delete(`/leave/types/${id}`),
  getApplications: (params?: unknown) => api.get('/leave/applications', { params }),
  createApplication: (data: unknown) => api.post('/leave/applications', data),
  approve: (id: number | string, data?: unknown) => api.patch(`/leave/applications/${id}/approve`, data),
  reject: (id: number | string, data: unknown) => api.patch(`/leave/applications/${id}/reject`, data),
  deleteApplication: (id: number | string) => api.delete(`/leave/applications/${id}`),
}

export const homeworkService = {
  getStats: () => api.get('/homework/stats'),
  getAll: (params?: unknown) => api.get('/homework', { params }),
  getById: (id: number | string) => api.get(`/homework/${id}`),
  create: (data: unknown) => api.post('/homework', data),
  update: (id: number | string, data: unknown) => api.put(`/homework/${id}`, data),
  delete: (id: number | string) => api.delete(`/homework/${id}`),
  getSubmissions: (id: number | string) => api.get(`/homework/${id}/submissions`),
}

export const reportsService = {
  getAttendance: (params: unknown) => api.get('/reports/attendance', { params }),
  getFeeCollection: (params?: unknown) => api.get('/reports/fee-collection', { params }),
  getExamResults: (params: unknown) => api.get('/reports/exam-results', { params }),
  getStudents: (params?: unknown) => api.get('/reports/students', { params }),
  getTeacherAttendance: (params: unknown) => api.get('/reports/teacher-attendance', { params }),
}

export const hostelService = {
  getStats: () => api.get('/hostel/stats'),
  getAll: (params?: unknown) => api.get('/hostel', { params }),
  create: (data: unknown) => api.post('/hostel', data),
  update: (id: number | string, data: unknown) => api.put(`/hostel/${id}`, data),
  delete: (id: number | string) => api.delete(`/hostel/${id}`),
  getRooms: (params?: unknown) => api.get('/hostel/rooms', { params }),
  createRoom: (data: unknown) => api.post('/hostel/rooms', data),
  updateRoom: (id: number | string, data: unknown) => api.put(`/hostel/rooms/${id}`, data),
  deleteRoom: (id: number | string) => api.delete(`/hostel/rooms/${id}`),
  getAllocations: (params?: unknown) => api.get('/hostel/allocations', { params }),
  allocate: (data: unknown) => api.post('/hostel/allocations', data),
  deallocate: (id: number | string) => api.patch(`/hostel/allocations/${id}/deallocate`),
}

export const payrollService = {
  getStats: () => api.get('/payroll/stats'),
  getStructures: () => api.get('/payroll/structures'),
  createStructure: (data: unknown) => api.post('/payroll/structures', data),
  deleteStructure: (id: number | string) => api.delete(`/payroll/structures/${id}`),
  getAll: (params?: unknown) => api.get('/payroll', { params }),
  generate: (data: unknown) => api.post('/payroll/generate', data),
  approve: (id: number | string) => api.patch(`/payroll/${id}/approve`),
  markPaid: (id: number | string, data: unknown) => api.patch(`/payroll/${id}/mark-paid`, data),
}

export const certificateService = {
  getStats: () => api.get('/certificates/stats'),
  getAll: (params?: unknown) => api.get('/certificates', { params }),
  getById: (id: number | string) => api.get(`/certificates/${id}`),
  create: (data: unknown) => api.post('/certificates', data),
  delete: (id: number | string) => api.delete(`/certificates/${id}`),
}

export const inventoryService = {
  getStats: () => api.get('/inventory/stats'),
  getCategories: () => api.get('/inventory/categories'),
  createCategory: (data: unknown) => api.post('/inventory/categories', data),
  deleteCategory: (id: number | string) => api.delete(`/inventory/categories/${id}`),
  getVendors: (params?: unknown) => api.get('/inventory/vendors', { params }),
  createVendor: (data: unknown) => api.post('/inventory/vendors', data),
  updateVendor: (id: number | string, data: unknown) => api.put(`/inventory/vendors/${id}`, data),
  deleteVendor: (id: number | string) => api.delete(`/inventory/vendors/${id}`),
  getProducts: (params?: unknown) => api.get('/inventory/products', { params }),
  createProduct: (data: unknown) => api.post('/inventory/products', data),
  updateProduct: (id: number | string, data: unknown) => api.put(`/inventory/products/${id}`, data),
  deleteProduct: (id: number | string) => api.delete(`/inventory/products/${id}`),
  getOrders: (params?: unknown) => api.get('/inventory/orders', { params }),
  createOrder: (data: unknown) => api.post('/inventory/orders', data),
  receiveOrder: (id: number | string, data: unknown) => api.post(`/inventory/orders/${id}/receive`, data),
}

export const rbacService = {
  getRoles: () => api.get('/rbac/roles'),
  createRole: (data: unknown) => api.post('/rbac/roles', data),
  updateRole: (id: number | string, data: unknown) => api.put(`/rbac/roles/${id}`, data),
  deleteRole: (id: number | string) => api.delete(`/rbac/roles/${id}`),
  getPermissions: () => api.get('/rbac/permissions'),
  getUsers: (params?: unknown) => api.get('/rbac/users', { params }),
  assignRole: (userId: number | string, role: string) => api.patch(`/rbac/users/${userId}/role`, { role }),
}

export const notificationService = {
  getAll: (params?: unknown) => api.get('/notifications', { params }),
  getUnreadCount: () => api.get('/notifications/unread-count'),
  markRead: (id: string) => api.patch(`/notifications/${id}/mark-read`),
  markAllRead: () => api.patch('/notifications/mark-all-read'),
  delete: (id: string) => api.delete(`/notifications/${id}`),
}

export const auditLogService = {
  getStats: () => api.get('/audit-logs/stats'),
  getAll: (params?: unknown) => api.get('/audit-logs', { params }),
}

export const staffService = {
  getAll: (params?: unknown) => api.get('/staff', { params }),
  getById: (id: number | string) => api.get(`/staff/${id}`),
  create: (data: unknown) => api.post('/staff', data),
  update: (id: number | string, data: unknown) => api.put(`/staff/${id}`, data),
  delete: (id: number | string) => api.delete(`/staff/${id}`),
  getStats: () => api.get('/staff/stats'),
  getDepartments: () => api.get('/staff/departments'),
}

export const parentService = {
  getAll: (params?: unknown) => api.get('/parents', { params }),
  getById: (id: number | string) => api.get(`/parents/${id}`),
  create: (data: unknown) => api.post('/parents', data),
  update: (id: number | string, data: unknown) => api.put(`/parents/${id}`, data),
  delete: (id: number | string) => api.delete(`/parents/${id}`),
  getStats: () => api.get('/parents/stats'),
  linkChild: (parentId: number | string, studentId: number | string) =>
    api.post(`/parents/${parentId}/link-child`, { student_id: studentId }),
  unlinkChild: (parentId: number | string, studentId: number | string) =>
    api.delete(`/parents/${parentId}/children/${studentId}`),
}

export const documentService = {
  getAll: (params?: unknown) => api.get('/documents', { params }),
  getByStudent: (studentId: number | string) => api.get(`/documents/by-student/${studentId}`),
  getByTeacher: (teacherId: number | string) => api.get(`/documents/by-teacher/${teacherId}`),
  create: (data: unknown) => api.post('/documents', data),
  delete: (id: number | string) => api.delete(`/documents/${id}`),
  getStats: () => api.get('/documents/stats'),
}

export const idCardService = {
  getStudents: (params?: unknown) => api.get('/id-cards/students', { params }),
  getStudentCard: (id: number | string) => api.get(`/id-cards/students/${id}`),
  getTeachers: (params?: unknown) => api.get('/id-cards/teachers', { params }),
  getTeacherCard: (id: number | string) => api.get(`/id-cards/teachers/${id}`),
}

export const communicationService = {
  getTemplates: (params?: unknown) => api.get('/communication/templates', { params }),
  createTemplate: (data: unknown) => api.post('/communication/templates', data),
  deleteTemplate: (id: number | string) => api.delete(`/communication/templates/${id}`),
  send: (data: unknown) => api.post('/communication/send', data),
  getHistory: (params?: unknown) => api.get('/communication/history', { params }),
}

export const accountingService = {
  getSummary: (params?: unknown) => api.get('/accounting/summary', { params }),
  getIncomeCategories: () => api.get('/accounting/income-categories'),
  createIncomeCategory: (data: unknown) => api.post('/accounting/income-categories', data),
  getIncomes: (params?: unknown) => api.get('/accounting/incomes', { params }),
  createIncome: (data: unknown) => api.post('/accounting/incomes', data),
  updateIncome: (id: number | string, data: unknown) => api.put(`/accounting/incomes/${id}`, data),
  deleteIncome: (id: number | string) => api.delete(`/accounting/incomes/${id}`),
  getExpenseCategories: () => api.get('/accounting/expense-categories'),
  createExpenseCategory: (data: unknown) => api.post('/accounting/expense-categories', data),
  getExpenses: (params?: unknown) => api.get('/accounting/expenses', { params }),
  createExpense: (data: unknown) => api.post('/accounting/expenses', data),
  updateExpense: (id: number | string, data: unknown) => api.put(`/accounting/expenses/${id}`, data),
  deleteExpense: (id: number | string) => api.delete(`/accounting/expenses/${id}`),
}
