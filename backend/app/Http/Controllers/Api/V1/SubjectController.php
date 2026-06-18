<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\SubjectGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $subjects = Subject::with('subjectGroup')
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%"))
            ->orderBy('name')
            ->paginate($request->input('per_page', 50));

        return $this->success($subjects);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:191',
            'code' => 'required|string|max:20|unique:subjects,code',
            'type' => 'required|in:theory,practical,both',
            'full_marks' => 'required|integer|min:1',
            'pass_marks' => 'required|integer|min:1',
        ]);

        $subject = Subject::create($request->only([
            'subject_group_id', 'name', 'code', 'description',
            'is_elective', 'pass_marks', 'full_marks', 'type', 'status',
        ]));

        return $this->created($subject);
    }

    public function show(int $id): JsonResponse
    {
        $subject = Subject::with('subjectGroup')->find($id);
        return $subject ? $this->success($subject) : $this->notFound('Subject not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $subject = Subject::find($id);
        if (! $subject) {
            return $this->notFound('Subject not found.');
        }

        $subject->update($request->only(['subject_group_id', 'name', 'code', 'description', 'is_elective', 'pass_marks', 'full_marks', 'type', 'status']));
        return $this->success($subject->fresh());
    }

    public function destroy(int $id): JsonResponse
    {
        $subject = Subject::find($id);
        if (! $subject) {
            return $this->notFound('Subject not found.');
        }
        $subject->delete();
        return $this->success(null, 'Subject deleted successfully.');
    }

    public function groups(): JsonResponse
    {
        return $this->success(SubjectGroup::where('status', 'active')->get());
    }
}
