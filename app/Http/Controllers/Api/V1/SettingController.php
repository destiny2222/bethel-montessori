<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertSettingRequest;
use App\Http\Resources\SettingResource;
use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    /**
     * Display the global settings and the settings of the user's accessible branches.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Setting::class);

        $query = Setting::query()->where(function ($settings) use ($request): void {
            $settings->accessibleBy($request->user())
                ->orWhereNull('branch_id');
        });

        if ($request->filled('group')) {
            $query->where('group', $request->string('group'));
        }

        return $this->successResponse(
            SettingResource::collection($query->orderBy('group')->orderBy('key')->get()),
            'Settings retrieved successfully.',
        );
    }

    /**
     * Create or update settings for a branch.
     */
    public function upsert(UpsertSettingRequest $request): JsonResponse
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        Gate::authorize('update', [Setting::class, $branchId]);

        $saved = [];

        foreach ($request->validated('settings') as $item) {
            $existing = Setting::query()
                ->where('branch_id', $branchId)
                ->where('key', $item['key'])
                ->first();

            $oldValue = $existing?->value;

            $setting = Setting::query()->updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'key' => $item['key'],
                ],
                [
                    'group' => $item['group'] ?? ($existing?->group ?? 'general'),
                    'value' => $item['value'],
                ],
            );

            AuditLogService::record(
                action: 'setting.updated',
                auditable: $setting,
                actor: $request->user(),
                oldValues: ['key' => $item['key'], 'value' => $oldValue],
                newValues: ['key' => $item['key'], 'value' => $setting->value],
                branchId: $branchId,
            );

            $saved[] = $setting;
        }

        return $this->successResponse(
            SettingResource::collection(collect($saved)),
            'Settings saved successfully.',
        );
    }
}
