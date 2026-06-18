<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $classes = SchoolClass::with('sections')
            ->when($request->input('status'), fn($q, $s) => $q->where('status', $s))
            ->orderBy('numeric_name')
            ->get();

        return $this->success($classes);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:191|unique:school_classes,name',
            'numeric_name' => 'nullable|integer|min:1|max:12',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
        ]);

        $class = SchoolClass::create($request->only(['name', 'numeric_name', 'description', 'status']));
        return $this->created($class);
    }

    public function show(int $id): JsonResponse
    {
        $class = SchoolClass::with(['sections', 'students'])->find($id);
        return $class ? $this->success($class) : $this->notFound('Class not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $class = SchoolClass::find($id);
        if (! $class) {
            return $this->notFound('Class not found.');
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:191|unique:school_classes,name,' . $id,
        ]);

        $class->update($request->only(['name', 'numeric_name', 'description', 'status']));
        return $this->success($class->fresh('sections'));
    }

    public function destroy(int $id): JsonResponse
    {
        $class = SchoolClass::find($id);
        if (! $class) {
            return $this->notFound('Class not found.');
        }

        if ($class->students()->count() > 0) {
            return $this->error('Cannot delete class with active students.', 422);
        }

        $class->delete();
        return $this->success(null, 'Class deleted successfully.');
    }

    public function sections(int $classId): JsonResponse
    {
        $class = SchoolClass::find($classId);
        if (! $class) {
            return $this->notFound('Class not found.');
        }

        return $this->success($class->sections()->where('status', 'active')->get());
    }

    public function storeSection(Request $request, int $classId): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'capacity' => 'nullable|integer|min:1',
        ]);

        $section = Section::create([
            'class_id' => $classId,
            'name' => $request->name,
            'capacity' => $request->input('capacity', 40),
            'status' => 'active',
        ]);

        return $this->created($section);
    }
}
