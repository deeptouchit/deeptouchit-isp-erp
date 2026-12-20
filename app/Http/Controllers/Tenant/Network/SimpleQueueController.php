<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantRouter;
use App\Models\TenantSimpleQueue;
use App\Services\Network\MikrotikApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpleQueueController extends Controller
{
    protected MikrotikApiService $mikrotik;

    public function __construct(MikrotikApiService $mikrotik)
    {
        $this->mikrotik = $mikrotik;
    }

    protected function getTenant()
    {
        $user   = Auth::user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = \App\Models\Tenant::find($user->tenant_id);
        }
        if (!$tenant) abort(404, __('ISP Tenant record not found.'));
        return $tenant;
    }

    // ─── Listing ─────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $tenant  = $this->getTenant();
        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address', 'is_active']);
        $ipPools = TenantIpPool::where('tenant_id', $tenant->id)->where('status', '!=', 'disabled')->get(['id', 'name', 'pool_type', 'router_id']);

        $query = TenantSimpleQueue::where('tenant_id', $tenant->id)->with(['router', 'ipPool']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name',    'like', "%{$search}%")
                  ->orWhere('target', 'like', "%{$search}%")
                  ->orWhere('comment','like', "%{$search}%");
            });
        }
        if ($routerId = $request->input('router_id')) {
            $query->where('router_id', $routerId);
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->input('is_active'));
        }
        if ($request->filled('is_sync')) {
            $query->where('is_sync_mikrotik', (bool) $request->input('is_sync'));
        }

        $perPage = max(10, min(200, (int) $request->input('per_page', 25)));
        $queues  = $query->orderBy('name')->paginate($perPage)->withQueryString();

        // KPI strip
        $base       = TenantSimpleQueue::where('tenant_id', $tenant->id);
        $totalCount = (clone $base)->count();
        $activeCount= (clone $base)->where('is_active', true)->count();
        $syncCount  = (clone $base)->where('is_sync_mikrotik', true)->count();
        $disabledMt = (clone $base)->where('is_disabled_on_mikrotik', true)->count();

        $activeMoreCount = ($request->filled('is_active') ? 1 : 0) + ($request->filled('is_sync') ? 1 : 0);
        $isMoreOpen      = $activeMoreCount > 0;

        return view('tenant.network.queues', compact(
            'tenant', 'queues', 'routers', 'ipPools',
            'totalCount', 'activeCount', 'syncCount', 'disabledMt',
            'activeMoreCount', 'isMoreOpen'
        ));
    }

    public function create()
    {
        $tenant = $this->getTenant();
        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address', 'is_active']);
        $ipPools = TenantIpPool::where('tenant_id', $tenant->id)->where('status', '!=', 'disabled')->get(['id', 'name', 'pool_type', 'router_id']);

        return view('tenant.network.queues_create', compact('tenant', 'routers', 'ipPools'));
    }

    public function edit(TenantSimpleQueue $simpleQueue)
    {
        $tenant = $this->getTenant();
        abort_unless($simpleQueue->tenant_id === $tenant->id, 403);
        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address', 'is_active']);
        $ipPools = TenantIpPool::where('tenant_id', $tenant->id)->where('status', '!=', 'disabled')->get(['id', 'name', 'pool_type', 'router_id']);
        return view('tenant.network.queues_edit', compact('tenant', 'routers', 'ipPools', 'simpleQueue'));
    }

    public function queueTypes(TenantRouter $router)
    {
        $tenant = $this->getTenant();
        abort_unless($router->tenant_id === $tenant->id, 404);

        return response()->json($this->mikrotik->pullQueueTypes($router));
    }

    private function pushQueue(TenantSimpleQueue $queue): array
    {
        return $this->mikrotik->pushSimpleQueue(
            $queue->router, $queue->name, $queue->target,
            TenantSimpleQueue::kbpsToHuman((int) $queue->upload_limit_kbps),
            TenantSimpleQueue::kbpsToHuman((int) $queue->download_limit_kbps),
            null, null, null, $queue->priority ?? 8,
            $queue->parent_queue ?: null, $queue->comment ?: null,
            !$queue->is_active, $queue->queue_type
        );
    }

    // ─── Create ───────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'router_id'            => ['required', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'ip_pool_id'           => ['nullable', Rule::exists('tenant_ip_pools', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'name'                 => 'required|string|max:100',
            'target'               => 'required|string|max:200',
            'upload_limit_kbps'    => 'nullable|integer|min:0',
            'download_limit_kbps'  => 'nullable|integer|min:0',
            'burst_limit_up_kbps'  => 'nullable|integer|min:0',
            'burst_limit_down_kbps'=> 'nullable|integer|min:0',
            'burst_threshold_up_kbps'  => 'nullable|integer|min:0',
            'burst_threshold_down_kbps'=> 'nullable|integer|min:0',
            'burst_time_seconds'   => 'nullable|integer|min:0',
            'priority'             => 'nullable|integer|between:1,8',
            'parent_queue'         => 'nullable|string|max:100',
            'queue_type'           => 'required|string|max:100|regex:/^[a-zA-Z0-9_.-]+\/[a-zA-Z0-9_.-]+$/D',
            'comment'              => 'nullable|string|max:255',
        ]);

        // Ensure router belongs to tenant
        $router = TenantRouter::where('tenant_id', $tenant->id)->findOrFail($validated['router_id']);

        $validated['target'] = $this->canonicalTarget($validated['target']);
        $validated['queue_type'] = $this->validatedQueueType($router, $validated['queue_type'] ?? null);

        // Check unique name per tenant+router
        if (TenantSimpleQueue::where('tenant_id', $tenant->id)
                ->where('router_id', $router->id)
                ->where('name', $validated['name'])->exists()) {
            return response()->json(['success' => false, 'message' => __("Queue ':name' already exists on this router.", ['name' => $validated['name']])], 422);
        }

        $queue = TenantSimpleQueue::create([
            'tenant_id'                 => $tenant->id,
            'router_id'                 => $router->id,
            'ip_pool_id'                => $validated['ip_pool_id'] ?? null,
            'name'                      => $validated['name'],
            'target'                    => $validated['target'],
            'upload_limit_kbps'         => $validated['upload_limit_kbps'] ?? 0,
            'download_limit_kbps'       => $validated['download_limit_kbps'] ?? 0,
            'burst_limit_up_kbps'       => $validated['burst_limit_up_kbps'] ?? 0,
            'burst_limit_down_kbps'     => $validated['burst_limit_down_kbps'] ?? 0,
            'burst_threshold_up_kbps'   => $validated['burst_threshold_up_kbps'] ?? 0,
            'burst_threshold_down_kbps' => $validated['burst_threshold_down_kbps'] ?? 0,
            'burst_time_seconds'        => $validated['burst_time_seconds'] ?? 0,
            'priority'                  => $validated['priority'] ?? 8,
            'parent_queue'              => $validated['parent_queue'] ?? null,
            'queue_type'                => $validated['queue_type'],
            'comment'                   => $validated['comment'] ?? null,
            'is_active'                 => true,
            'is_sync_mikrotik'          => false,
        ]);

        $result = $this->pushQueue($queue);
        if (!$result['success']) {
            if (($result['state'] ?? null) !== 'unknown') $queue->delete();
            $message = $result['message'] ?? __('MikroTik queue creation failed.');
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->withInput()->withErrors(['queue' => $message]);
        }
        $queue->update(['is_sync_mikrotik' => true, 'mikrotik_id' => $result['mikrotik_id'] ?? null]);
        $message = __('Queue created and verified on MikroTik.');
        if (! $request->expectsJson()) {
            return redirect()->route('tenant.network.queues')->with('success', $message);
        }

        $queue->load('router:id,name', 'ipPool:id,name');
        return response()->json(['success' => true, 'message' => $message, 'queue' => $queue]);
    }

    // ─── Update ───────────────────────────────────────────────────────────────

    public function update(Request $request, TenantSimpleQueue $simpleQueue)
    {
        $tenant = $this->getTenant();
        if ($simpleQueue->tenant_id !== $tenant->id) abort(403);

        $validated = $request->validate([
            'name'                 => 'required|string|max:100',
            'target'               => 'required|string|max:200',
            'upload_limit_kbps'    => 'nullable|integer|min:0',
            'download_limit_kbps'  => 'nullable|integer|min:0',
            'burst_limit_up_kbps'  => 'nullable|integer|min:0',
            'burst_limit_down_kbps'=> 'nullable|integer|min:0',
            'burst_threshold_up_kbps'  => 'nullable|integer|min:0',
            'burst_threshold_down_kbps'=> 'nullable|integer|min:0',
            'burst_time_seconds'   => 'nullable|integer|min:0',
            'priority'             => 'nullable|integer|between:1,8',
            'parent_queue'         => 'nullable|string|max:100',
            'comment'              => 'nullable|string|max:255',
            'ip_pool_id'           => ['nullable', Rule::exists('tenant_ip_pools', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'queue_type'           => 'required|string|max:100|regex:/^[a-zA-Z0-9_.-]+\/[a-zA-Z0-9_.-]+$/D',
        ]);

        $validated['target'] = $this->canonicalTarget($validated['target']);
        $validated['queue_type'] = $this->validatedQueueType($simpleQueue->router, $validated['queue_type'] ?? null);

        $previous = $simpleQueue->getOriginal();
        $simpleQueue->update(array_merge($validated, ['is_sync_mikrotik' => false]));
        $result = $this->pushQueue($simpleQueue->fresh('router'));
        if (!$result['success']) {
            $simpleQueue->fill($previous)->save();
            $message = $result['message'] ?? __('MikroTik queue update failed.');
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->withInput()->withErrors(['queue' => $message]);
        }
        $simpleQueue->update(['is_sync_mikrotik' => true, 'mikrotik_id' => $result['mikrotik_id'] ?? $simpleQueue->mikrotik_id]);

        $message = __('Queue updated and verified on MikroTik.');
        if (! $request->expectsJson()) {
            return redirect()->route('tenant.network.queues')->with('success', $message);
        }

        $simpleQueue->load('router:id,name', 'ipPool:id,name');
        return response()->json(['success' => true, 'message' => $message, 'queue' => $simpleQueue->fresh()]);
    }

    // ─── Delete ───────────────────────────────────────────────────────────────

    public function destroy(Request $request, TenantSimpleQueue $simpleQueue)
    {
        $tenant = $this->getTenant();
        if ($simpleQueue->tenant_id !== $tenant->id) abort(403);

        // If synced, also remove from MikroTik
        if ($simpleQueue->is_sync_mikrotik && $simpleQueue->router) {
            $res = $this->mikrotik->deleteSimpleQueue($simpleQueue->router, $simpleQueue->mikrotik_id ?: $simpleQueue->name);
            if (!$res['success']) {
                return response()->json(['success' => false, 'message' => __('MikroTik delete failed: :err', ['err' => $res['message']])], 500);
            }
        }

        $simpleQueue->delete();

        return response()->json(['success' => true, 'message' => __('Queue deleted.')]);
    }

    // ─── Sync single queue to MikroTik ───────────────────────────────────────

    public function sync(Request $request, TenantSimpleQueue $simpleQueue)
    {
        $tenant = $this->getTenant();
        if ($simpleQueue->tenant_id !== $tenant->id) abort(403);

        if (!$simpleQueue->router_id || !$simpleQueue->router) {
            return response()->json(['success' => false, 'message' => __('No MikroTik router assigned.')], 422);
        }

        $result = $this->pushQueue($simpleQueue);

        if ($result['success']) {
            $simpleQueue->update([
                'is_sync_mikrotik'    => true,
                'mikrotik_id'         => $result['mikrotik_id'] ?? $simpleQueue->mikrotik_id,
                'is_disabled_on_mikrotik' => !$simpleQueue->is_active,
            ]);
        }

        $safeQueue = $simpleQueue->fresh()->load(['router:id,name', 'ipPool:id,name']);
        return response()->json(['success' => $result['success'], 'message' => $result['message'], 'queue' => $safeQueue]);
    }

    // ─── Toggle active / disable ─────────────────────────────────────────────

    public function toggleStatus(Request $request, TenantSimpleQueue $simpleQueue)
    {
        $tenant = $this->getTenant();
        if ($simpleQueue->tenant_id !== $tenant->id) abort(403);

        $newActive = !$simpleQueue->is_active;
        $wasSynced = $simpleQueue->is_sync_mikrotik && $simpleQueue->router;
        $simpleQueue->update(['is_active' => $newActive, 'is_sync_mikrotik' => false]);

        // Push disable/enable to MikroTik if previously synced
        $mtMsg = '';
        if ($wasSynced) {
            $res   = $this->mikrotik->toggleSimpleQueue($simpleQueue->router, $simpleQueue->mikrotik_id ?: $simpleQueue->name, !$newActive);
            $mtMsg = ' ' . ($res['success'] ? __('Applied on MikroTik.') : __('MikroTik update failed: :err', ['err' => $res['message']]));
            if ($res['success']) {
                $simpleQueue->update(['is_disabled_on_mikrotik' => !$newActive]);
            }
        }

        return response()->json([
            'success'   => true,
            'is_active' => $newActive,
            'message'   => ($newActive ? __('Queue enabled.') : __('Queue disabled.')) . $mtMsg,
        ]);
    }

    // ─── Sync All (batch push all un-synced to MikroTik) ─────────────────────

    public function syncAll(Request $request)
    {
        $tenant = $this->getTenant();

        $queues = TenantSimpleQueue::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with('router')
            ->get();

        if ($queues->isEmpty()) {
            return response()->json(['success' => false, 'message' => __('No active queues to sync.')]);
        }

        $synced = $failed = 0;
        $errors = [];

        foreach ($queues as $queue) {
            if (!$queue->router_id || !$queue->router) {
                continue;
            }

            $upLimit   = TenantSimpleQueue::kbpsToHuman($queue->upload_limit_kbps);
            $downLimit = TenantSimpleQueue::kbpsToHuman($queue->download_limit_kbps);

            $burstLimit = $burstThreshold = $burstTime = null;
            if ($queue->burst_limit_up_kbps > 0 || $queue->burst_limit_down_kbps > 0) {
                $burstLimit     = TenantSimpleQueue::kbpsToHuman($queue->burst_limit_up_kbps) . '/' . TenantSimpleQueue::kbpsToHuman($queue->burst_limit_down_kbps);
                $burstThreshold = TenantSimpleQueue::kbpsToHuman($queue->burst_threshold_up_kbps) . '/' . TenantSimpleQueue::kbpsToHuman($queue->burst_threshold_down_kbps);
                $burstTime      = $queue->burst_time_seconds . 's/' . $queue->burst_time_seconds . 's';
            }

            $result = $this->mikrotik->pushSimpleQueue(
                $queue->router,
                $queue->name,
                $queue->target,
                $upLimit,
                $downLimit,
                $burstLimit,
                $burstThreshold,
                $burstTime,
                $queue->priority ?? 8,
                $queue->parent_queue ?: null,
                $queue->comment ?: null,
                false,
                $queue->queue_type
            );

            if ($result['success']) {
                $queue->update([
                    'is_sync_mikrotik'        => true,
                    'mikrotik_id'             => $result['mikrotik_id'] ?? $queue->mikrotik_id,
                    'is_disabled_on_mikrotik' => false,
                ]);
                $synced++;
            } else {
                $failed++;
                $errors[] = "{$queue->name}: {$result['message']}";
                Log::warning("SimpleQueue syncAll failed for #{$queue->id} ({$queue->name}): " . $result['message']);
            }
        }

        $message = __(':synced queue(s) synced to MikroTik.', ['synced' => $synced]);
        if ($failed > 0) {
            $message .= ' ' . __(':failed failed.', ['failed' => $failed]);
        }

        return response()->json([
            'success' => $synced > 0,
            'message' => $message,
            'synced'  => $synced,
            'failed'  => $failed,
            'errors'  => $errors,
        ]);
    }

    // ─── Import from MikroTik ────────────────────────────────────────────────

    public function importFromMikrotik(Request $request)
    {
        $tenant = $this->getTenant();
        $validated = $request->validate(['router_id' => 'required|exists:tenant_routers,id']);
        $router    = TenantRouter::where('tenant_id', $tenant->id)->findOrFail($validated['router_id']);

        $res = $this->mikrotik->pullSimpleQueues($router);
        if (!$res['success']) {
            return response()->json(['success' => false, 'message' => $res['message'] ?? __('Failed to pull queues from MikroTik.')], 500);
        }

        $imported = $updated = 0;

        foreach ($res['queues'] as $q) {
            $name = $q['name'];
            if (empty($name)) continue;

            // Parse max-limit
            $upStr   = $q['upload_limit'] ?? '0';
            $downStr = $q['download_limit'] ?? '0';
            $upKbps   = TenantSimpleQueue::humanToKbps($upStr);
            $downKbps = TenantSimpleQueue::humanToKbps($downStr);
            [$queueTypeUp, $queueTypeDown] = array_pad(explode('/', $q['queue_type'] ?? '', 2), 2, '');
            $upKbps = $upKbps > 0 ? $upKbps : TenantSimpleQueue::speedFromQueueType($queueTypeUp);
            $downKbps = $downKbps > 0 ? $downKbps : TenantSimpleQueue::speedFromQueueType($queueTypeDown);

            $existing = TenantSimpleQueue::where('tenant_id', $tenant->id)
                ->where('router_id', $router->id)
                ->where('name', $name)
                ->first();

            $data = [
                'target'              => $q['target'] ?? '',
                'upload_limit_kbps'   => $upKbps,
                'download_limit_kbps' => $downKbps,
                'priority'            => $q['priority'] ?? 8,
                'parent_queue'        => $q['parent'] ?? null,
                'comment'             => $q['comment'] ?? null,
                'queue_type'          => $q['queue_type'] ?? null,
                'mikrotik_id'         => $q['mikrotik_id'] ?? null,
                'is_sync_mikrotik'    => true,
                'is_active'           => !($q['disabled'] ?? false),
                'is_disabled_on_mikrotik' => $q['disabled'] ?? false,
            ];

            if ($existing) {
                $existing->update($data);
                $updated++;
            } else {
                TenantSimpleQueue::create(array_merge($data, [
                    'tenant_id' => $tenant->id,
                    'router_id' => $router->id,
                    'name'      => $name,
                ]));
                $imported++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('Import complete from :router: :i new, :u updated.', ['router' => $router->name, 'i' => $imported, 'u' => $updated]),
            'imported' => $imported,
            'updated'  => $updated,
        ]);
    }

    protected function validatedQueueType(TenantRouter $router, ?string $queueType): ?string
    {
        if (!$queueType) {
            return null;
        }

        [$upload, $download] = array_pad(explode('/', $queueType, 2), 2, '');
        if (!preg_match('/^UP_[A-Za-z0-9_.-]+$/', $upload) || !preg_match('/^DN_[A-Za-z0-9_.-]+$/', $download)) {
            throw ValidationException::withMessages(['queue_type' => __('Upload Queue Type must start with UP_ and Download Queue Type must start with DN_.')]);
        }
        $available = collect($this->mikrotik->pullQueueTypes($router)['queue_types'] ?? [])
            ->pluck('name')->all();
        abort_unless(in_array($upload, $available, true) && in_array($download, $available, true), 422, __('Selected MikroTik queue type is unavailable.'));

        return $upload . '/' . $download;
    }

    protected function canonicalTarget(string $target): string
    {
        $target = trim($target);
        if (!preg_match('/^(\d{1,3}(?:\.\d{1,3}){3})\/(\d|[12]\d|3[0-2])$/', $target, $match)
            || filter_var($match[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw ValidationException::withMessages(['target' => __('Target must be a valid IPv4 CIDR such as 10.100.0.0/22.')]);
        }
        return $match[1] . '/' . (int) $match[2];
    }
}
