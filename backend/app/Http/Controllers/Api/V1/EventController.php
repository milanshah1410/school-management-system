<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Holiday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    // ── Events ───────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $events = Event::with('createdBy')
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->type, fn($q, $t) => $q->where('type', $t))
            ->when($request->month, fn($q, $m) => $q->whereMonth('start_datetime', $m))
            ->when($request->year, fn($q, $y) => $q->whereYear('start_datetime', $y))
            ->orderBy('start_datetime')
            ->get();

        return $this->success($events);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title'          => 'required|string|max:191',
            'start_datetime' => 'required|date',
            'end_datetime'   => 'required|date|after_or_equal:start_datetime',
        ]);

        $event = Event::create(array_merge(
            $request->only(['title', 'description', 'start_datetime', 'end_datetime', 'venue', 'color', 'type', 'is_public']),
            ['created_by' => $request->user()->id, 'status' => $request->input('status', 'upcoming')]
        ));

        return $this->created($event->load('createdBy'));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $event = Event::find($id);
        if (! $event) return $this->notFound('Event not found.');

        $event->update($request->only(['title', 'description', 'start_datetime', 'end_datetime', 'venue', 'color', 'type', 'is_public', 'status']));
        return $this->success($event->fresh('createdBy'));
    }

    public function destroy(int $id): JsonResponse
    {
        $event = Event::find($id);
        if (! $event) return $this->notFound('Event not found.');
        $event->delete();
        return $this->success(null, 'Event deleted.');
    }

    // ── Holidays ─────────────────────────────────────────────────────

    public function holidays(Request $request): JsonResponse
    {
        $holidays = Holiday::when($request->year, fn($q, $y) => $q->whereYear('date', $y))
            ->orderBy('date')
            ->get();

        return $this->success($holidays);
    }

    public function storeHoliday(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'date' => 'required|date',
            'type' => 'required|in:national,school,optional',
        ]);

        $holiday = Holiday::create($request->only(['name', 'date', 'end_date', 'type', 'description']));
        return $this->created($holiday);
    }

    public function destroyHoliday(int $id): JsonResponse
    {
        $holiday = Holiday::find($id);
        if (! $holiday) return $this->notFound('Holiday not found.');
        $holiday->delete();
        return $this->success(null, 'Holiday deleted.');
    }

    // ── Calendar (events + holidays combined) ───────────────────────

    public function calendar(Request $request): JsonResponse
    {
        $year  = $request->input('year', now()->year);
        $month = $request->input('month');

        $eventsQuery = Event::where('is_public', true)
            ->whereYear('start_datetime', $year);

        if ($month) {
            $eventsQuery->whereMonth('start_datetime', $month);
        }

        $holidaysQuery = Holiday::whereYear('date', $year);
        if ($month) {
            $holidaysQuery->whereMonth('date', $month);
        }

        return $this->success([
            'events'   => $eventsQuery->orderBy('start_datetime')->get(),
            'holidays' => $holidaysQuery->orderBy('date')->get(),
        ]);
    }
}
