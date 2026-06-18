<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $docs = Document::with('uploadedBy:id,name')
            ->when($request->category, fn($q, $c) => $q->where('category', $c))
            ->when($request->type, fn($q, $t) => $q->where('documentable_type', 'like', "%$t%"))
            ->when($request->documentable_id, fn($q, $id) => $q->where('documentable_id', $id))
            ->when($request->documentable_type, fn($q, $t) => $q->where('documentable_type', 'like', "%$t%"))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($docs);
    }

    public function byStudent(int $studentId): JsonResponse
    {
        $student = Student::find($studentId);
        if (! $student) return $this->notFound('Student not found.');

        $docs = $student->documents()->with('uploadedBy:id,name')->get();
        return $this->success($docs);
    }

    public function byTeacher(int $teacherId): JsonResponse
    {
        $teacher = Teacher::find($teacherId);
        if (! $teacher) return $this->notFound('Teacher not found.');

        $docs = $teacher->documents()->with('uploadedBy:id,name')->get();
        return $this->success($docs);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title'            => 'required|string|max:255',
            'file_name'        => 'required|string|max:255',
            'file_path'        => 'required|string',
            'documentable_type'=> 'required|in:student,teacher,staff',
            'documentable_id'  => 'required|integer',
            'category'         => 'nullable|in:id_proof,academic,medical,other',
        ]);

        $typeMap = [
            'student' => 'App\\Models\\Student',
            'teacher' => 'App\\Models\\Teacher',
            'staff'   => 'App\\Models\\Staff',
        ];

        $doc = Document::create([
            'title'             => $request->title,
            'file_name'         => $request->file_name,
            'file_path'         => $request->file_path,
            'file_type'         => $request->file_type,
            'file_size'         => $request->file_size,
            'category'          => $request->input('category', 'other'),
            'version'           => 1,
            'documentable_type' => $typeMap[$request->documentable_type],
            'documentable_id'   => $request->documentable_id,
            'uploaded_by'       => $request->user()->id,
        ]);

        return $this->created($doc->load('uploadedBy:id,name'));
    }

    public function destroy(int $id): JsonResponse
    {
        $doc = Document::find($id);
        if (! $doc) return $this->notFound('Document not found.');
        $doc->delete();
        return $this->success(null, 'Document deleted.');
    }

    public function stats(): JsonResponse
    {
        return $this->success([
            'total'     => Document::count(),
            'by_category' => Document::selectRaw('category, COUNT(*) as count')
                ->groupBy('category')->pluck('count', 'category'),
            'by_type'   => Document::selectRaw('documentable_type, COUNT(*) as count')
                ->groupBy('documentable_type')->pluck('count', 'documentable_type'),
        ]);
    }
}
