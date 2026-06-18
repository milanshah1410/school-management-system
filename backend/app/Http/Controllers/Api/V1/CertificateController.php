<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $records = Certificate::with(['student.user:id,name', 'issuedBy:id,name'])
            ->when($request->type, fn($q, $t) => $q->where('type', $t))
            ->when($request->student_id, fn($q, $s) => $q->where('student_id', $s))
            ->when($request->search, function ($q, $s) {
                $q->where('certificate_number', 'like', "%$s%")
                  ->orWhereHas('student.user', fn($sq) => $sq->where('name', 'like', "%$s%"));
            })
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($records);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'type'       => 'required|in:bonafide,leaving,character,migration,other',
            'issue_date' => 'required|date',
        ]);

        $year   = date('Y');
        $count  = Certificate::whereYear('created_at', $year)->count() + 1;
        $number = 'CERT/' . $year . '/' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $cert = Certificate::create([
            'student_id'         => $request->student_id,
            'type'               => $request->type,
            'certificate_number' => $number,
            'issue_date'         => $request->issue_date,
            'purpose'            => $request->purpose,
            'issued_by'          => $request->user()->id,
        ]);

        return $this->created($cert->load(['student.user:id,name', 'issuedBy:id,name']));
    }

    public function show(int $id): JsonResponse
    {
        $cert = Certificate::with(['student.user', 'student.schoolClass', 'issuedBy:id,name'])->find($id);
        if (! $cert) return $this->notFound('Certificate not found.');
        return $this->success($cert);
    }

    public function destroy(int $id): JsonResponse
    {
        $cert = Certificate::find($id);
        if (! $cert) return $this->notFound('Certificate not found.');
        $cert->delete();
        return $this->success(null, 'Certificate deleted.');
    }

    public function stats(): JsonResponse
    {
        $types = ['bonafide', 'leaving', 'character', 'migration', 'other'];
        $counts = [];
        foreach ($types as $type) {
            $counts[$type] = Certificate::where('type', $type)->count();
        }
        return $this->success([
            'total'      => Certificate::count(),
            'this_month' => Certificate::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'by_type'    => $counts,
        ]);
    }
}
