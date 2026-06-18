export interface ApiResponse<T = unknown> {
  success: boolean
  message: string
  data?: T
  errors?: string[]
  pagination?: Pagination
}

export interface Pagination {
  current_page: number
  per_page: number
  total: number
  last_page: number
  from: number | null
  to: number | null
}

export interface User {
  id: number
  name: string
  email: string
  phone: string | null
  avatar: string | null
  status: 'active' | 'inactive'
  user_type: string
  roles: string[]
  permissions: string[]
  last_login_at: string | null
}

export interface AcademicYear {
  id: number
  name: string
  start_date: string
  end_date: string
  is_current: boolean
  status: 'active' | 'inactive'
  terms?: Term[]
}

export interface Term {
  id: number
  academic_year_id: number
  name: string
  start_date: string
  end_date: string
  is_current: boolean
  status: 'active' | 'inactive'
}

export interface SchoolClass {
  id: number
  name: string
  numeric_name: number | null
  description: string | null
  status: 'active' | 'inactive'
  sections?: Section[]
}

export interface Section {
  id: number
  class_id: number
  name: string
  capacity: number
  status: 'active' | 'inactive'
}

export interface Subject {
  id: number
  subject_group_id: number | null
  name: string
  code: string
  description: string | null
  is_elective: boolean
  pass_marks: number
  full_marks: number
  type: 'theory' | 'practical' | 'both'
  status: 'active' | 'inactive'
}

export interface Student {
  id: number
  user_id: number
  user?: User
  academic_year_id: number
  academicYear?: AcademicYear
  class_id: number
  schoolClass?: SchoolClass
  section_id: number | null
  section?: Section
  admission_number: string
  roll_number: string | null
  admission_date: string
  date_of_birth: string
  gender: 'male' | 'female' | 'other'
  blood_group: string | null
  status: 'active' | 'inactive' | 'alumni' | 'transferred'
  address: string | null
  city: string | null
  state: string | null
  phone: string | null
}

export interface Teacher {
  id: number
  user_id: number
  user?: User
  employee_code: string
  joining_date: string
  gender: 'male' | 'female' | 'other'
  qualification: string | null
  experience_years: number
  specialization: string | null
  basic_salary: number
  status: 'active' | 'inactive' | 'on_leave' | 'resigned'
}

export interface AttendanceRecord {
  student_id: number
  name: string
  roll_number: string | null
  status: 'present' | 'absent' | 'leave' | 'half_day' | 'late' | 'not_marked'
  remarks: string | null
}

export interface Exam {
  id: number
  exam_type_id: number
  academic_year_id: number
  name: string
  start_date: string
  end_date: string
  status: 'scheduled' | 'ongoing' | 'completed' | 'cancelled'
}

export interface FeeCategory {
  id: number
  name: string
  description: string | null
  status: 'active' | 'inactive'
}

export interface FeeStructure {
  id: number
  name: string
  amount: number
  frequency: string
  feeCategory?: FeeCategory
  schoolClass?: SchoolClass
}

export interface StudentFee {
  id: number
  student_id: number
  fee_structure_id: number
  original_amount: number
  discount_amount: number
  net_amount: number
  paid_amount: number
  balance_amount: number
  status: 'pending' | 'partial' | 'paid' | 'overdue' | 'waived'
  feeStructure?: FeeStructure
  payments?: FeePayment[]
}

export interface FeePayment {
  id: number
  receipt_number: string
  amount: number
  payment_date: string
  payment_method: string
  status: 'success' | 'pending' | 'failed' | 'refunded'
}

export interface Notice {
  id: number
  title: string
  content: string
  publish_date: string
  expiry_date: string | null
  target_audience: string[] | null
  is_pinned: boolean
  status: 'draft' | 'published' | 'archived'
}

export interface DashboardStats {
  total_students: number
  total_teachers: number
  total_parents: number
  total_staff: number
  total_classes: number
  attendance_today: number
  fee_collected_this_month: number
}
