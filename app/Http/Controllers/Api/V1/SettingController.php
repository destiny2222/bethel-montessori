<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertSettingRequest;
use App\Http\Resources\SettingResource;
use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Setting::class);

        $query = Setting::query();

        if ($request->filled('group')) {
            $query->where('group', $request->string('group'));
        }

        return SettingResource::collection($query->orderBy('group')->orderBy('key')->get());
    }

    public function upsert(UpsertSettingRequest $request): AnonymousResourceCollection
    {
        $branchId = $request->input('branch_id')
            ?? (app()->bound('current_branch_id') ? app('current_branch_id') : $request->user()?->branch_id);

        Gate::authorize('update', [Setting::class, $branchId]);

        $saved = [];

        foreach ($request->validated('settings') as $item) {
            $existing = Setting::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->where('key', $item['key'])
                ->first();

            $oldValue = $existing?->value;

            $setting = Setting::withoutGlobalScopes()->updateOrCreate(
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

        return SettingResource::collection(collect($saved));
    }
}
