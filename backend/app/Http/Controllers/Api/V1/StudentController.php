<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 20);
        $filters = $request->only(['search', 'class_id', 'section_id', 'academic_year_id', 'status']);

        $query = Student::with(['user', 'schoolClass', 'section', 'academicYear']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn($uq) => $uq->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%"))
                    ->orWhere('admission_number', 'like', "%$search%")
                    ->orWhere('roll_number', 'like', "%$search%");
            });
        }

        foreach (['class_id', 'section_id', 'academic_year_id', 'status'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        return $this->success($query->latest()->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8',
            'academic_year_id' => 'required|exists:academic_years,id',
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'admission_date' => 'required|date',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:male,female,other',
        ]);

        return DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password ?? 'password123'),
                'status' => 'active',
                'user_type' => 'student',
            ]);
            $user->assignRole('student');

            $admissionNumber = 'ADM' . date('Y') . str_pad(Student::withTrashed()->count() + 1, 4, '0', STR_PAD_LEFT);

            $student = Student::create(array_merge(
                $request->only([
                    'academic_year_id', 'class_id', 'section_id', 'stream_id', 'house_id',
                    'roll_number', 'admission_date', 'date_of_birth', 'gender', 'blood_group',
                    'religion', 'caste', 'nationality', 'mother_tongue', 'address',
                    'city', 'state', 'pincode', 'aadhar_number', 'medical_conditions',
                    'emergency_contact', 'previous_school',
                ]),
                ['user_id' => $user->id, 'admission_number' => $admissionNumber, 'status' => 'active']
            ));

            return $this->created($student->load(['user', 'schoolClass', 'section']));
        });
    }

    public function show(int $id): JsonResponse
    {
        $student = Student::with([
            'user', 'schoolClass', 'section', 'stream', 'house', 'academicYear', 'parents',
        ])->find($id);

        if (! $student) {
            return $this->notFound('Student not found.');
        }

        return $this->success($student);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $student = Student::with('user')->find($id);
        if (! $student) {
            return $this->notFound('Student not found.');
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:191',
            'email' => 'sometimes|required|email|unique:users,email,' . $student->user_id,
            'class_id' => 'sometimes|required|exists:school_classes,id',
        ]);

        return DB::transaction(function () use ($request, $student) {
            if ($request->has('name') || $request->has('email') || $request->has('phone')) {
                $student->user->update($request->only(['name', 'email', 'phone']));
            }

            $student->update($request->only([
                'class_id', 'section_id', 'stream_id', 'house_id', 'roll_number',
                'blood_group', 'religion', 'nationality', 'address', 'city', 'state',
                'pincode', 'aadhar_number', 'medical_conditions', 'emergency_contact', 'status',
            ]));

            return $this->success($student->fresh(['user', 'schoolClass', 'section']));
        });
    }

    public function destroy(int $id): JsonResponse
    {
        $student = Student::find($id);
        if (! $student) {
            return $this->notFound('Student not found.');
        }

        $student->update(['status' => 'inactive']);
        $student->delete();

        return $this->success(null, 'Student deleted successfully.');
    }

    public function promote(Request $request): JsonResponse
    {
        $request->validate([
            'student_ids'       => 'required|array|min:1',
            'student_ids.*'     => 'required|exists:students,id',
            'new_class_id'      => 'required|exists:school_classes,id',
            'new_section_id'    => 'nullable|exists:sections,id',
            'new_academic_year_id' => 'required|exists:academic_years,id',
        ]);

        Student::whereIn('id', $request->student_ids)->update([
            'class_id'       => $request->new_class_id,
            'section_id'     => $request->new_section_id,
            'academic_year_id' => $request->new_academic_year_id,
        ]);

        return $this->success(null, count($request->student_ids) . ' student(s) promoted successfully.');
    }

    public function export(Request $request): \Illuminate\Http\Response
    {
        $students = Student::with(['user', 'schoolClass', 'section', 'academicYear'])
            ->when($request->class_id, fn($q, $c) => $q->where('class_id', $c))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->academic_year_id, fn($q, $y) => $q->where('academic_year_id', $y))
            ->get();

        $headers = ['Admission No', 'Name', 'Email', 'Phone', 'Class', 'Section', 'Roll No', 'Gender', 'DOB', 'Status'];
        $rows    = $students->map(fn($s) => [
            $s->admission_number,
            $s->user?->name,
            $s->user?->email,
            $s->user?->phone,
            $s->schoolClass?->name,
            $s->section?->name,
            $s->roll_number,
            $s->gender,
            $s->date_of_birth,
            $s->status,
        ]);

        $csv = implode(',', $headers) . "\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string) $v) . '"', $row)) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="students.csv"',
        ]);
    }
}
