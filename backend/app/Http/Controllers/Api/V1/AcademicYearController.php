<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Term;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->success(AcademicYear::with('terms')->orderByDesc('start_date')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:191|unique:academic_years,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        return DB::transaction(function () use ($request) {
            if ($request->boolean('is_current')) {
                AcademicYear::where('is_current', true)->update(['is_current' => false]);
            }

            $year = AcademicYear::create($request->only(['name', 'start_date', 'end_date', 'is_current', 'status']));
            return $this->created($year);
        });
    }

    public function show(int $id): JsonResponse
    {
        $year = AcademicYear::with('terms')->find($id);
        return $year ? $this->success($year) : $this->notFound('Academic year not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $year = AcademicYear::find($id);
        if (! $year) {
            return $this->notFound('Academic year not found.');
        }

        return DB::transaction(function () use ($request, $year) {
            if ($request->boolean('is_current') && ! $year->is_current) {
                AcademicYear::where('is_current', true)->update(['is_current' => false]);
            }
            $year->update($request->only(['name', 'start_date', 'end_date', 'is_current', 'status']));
            return $this->success($year->fresh('terms'));
        });
    }

    public function destroy(int $id): JsonResponse
    {
        $year = AcademicYear::find($id);
        if (! $year) {
            return $this->notFound('Academic year not found.');
        }
        if ($year->is_current) {
            return $this->error('Cannot delete the current academic year.', 422);
        }
        $year->delete();
        return $this->success(null, 'Academic year deleted successfully.');
    }

    public function setCurrent(int $id): JsonResponse
    {
        $year = AcademicYear::find($id);
        if (! $year) {
            return $this->notFound('Academic year not found.');
        }
        DB::transaction(function () use ($year) {
            AcademicYear::where('is_current', true)->update(['is_current' => false]);
            $year->update(['is_current' => true, 'is_active' => true]);
        });
        return $this->success($year->fresh(), 'Academic year set as current.');
    }

    public function terms(int $yearId): JsonResponse
    {
        $year = AcademicYear::find($yearId);
        if (! $year) {
            return $this->notFound('Academic year not found.');
        }
        return $this->success($year->terms);
    }
}
