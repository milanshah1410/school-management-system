<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\Route;
use App\Models\StudentTransport;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransportController extends Controller
{
    // ── Routes ───────────────────────────────────────────────────────

    public function routes(Request $request): JsonResponse
    {
        $routes = Route::withCount(['vehicles', 'pickupPoints', 'studentTransports'])
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%$s%"))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($routes);
    }

    public function storeRoute(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:150',
            'start_point' => 'required|string|max:255',
            'end_point'   => 'required|string|max:255',
        ]);

        $route = Route::create(array_merge(
            $request->only(['name', 'start_point', 'end_point', 'distance_km', 'monthly_fee', 'description']),
            ['status' => $request->input('status', 'active')]
        ));

        return $this->created($route);
    }

    public function updateRoute(Request $request, int $id): JsonResponse
    {
        $route = Route::find($id);
        if (! $route) return $this->notFound('Route not found.');
        $route->update($request->only(['name', 'start_point', 'end_point', 'distance_km', 'monthly_fee', 'description', 'status']));
        return $this->success($route->fresh());
    }

    public function destroyRoute(int $id): JsonResponse
    {
        $route = Route::find($id);
        if (! $route) return $this->notFound('Route not found.');
        $route->delete();
        return $this->success(null, 'Route deleted.');
    }

    // ── Vehicles ─────────────────────────────────────────────────────

    public function vehicles(Request $request): JsonResponse
    {
        $vehicles = Vehicle::with(['route', 'driver'])
            ->when($request->route_id, fn($q, $r) => $q->where('route_id', $r))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($vehicles);
    }

    public function storeVehicle(Request $request): JsonResponse
    {
        $request->validate([
            'vehicle_number' => 'required|string|max:50|unique:vehicles,vehicle_number',
            'capacity'       => 'required|integer|min:1',
        ]);

        $vehicle = Vehicle::create(array_merge(
            $request->only(['route_id', 'vehicle_number', 'model', 'capacity', 'registration_number', 'registration_expiry', 'insurance_expiry', 'fitness_expiry']),
            ['status' => $request->input('status', 'active')]
        ));

        return $this->created($vehicle->load(['route']));
    }

    public function updateVehicle(Request $request, int $id): JsonResponse
    {
        $vehicle = Vehicle::find($id);
        if (! $vehicle) return $this->notFound('Vehicle not found.');
        $vehicle->update($request->only(['route_id', 'vehicle_number', 'model', 'capacity', 'registration_number', 'registration_expiry', 'insurance_expiry', 'fitness_expiry', 'status']));
        return $this->success($vehicle->fresh(['route']));
    }

    public function destroyVehicle(int $id): JsonResponse
    {
        $vehicle = Vehicle::find($id);
        if (! $vehicle) return $this->notFound('Vehicle not found.');
        $vehicle->delete();
        return $this->success(null, 'Vehicle deleted.');
    }

    // ── Drivers ──────────────────────────────────────────────────────

    public function drivers(Request $request): JsonResponse
    {
        $drivers = Driver::with('vehicle')
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($drivers);
    }

    public function storeDriver(Request $request): JsonResponse
    {
        $request->validate([
            'name'             => 'required|string|max:150',
            'license_number'   => 'required|string|max:50|unique:drivers,license_number',
            'phone'            => 'required|string|max:20',
        ]);

        $driver = Driver::create(array_merge(
            $request->only(['vehicle_id', 'name', 'license_number', 'license_expiry', 'phone', 'address']),
            ['status' => $request->input('status', 'active')]
        ));

        return $this->created($driver->load('vehicle'));
    }

    public function updateDriver(Request $request, int $id): JsonResponse
    {
        $driver = Driver::find($id);
        if (! $driver) return $this->notFound('Driver not found.');
        $driver->update($request->only(['vehicle_id', 'name', 'license_number', 'license_expiry', 'phone', 'address', 'status']));
        return $this->success($driver->fresh('vehicle'));
    }

    public function destroyDriver(int $id): JsonResponse
    {
        $driver = Driver::find($id);
        if (! $driver) return $this->notFound('Driver not found.');
        $driver->delete();
        return $this->success(null, 'Driver deleted.');
    }

    // ── Pickup Points ─────────────────────────────────────────────────

    public function pickupPoints(Request $request): JsonResponse
    {
        $points = PickupPoint::with('route')
            ->when($request->route_id, fn($q, $r) => $q->where('route_id', $r))
            ->orderBy('stop_order')
            ->paginate($request->input('per_page', 50));

        return $this->success($points);
    }

    public function storePickupPoint(Request $request): JsonResponse
    {
        $request->validate([
            'route_id'    => 'required|exists:routes,id',
            'name'        => 'required|string|max:150',
            'stop_order'  => 'required|integer|min:1',
        ]);

        $point = PickupPoint::create($request->only(['route_id', 'name', 'stop_order', 'pickup_time', 'drop_time', 'landmark']));
        return $this->created($point->load('route'));
    }

    public function updatePickupPoint(Request $request, int $id): JsonResponse
    {
        $point = PickupPoint::find($id);
        if (! $point) return $this->notFound('Pickup point not found.');
        $point->update($request->only(['name', 'stop_order', 'pickup_time', 'drop_time', 'landmark']));
        return $this->success($point->fresh('route'));
    }

    public function destroyPickupPoint(int $id): JsonResponse
    {
        $point = PickupPoint::find($id);
        if (! $point) return $this->notFound('Pickup point not found.');
        $point->delete();
        return $this->success(null, 'Pickup point deleted.');
    }

    // ── Student Allocations ───────────────────────────────────────────

    public function studentAllocations(Request $request): JsonResponse
    {
        $allocations = StudentTransport::with(['student.user', 'route', 'vehicle', 'pickupPoint'])
            ->when($request->route_id, fn($q, $r) => $q->where('route_id', $r))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($allocations);
    }

    public function allocateStudent(Request $request): JsonResponse
    {
        $request->validate([
            'student_id'      => 'required|exists:students,id',
            'route_id'        => 'required|exists:routes,id',
            'vehicle_id'      => 'nullable|exists:vehicles,id',
            'pickup_point_id' => 'nullable|exists:pickup_points,id',
        ]);

        $allocation = StudentTransport::updateOrCreate(
            ['student_id' => $request->student_id],
            array_merge(
                $request->only(['route_id', 'vehicle_id', 'pickup_point_id']),
                ['status' => 'active', 'start_date' => now()->toDateString()]
            )
        );

        return $this->success($allocation->load(['student.user', 'route', 'vehicle', 'pickupPoint']));
    }

    public function deallocateStudent(int $studentId): JsonResponse
    {
        $allocation = StudentTransport::where('student_id', $studentId)->where('status', 'active')->first();
        if (! $allocation) return $this->notFound('No active allocation found.');
        $allocation->update(['status' => 'inactive', 'end_date' => now()->toDateString()]);
        return $this->success(null, 'Student transport allocation removed.');
    }

    // ── Summary stats ────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        return $this->success([
            'total_routes'          => Route::where('status', 'active')->count(),
            'total_vehicles'        => Vehicle::where('status', 'active')->count(),
            'total_drivers'         => Driver::where('status', 'active')->count(),
            'students_on_transport' => StudentTransport::where('status', 'active')->count(),
            'total_pickup_points'   => PickupPoint::count(),
        ]);
    }
}
