<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    // ── Periods ─────────────────────────────────────────────────────

    public function periods(): JsonResponse
    {
        return $this->success(Period::orderBy('sort_order')->get());
    }

    public function storePeriod(Request $request): JsonResponse
    {
        $request->validate([
            'name'       => 'required|string|max:50',
            'start_time' => 'required|date_format:H:i',
            'end_time'   => 'required|date_format:H:i|after:start_time',
            'sort_order' => 'nullable|integer|min:1',
        ]);

        $period = Period::create($request->only(['name', 'start_time', 'end_time', 'is_break', 'sort_order']));
        return $this->created($period);
    }

    public function updatePeriod(Request $request, int $id): JsonResponse
    {
        $period = Period::find($id);
        if (! $period) return $this->notFound('Period not found.');

        $request->validate([
            'name'       => 'sometimes|required|string|max:50',
            'start_time' => 'sometimes|required|date_format:H:i',
            'end_time'   => 'sometimes|required|date_format:H:i',
        ]);

        $period->update($request->only(['name', 'start_time', 'end_time', 'is_break', 'sort_order', 'status']));
        return $this->success($period->fresh());
    }

    public function destroyPeriod(int $id): JsonResponse
    {
        $period = Period::find($id);
        if (! $period) return $this->notFound('Period not found.');
        $period->delete();
        return $this->success(null, 'Period deleted.');
    }

    // ── Timetable entries ────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
        ]);

        $yearId = $request->academic_year_id
            ?? AcademicYear::where('is_current', true)->value('id');

        $entries = Timetable::with(['period', 'subject', 'teacher'])
            ->where('class_id', $request->class_id)
            ->when($request->section_id, fn($q) => $q->where('section_id', $request->section_id))
            ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
            ->get()
            ->groupBy('day_of_week');

        $periods = Period::orderBy('sort_order')->get();
        $classes = SchoolClass::all(['id', 'name', 'numeric_name']);

        return $this->success([
            'entries'  => $entries,
            'periods'  => $periods,
            'classes'  => $classes,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'class_id'   => 'required|exists:school_classes,id',
            'day_of_week'=> 'required|in:monday,tuesday,wednesday,thursday,friday,saturday',
            'period_id'  => 'required|exists:periods,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:users,id',
        ]);

        $yearId = $request->academic_year_id
            ?? AcademicYear::where('is_current', true)->value('id');

        $entry = Timetable::updateOrCreate(
            [
                'class_id'        => $request->class_id,
                'section_id'      => $request->section_id,
                'academic_year_id'=> $yearId,
                'day_of_week'     => $request->day_of_week,
                'period_id'       => $request->period_id,
            ],
            [
                'subject_id'  => $request->subject_id,
                'teacher_id'  => $request->teacher_id,
                'room_number' => $request->room_number,
            ]
        );

        return $this->created($entry->load(['period', 'subject', 'teacher']));
    }

    public function destroy(int $id): JsonResponse
    {
        $entry = Timetable::find($id);
        if (! $entry) return $this->notFound('Timetable entry not found.');
        $entry->delete();
        return $this->success(null, 'Entry deleted.');
    }
}
