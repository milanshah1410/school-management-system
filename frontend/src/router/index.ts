import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'Login',
      component: () => import('@/modules/auth/LoginPage.vue'),
      meta: { public: true },
    },
    {
      path: '/',
      component: () => import('@/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          redirect: '/dashboard',
        },
        {
          path: 'dashboard',
          name: 'Dashboard',
          component: () => import('@/modules/dashboard/DashboardPage.vue'),
          meta: { title: 'Dashboard', permission: 'dashboard.view' },
        },
        // Academic
        {
          path: 'academic-years',
          name: 'AcademicYears',
          component: () => import('@/modules/academic/AcademicYearsPage.vue'),
          meta: { title: 'Academic Years', permission: 'academic_years.view' },
        },
        {
          path: 'classes',
          name: 'Classes',
          component: () => import('@/modules/academic/ClassesPage.vue'),
          meta: { title: 'Classes', permission: 'classes.view' },
        },
        {
          path: 'subjects',
          name: 'Subjects',
          component: () => import('@/modules/academic/SubjectsPage.vue'),
          meta: { title: 'Subjects', permission: 'subjects.view' },
        },
        // Students
        {
          path: 'students',
          name: 'Students',
          component: () => import('@/modules/students/StudentListPage.vue'),
          meta: { title: 'Students', permission: 'students.view' },
        },
        {
          path: 'students/:id',
          name: 'StudentDetail',
          component: () => import('@/modules/students/StudentDetailPage.vue'),
          meta: { title: 'Student Detail', permission: 'students.view' },
        },
        // Teachers
        {
          path: 'teachers',
          name: 'Teachers',
          component: () => import('@/modules/teachers/TeacherListPage.vue'),
          meta: { title: 'Teachers', permission: 'teachers.view' },
        },
        // Attendance
        {
          path: 'attendance',
          name: 'Attendance',
          component: () => import('@/modules/attendance/AttendancePage.vue'),
          meta: { title: 'Attendance', permission: 'attendance.view' },
        },
        // Examinations
        {
          path: 'examinations',
          name: 'Examinations',
          component: () => import('@/modules/examinations/ExaminationsPage.vue'),
          meta: { title: 'Examinations', permission: 'exams.view' },
        },
        // Fees
        {
          path: 'fees',
          name: 'Fees',
          component: () => import('@/modules/fees/FeesPage.vue'),
          meta: { title: 'Fees', permission: 'fees.view' },
        },
        // Notices
        {
          path: 'notices',
          name: 'Notices',
          component: () => import('@/modules/notifications/NoticesPage.vue'),
          meta: { title: 'Notices', permission: 'notices.view' },
        },
        // Transport
        {
          path: 'transport',
          name: 'Transport',
          component: () => import('@/modules/transport/TransportPage.vue'),
          meta: { title: 'Transport', permission: 'transport.view' },
        },
        // Library
        {
          path: 'library',
          name: 'Library',
          component: () => import('@/modules/library/LibraryPage.vue'),
          meta: { title: 'Library', permission: 'library.view' },
        },
        // Timetable
        {
          path: 'timetable',
          name: 'Timetable',
          component: () => import('@/modules/timetable/TimetablePage.vue'),
          meta: { title: 'Timetable', permission: 'timetable.view' },
        },
        // Events & Calendar
        {
          path: 'events',
          name: 'Events',
          component: () => import('@/modules/events/EventsPage.vue'),
          meta: { title: 'Events & Calendar', permission: 'events.view' },
        },
        // Leave Management
        {
          path: 'leave',
          name: 'Leave',
          component: () => import('@/modules/leave/LeavePage.vue'),
          meta: { title: 'Leave Management', permission: 'leaves.view' },
        },
        // Homework
        {
          path: 'homework',
          name: 'Homework',
          component: () => import('@/modules/homework/HomeworkPage.vue'),
          meta: { title: 'Homework', permission: 'homework.view' },
        },
        // Reports
        {
          path: 'reports',
          name: 'Reports',
          component: () => import('@/modules/reports/ReportsPage.vue'),
          meta: { title: 'Reports', permission: 'reports.view' },
        },
        // Hostel
        {
          path: 'hostel',
          name: 'Hostel',
          component: () => import('@/modules/hostel/HostelPage.vue'),
          meta: { title: 'Hostel', permission: 'hostel.view' },
        },
        // Payroll
        {
          path: 'payroll',
          name: 'Payroll',
          component: () => import('@/modules/payroll/PayrollPage.vue'),
          meta: { title: 'Payroll', permission: 'payroll.view' },
        },
        // Accounting
        {
          path: 'accounting',
          name: 'Accounting',
          component: () => import('@/modules/accounting/AccountingPage.vue'),
          meta: { title: 'Accounting', permission: 'accounting.view' },
        },
        // Certificates
        {
          path: 'certificates',
          name: 'Certificates',
          component: () => import('@/modules/certificates/CertificatePage.vue'),
          meta: { title: 'Certificates', permission: 'certificates.view' },
        },
        // Inventory
        {
          path: 'inventory',
          name: 'Inventory',
          component: () => import('@/modules/inventory/InventoryPage.vue'),
          meta: { title: 'Inventory', permission: 'inventory.view' },
        },
        // RBAC
        {
          path: 'rbac',
          name: 'RBAC',
          component: () => import('@/modules/rbac/RbacPage.vue'),
          meta: { title: 'Roles & Permissions', permission: 'roles.view' },
        },
        // Notifications Center
        {
          path: 'notification-center',
          name: 'NotificationCenter',
          component: () => import('@/modules/notification-center/NotificationCenterPage.vue'),
          meta: { title: 'Notification Center' },
        },
        // Audit Logs
        {
          path: 'audit-logs',
          name: 'AuditLogs',
          component: () => import('@/modules/audit-logs/AuditLogsPage.vue'),
          meta: { title: 'Audit Logs', permission: 'activity_logs.view' },
        },
        // Staff
        {
          path: 'staff',
          name: 'Staff',
          component: () => import('@/modules/staff/StaffPage.vue'),
          meta: { title: 'Staff', permission: 'staff.view' },
        },
        // Parents
        {
          path: 'parents',
          name: 'Parents',
          component: () => import('@/modules/parents/ParentPage.vue'),
          meta: { title: 'Parents', permission: 'parents.view' },
        },
        // Documents
        {
          path: 'documents',
          name: 'Documents',
          component: () => import('@/modules/documents/DocumentPage.vue'),
          meta: { title: 'Documents', permission: 'documents.view' },
        },
        // ID Cards
        {
          path: 'id-cards',
          name: 'IDCards',
          component: () => import('@/modules/id-cards/IDCardPage.vue'),
          meta: { title: 'ID Cards', permission: 'id_cards.view' },
        },
        // Communication
        {
          path: 'communication',
          name: 'Communication',
          component: () => import('@/modules/communication/CommunicationPage.vue'),
          meta: { title: 'Communication', permission: 'communication.view' },
        },
        // Settings
        {
          path: 'settings',
          name: 'Settings',
          component: () => import('@/modules/settings/SettingsPage.vue'),
          meta: { title: 'Settings', permission: 'settings.view' },
        },
        // Profile
        {
          path: 'profile',
          name: 'Profile',
          component: () => import('@/modules/profile/ProfilePage.vue'),
          meta: { title: 'Profile' },
        },
      ],
    },
    // Teacher Portal
    {
      path: '/teacher-portal',
      component: () => import('@/layouts/TeacherLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: '/teacher-portal/dashboard' },
        { path: 'dashboard', name: 'TeacherDashboard', component: () => import('@/modules/teacher-portal/TeacherDashboard.vue'), meta: { title: 'Dashboard' } },
        { path: 'students', name: 'TeacherStudents', component: () => import('@/modules/teacher-portal/TeacherStudents.vue'), meta: { title: 'My Students' } },
        { path: 'timetable', name: 'TeacherTimetable', component: () => import('@/modules/teacher-portal/TeacherTimetable.vue'), meta: { title: 'My Timetable' } },
        { path: 'attendance', name: 'TeacherAttendance', component: () => import('@/modules/teacher-portal/TeacherAttendance.vue'), meta: { title: 'Mark Attendance' } },
        { path: 'homework', name: 'TeacherHomework', component: () => import('@/modules/teacher-portal/TeacherHomework.vue'), meta: { title: 'Homework' } },
        { path: 'marks', name: 'TeacherMarks', component: () => import('@/modules/teacher-portal/TeacherMarks.vue'), meta: { title: 'Exam Marks' } },
        { path: 'leave', name: 'TeacherLeave', component: () => import('@/modules/teacher-portal/TeacherLeave.vue'), meta: { title: 'Leave' } },
      ],
    },

    // Student Portal
    {
      path: '/student-portal',
      component: () => import('@/layouts/StudentLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: '/student-portal/dashboard' },
        { path: 'dashboard', name: 'StudentDashboard', component: () => import('@/modules/student-portal/StudentDashboard.vue'), meta: { title: 'Dashboard' } },
        { path: 'attendance', name: 'StudentAttendance', component: () => import('@/modules/student-portal/StudentAttendance.vue'), meta: { title: 'My Attendance' } },
        { path: 'timetable', name: 'StudentTimetable', component: () => import('@/modules/student-portal/StudentTimetable.vue'), meta: { title: 'Timetable' } },
        { path: 'homework', name: 'StudentHomework', component: () => import('@/modules/student-portal/StudentHomework.vue'), meta: { title: 'Homework' } },
        { path: 'results', name: 'StudentResults', component: () => import('@/modules/student-portal/StudentResults.vue'), meta: { title: 'Results' } },
        { path: 'fees', name: 'StudentFees', component: () => import('@/modules/student-portal/StudentFees.vue'), meta: { title: 'My Fees' } },
        { path: 'notices', name: 'StudentNotices', component: () => import('@/modules/student-portal/StudentNotices.vue'), meta: { title: 'Notices' } },
      ],
    },

    // Parent Portal
    {
      path: '/parent-portal',
      component: () => import('@/layouts/ParentLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: '/parent-portal/dashboard' },
        { path: 'dashboard', name: 'ParentDashboard', component: () => import('@/modules/parent-portal/ParentDashboard.vue'), meta: { title: 'Dashboard' } },
        { path: 'children', name: 'ParentChildren', component: () => import('@/modules/parent-portal/ParentChildren.vue'), meta: { title: 'My Children' } },
        { path: 'attendance', name: 'ParentAttendance', component: () => import('@/modules/parent-portal/ParentChildData.vue'), meta: { title: 'Attendance' }, props: { type: 'attendance' } },
        { path: 'results', name: 'ParentResults', component: () => import('@/modules/parent-portal/ParentChildData.vue'), meta: { title: 'Results' }, props: { type: 'results' } },
        { path: 'fees', name: 'ParentFees', component: () => import('@/modules/parent-portal/ParentChildData.vue'), meta: { title: 'Fees' }, props: { type: 'fees' } },
        { path: 'homework', name: 'ParentHomework', component: () => import('@/modules/parent-portal/ParentChildData.vue'), meta: { title: 'Homework' }, props: { type: 'homework' } },
        { path: 'notices', name: 'ParentNotices', component: () => import('@/modules/student-portal/StudentNotices.vue'), meta: { title: 'Notices' } },
      ],
    },

    {
      path: '/:pathMatch(.*)*',
      name: 'NotFound',
      component: () => import('@/components/common/NotFoundPage.vue'),
    },
  ],
})

