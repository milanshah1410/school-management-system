<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Notice::with('createdBy')
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->search, fn($q, $s) => $q->where('title', 'like', "%$s%"))
            ->orderByDesc('is_pinned')
            ->latest('publish_date');

        return $this->success($query->paginate($request->input('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:191',
            'content' => 'required|string',
            'publish_date' => 'required|date',
            'target_audience' => 'nullable|array',
        ]);

        $notice = Notice::create(array_merge(
            $request->only(['title', 'content', 'notice_number', 'publish_date', 'expiry_date', 'target_audience', 'target_classes', 'is_pinned']),
            ['created_by' => $request->user()->id, 'status' => $request->input('status', 'published')]
        ));

        return $this->created($notice);
    }

    public function show(int $id): JsonResponse
    {
        $notice = Notice::with(['createdBy', 'attachments'])->find($id);
        return $notice ? $this->success($notice) : $this->notFound('Notice not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $notice = Notice::find($id);
        if (! $notice) {
            return $this->notFound('Notice not found.');
        }

        $notice->update($request->only(['title', 'content', 'publish_date', 'expiry_date', 'target_audience', 'target_classes', 'is_pinned', 'status']));
        return $this->success($notice->fresh());
    }

    public function destroy(int $id): JsonResponse
    {
        $notice = Notice::find($id);
        if (! $notice) {
            return $this->notFound('Notice not found.');
        }
        $notice->delete();
        return $this->success(null, 'Notice deleted successfully.');
    }
}
