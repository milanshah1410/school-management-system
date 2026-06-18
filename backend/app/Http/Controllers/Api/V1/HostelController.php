<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HostelController extends Controller
{
    // ── Hostels ───────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $hostels = Hostel::withCount(['rooms', 'allocations'])
            ->when($request->type, fn($q, $t) => $q->where('type', $t))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->get();

        return $this->success($hostels);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:boys,girls,co-ed,staff',
        ]);

        $hostel = Hostel::create(array_merge(
            $request->only(['name', 'type', 'warden_name', 'warden_phone', 'address', 'total_rooms', 'total_capacity', 'monthly_fee']),
            ['status' => $request->input('status', 'active')]
        ));

        return $this->created($hostel);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $hostel = Hostel::find($id);
        if (! $hostel) return $this->notFound('Hostel not found.');
        $hostel->update($request->only(['name', 'type', 'warden_name', 'warden_phone', 'address', 'total_rooms', 'total_capacity', 'monthly_fee', 'status']));
        return $this->success($hostel->fresh());
    }

    public function destroy(int $id): JsonResponse
    {
        $hostel = Hostel::find($id);
        if (! $hostel) return $this->notFound('Hostel not found.');
        $hostel->delete();
        return $this->success(null, 'Hostel deleted.');
    }

    // ── Rooms ─────────────────────────────────────────────────────────

    public function rooms(Request $request): JsonResponse
    {
        $rooms = HostelRoom::with('hostel')
            ->when($request->hostel_id, fn($q, $h) => $q->where('hostel_id', $h))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->get();

        return $this->success($rooms);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $request->validate([
            'hostel_id'   => 'required|exists:hostels,id',
            'room_number' => 'required|string|max:20',
            'capacity'    => 'required|integer|min:1',
        ]);

        $room = HostelRoom::create(array_merge(
            $request->only(['hostel_id', 'room_number', 'floor', 'type', 'capacity', 'fee_per_month']),
            ['status' => $request->input('status', 'available')]
        ));

        return $this->created($room->load('hostel'));
    }

    public function updateRoom(Request $request, int $id): JsonResponse
    {
        $room = HostelRoom::find($id);
        if (! $room) return $this->notFound('Room not found.');
        $room->update($request->only(['room_number', 'floor', 'type', 'capacity', 'fee_per_month', 'status']));
        return $this->success($room->fresh('hostel'));
    }

    public function destroyRoom(int $id): JsonResponse
    {
        $room = HostelRoom::find($id);
        if (! $room) return $this->notFound('Room not found.');
        $room->delete();
        return $this->success(null, 'Room deleted.');
    }

    // ── Allocations ───────────────────────────────────────────────────

    public function allocations(Request $request): JsonResponse
    {
        $allocations = HostelAllocation::with(['hostel', 'room', 'student'])
            ->when($request->hostel_id, fn($q, $h) => $q->where('hostel_id', $h))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($allocations);
    }

    public function allocate(Request $request): JsonResponse
    {
        $request->validate([
            'hostel_id'      => 'required|exists:hostels,id',
            'room_id'        => 'required|exists:hostel_rooms,id',
            'student_id'     => 'required|exists:students,id',
            'allotment_date' => 'required|date',
        ]);

        $existing = HostelAllocation::where('student_id', $request->student_id)
            ->where('status', 'active')
            ->first();

        if ($existing) {
            return $this->error('Student already has an active hostel allocation.');
        }

        $allocation = HostelAllocation::create(array_merge(
            $request->only(['hostel_id', 'room_id', 'student_id', 'allotment_date', 'vacating_date', 'academic_year_id']),
            ['status' => 'active']
        ));

        // Mark room as occupied if full
        $room = HostelRoom::find($request->room_id);
        $occupied = HostelAllocation::where('room_id', $request->room_id)->where('status', 'active')->count();
        if ($occupied >= $room->capacity) {
            $room->update(['status' => 'occupied']);
        }

        return $this->created($allocation->load(['hostel', 'room', 'student']));
    }

    public function deallocate(int $id): JsonResponse
    {
        $allocation = HostelAllocation::find($id);
        if (! $allocation) return $this->notFound('Allocation not found.');

        $allocation->update(['status' => 'inactive', 'vacating_date' => today()]);
        HostelRoom::find($allocation->room_id)?->update(['status' => 'available']);

        return $this->success(null, 'Student de-allocated from hostel.');
    }

    // ── Stats ─────────────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        return $this->success([
            'total_hostels'    => Hostel::where('status', 'active')->count(),
            'total_rooms'      => HostelRoom::count(),
            'occupied_rooms'   => HostelRoom::where('status', 'occupied')->count(),
            'available_rooms'  => HostelRoom::where('status', 'available')->count(),
            'total_residents'  => HostelAllocation::where('status', 'active')->count(),
        ]);
    }
}