function portalForRole(roles: string[]): string {
  if (roles.includes('teacher') || roles.includes('class_teacher')) return '/teacher-portal/dashboard'
  if (roles.includes('student')) return '/student-portal/dashboard'
  if (roles.includes('parent')) return '/parent-portal/dashboard'
  return '/dashboard'
}

router.beforeEach(async (to, _from, next) => {
  const authStore = useAuthStore()

  if (to.meta.public) {
    if (authStore.isAuthenticated) {
      const dest = portalForRole(authStore.userRoles)
      return next(dest)
    }
    return next()
  }

  if (to.meta.requiresAuth && !authStore.token) {
    return next('/login')
  }

  // Always fetch fresh user data when token exists but user is not yet loaded
  // (covers page refresh and first load after login)
  if (authStore.token && !authStore.user) {
    await authStore.fetchUser()
  }

  // Re-check auth after potential fetch
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return next('/login')
  }

  if (to.meta.permission && !authStore.hasPermission(to.meta.permission as string)) {
    // Permission missing from cached state — refresh user once to pick up any
    // server-side permission changes (e.g. newly seeded roles) before blocking.
    if (authStore.token) {
      await authStore.fetchUser()
      if (!authStore.hasPermission(to.meta.permission as string)) {
        return next('/dashboard')
      }
    } else {
      return next('/dashboard')
    }
  }

  document.title = `${to.meta.title ? to.meta.title + ' — ' : ''}School Management System`
  next()
})

export default router
