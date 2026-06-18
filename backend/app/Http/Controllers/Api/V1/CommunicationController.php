<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommunicationController extends Controller
{
    // ── Message Templates ─────────────────────────────────────────────

    public function templates(Request $request): JsonResponse
    {
        $templates = DB::table('message_templates')
            ->when($request->type, fn($q, $t) => $q->where('type', $t))
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return $this->success($templates);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $request->validate([
            'name'    => 'required|string|max:100',
            'type'    => 'required|in:sms,email,push',
            'subject' => 'nullable|string|max:255',
            'body'    => 'required|string',
        ]);

        $id = DB::table('message_templates')->insertGetId([
            'name'       => $request->name,
            'type'       => $request->type,
            'subject'    => $request->subject,
            'body'       => $request->body,
            'created_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->created(DB::table('message_templates')->find($id));
    }

    public function destroyTemplate(int $id): JsonResponse
    {
        DB::table('message_templates')->where('id', $id)->delete();
        return $this->success(null, 'Template deleted.');
    }

    // ── Send bulk message ─────────────────────────────────────────────

    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'type'      => 'required|in:sms,email,push',
            'audience'  => 'required|in:all_students,all_teachers,all_parents,specific',
            'subject'   => 'nullable|string',
            'message'   => 'required|string',
        ]);

        // Log message in history
        $logId = DB::table('message_logs')->insertGetId([
            'type'       => $request->type,
            'audience'   => $request->audience,
            'subject'    => $request->subject,
            'message'    => $request->message,
            'status'     => 'queued',
            'sent_by'    => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // In a real app: dispatch a queue job here
        // Queue::push(new SendBulkMessageJob($logId));
        DB::table('message_logs')->where('id', $logId)->update(['status' => 'sent']);

        return $this->success(['log_id' => $logId], 'Message queued for delivery.');
    }

    public function history(Request $request): JsonResponse
    {
        $history = DB::table('message_logs')
            ->when($request->type, fn($q, $t) => $q->where('type', $t))
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return $this->success($history);
    }
}
