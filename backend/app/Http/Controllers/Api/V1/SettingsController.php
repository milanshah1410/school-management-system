<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $group = $request->input('group');
        $settings = SchoolSetting::when($group, fn($q) => $q->where('group', $group))->get()
            ->groupBy('group')
            ->map(fn($items) => $items->pluck('value', 'key'));

        return $this->success($settings);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate(['settings' => 'required|array']);

        foreach ($request->settings as $key => $value) {
            SchoolSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $request->input('group', 'general')]
            );
        }

        return $this->success(null, 'Settings updated successfully.');
    }
}
