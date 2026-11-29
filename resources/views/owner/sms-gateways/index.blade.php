@extends('owner.layouts.app')
@section('page-title', 'SMS Gateway Registry')
@section('content')
<div class="space-y-3" x-data="gatewayPage()">
    <nav aria-label="{{ __('SMS access settings') }}" class="flex flex-wrap items-center gap-3 text-xs">
        <a href="{{ route('owner.plans.index') }}" class="font-semibold text-cyan-700 hover:underline">{{ __('Manage plan SMS quotas') }}</a>
        <a href="{{ route('owner.tenants.index') }}" class="font-semibold text-cyan-700 hover:underline">{{ __('Manage tenant SMS access') }}</a>
    </nav>
    <div class="flex justify-end items-center gap-1.5 flex-wrap">
        <button type="button" @click="showTestModal=true" class="h-[34px] px-3 rounded-lg bg-emerald-600 text-white text-xs font-semibold"><i class="fas fa-paper-plane mr-1"></i>Live Test SMS</button><a href="{{ route('owner.sms-gateways.balance') }}" class="h-[34px] px-3 rounded-lg bg-amber-500 text-white text-xs font-semibold flex items-center"><i class="fas fa-wallet mr-1"></i>Refresh Balance</a><button type="button" @click="openCreate()" class="h-[34px] px-3 rounded-lg bg-cyan-600 text-white text-xs font-semibold"><i class="fas fa-plus mr-1"></i>Add Gateway</button>
    </div>
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Gateways" :value="$gateways->count()" icon="fa-tower-broadcast" theme="slate" />
        <x-owner.kpi-card title="Active Gateway" :value="$activeGateway?->name ?? 'Not set'" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Providers" :value="$allGateways->pluck('provider')->unique()->count()" icon="fa-layer-group" theme="slate" />
        <x-owner.kpi-card title="Configured Keys" :value="$allGateways->filter(fn($g) => !empty($g->credentials['api_key'] ?? null))->count()" icon="fa-key" theme="slate" />
        <x-owner.kpi-card title="Total SMS" :value="number_format($totalSmsCount)" icon="fa-comment-dots" theme="cyan" />
        <x-owner.kpi-card title="Total Balance" :value="number_format($totalGatewayBalance, 2)" icon="fa-wallet" theme="amber" />
    </div>
    <x-owner.filter-toolbar action="{{ route('owner.sms-gateways.index') }}" reset-url="{{ route('owner.sms-gateways.index') }}" form-id="owner-sms-gateways-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" value="{{ request('search') }}" placeholder="Search gateway, provider or sender..." class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="provider" aria-label="SMS provider" class="h-[34px] w-full md:w-36 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="">All Providers</option>
                @foreach(\App\Services\SmsService::supportedProviders() as $provider)
                    <option value="{{ $provider }}" {{ request('provider') === $provider ? 'selected' : '' }}>{{ strtoupper($provider) }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="SMS gateway status" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>
    <section class="bg-white rounded-lg border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200"><h2 class="text-xs font-bold text-slate-800">Configured gateways</h2></div>
        <x-owner.table-shell
            :has-rows="$gateways->isNotEmpty()"
            empty-title="No SMS gateways found"
            empty-message="Add an SMS gateway to start sending messages."
            empty-icon="fa-comment-sms"
        >
        <div class="overflow-visible"><table class="saas-table"><thead><tr><th class="text-left">Gateway</th><th class="text-center">Provider</th><th class="text-center">Sender ID</th><th class="text-center">Balance</th><th class="text-center">Per SMS</th><th class="text-center no-sort">Status</th><th class="text-center no-sort">Action</th></tr></thead><tbody>
        @foreach($gateways as $gateway)
            <tr><td class="text-center font-mono text-slate-400">{{ $loop->iteration }}</td><td class="text-left font-semibold">{{ $gateway->name }}</td><td class="text-center font-mono uppercase">{{ $gateway->provider }}</td><td class="text-center font-mono">{{ $gateway->sender_id ?: '—' }}</td><td class="text-right font-mono">{{ $gateway->last_balance !== null ? number_format((float)$gateway->last_balance,2) : '—' }}</td><td class="text-right font-mono">{{ number_format((float)$gateway->rate_per_part,4) }}</td><td class="text-right font-mono">{{ number_format($gateway->sms_count) }}</td><td class="text-center">@if($gateway->is_active)<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Active</span>@else<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-semibold">Inactive</span>@endif</td><td class="text-center"><details class="gateway-action relative inline-block"><summary class="list-none cursor-pointer w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 flex items-center justify-center"><i class="fas fa-ellipsis-v text-[11px]"></i></summary><div class="gateway-action-menu fixed z-[60] w-44 p-1.5 bg-white border border-slate-200 rounded-xl shadow-xl text-left"><button type="button" onclick="showGatewayDetails(this)" class="gateway-action-item text-slate-700 hover:bg-slate-50"><i class="fas fa-circle-info text-blue-600"></i><span>Details</span></button><button type="button" @click="openEdit({{ Js::from(['id'=>$gateway->id,'name'=>$gateway->name,'provider'=>$gateway->provider,'sender_id'=>$gateway->sender_id,'custom_url'=>$gateway->custom_url,'is_active'=>$gateway->is_active,'action'=>route('owner.sms-gateways.gateway.update',$gateway)]) }});$el.closest('details').open=false" class="gateway-action-item text-slate-700 hover:bg-slate-50"><i class="fas fa-pen text-cyan-600"></i><span>Edit</span></button>@if(!$gateway->is_active)<form method="POST" action="{{ route('owner.sms-gateways.gateway.activate',$gateway) }}">@csrf<button class="gateway-action-item text-emerald-700 hover:bg-emerald-50"><i class="fas fa-toggle-on"></i><span>Activate</span></button></form>@else<form method="POST" action="{{ route('owner.sms-gateways.gateway.deactivate',$gateway) }}">@csrf<button class="gateway-action-item text-amber-700 hover:bg-amber-50"><i class="fas fa-toggle-off"></i><span>Deactivate</span></button></form>@endif<form method="POST" action="{{ route('owner.sms-gateways.gateway.delete',$gateway) }}">@csrf @method('DELETE')<button type="button" onclick="confirmGatewayDelete(event,this)" class="gateway-action-item text-rose-700 hover:bg-rose-50"><i class="fas fa-trash"></i><span>Delete</span></button></form></div></details></td></tr>
        @endforeach
        </tbody></table></div>
        </x-owner.table-shell>
    </section>
    <div x-show="showGatewayModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 flex items-center justify-center p-4"><div @click.outside="showGatewayModal=false" class="bg-white rounded-xl shadow-2xl w-full max-w-xl overflow-hidden"><div class="px-4 py-3 bg-slate-50 border-b flex justify-between"><h2 class="text-sm font-bold" x-text="editingGateway?'Edit SMS Gateway':'Add SMS Gateway'"></h2><button @click="showGatewayModal=false" type="button"><i class="fas fa-times"></i></button></div><form method="POST" :action="gatewayAction" class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3">@csrf<input type="hidden" name="_method" value="PUT" x-bind:disabled="!editingGateway"><input name="name" x-model="form.name" required class="h-[34px] px-2.5 rounded-lg border text-xs" placeholder="Gateway name"><select name="provider" x-model="form.provider" class="h-[34px] px-2.5 rounded-lg border text-xs">@foreach(\App\Services\SmsService::supportedProviders() as $provider)<option value="{{ $provider }}">{{ strtoupper($provider) }}</option>@endforeach</select><input name="sender_id" x-model="form.sender_id" class="h-[34px] px-2.5 rounded-lg border text-xs" placeholder="Sender ID"><input name="api_key" x-model="form.api_key" class="h-[34px] px-2.5 rounded-lg border text-xs" placeholder="API key"><input name="rate_per_part" x-model="form.rate_per_part" type="number" step="0.0001" min="0" class="h-[34px] px-2.5 rounded-lg border text-xs" placeholder="Per SMS price"><input name="custom_url" x-model="form.custom_url" class="h-[34px] px-2.5 rounded-lg border text-xs" placeholder="Custom URL"><input name="sms_api_url" x-model="form.sms_api_url" class="h-[34px] px-2.5 rounded-lg border text-xs" placeholder="SMS API URL"><input name="balance_api_url" x-model="form.balance_api_url" class="h-[34px] px-2.5 rounded-lg border text-xs md:col-span-2" placeholder="Balance API URL"><label class="md:col-span-2 flex items-center gap-2 text-xs"><input type="checkbox" name="is_active" value="1" x-model="form.is_active"> Set as active gateway</label><div class="md:col-span-2 flex justify-end gap-2"><button type="button" @click="showGatewayModal=false" class="px-3 py-1.5 rounded-lg border text-xs">Cancel</button><button class="px-4 py-1.5 rounded-lg bg-cyan-600 text-white text-xs font-semibold" x-text="editingGateway?'Save changes':'Add gateway'"></button></div></form></div></div>
    <div x-show="showTestModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 flex items-center justify-center p-4"><div @click.outside="showTestModal=false" class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden"><div class="px-4 py-3 bg-slate-50 border-b flex justify-between"><h2 class="text-sm font-bold">Live Test SMS</h2><button @click="showTestModal=false" type="button"><i class="fas fa-times"></i></button></div><form method="POST" action="{{ route('owner.sms-gateways.test') }}" class="p-4 space-y-3">@csrf<input name="test_phone" required class="w-full h-[34px] px-3 rounded-lg border text-xs" placeholder="017XXXXXXXX"><textarea name="test_message" required maxlength="500" rows="4" class="w-full px-3 py-2 rounded-lg border text-xs" placeholder="Test message"></textarea><div class="flex justify-end gap-2"><button type="button" @click="showTestModal=false" class="px-3 py-1.5 rounded-lg border text-xs">Cancel</button><button class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Send test SMS</button></div></form></div></div>
</div>
@endsection
@push('scripts')
<script>function gatewayPage(){return{showTestModal:false,showGatewayModal:false,editingGateway:false,gatewayAction:'',form:{name:'',provider:'bulksmsbd',sender_id:'',api_key:'',custom_url:'',sms_api_url:'',balance_api_url:'',rate_per_part:'',is_active:false},openCreate(){this.editingGateway=false;this.gatewayAction='{{ route('owner.sms-gateways.store') }}';this.form={name:'',provider:'bulksmsbd',sender_id:'',api_key:'',custom_url:'',sms_api_url:'',balance_api_url:'',rate_per_part:'',is_active:false};this.showGatewayModal=true},openEdit(g){this.editingGateway=true;this.gatewayAction=g.action;this.form={name:g.name,provider:g.provider,sender_id:g.sender_id||'',api_key:'',custom_url:g.custom_url||'',sms_api_url:g.sms_api_url||'',balance_api_url:g.balance_api_url||'',rate_per_part:g.rate_per_part||'',is_active:g.is_active};this.showGatewayModal=true}}}function confirmGatewayDelete(e,b){e.preventDefault();const f=b.closest('form');if(window.Swal){Swal.fire({title:'Delete gateway?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e11d48',confirmButtonText:'Delete'}).then(r=>{if(r.isConfirmed)f.submit()})}else if(confirm('Delete this gateway?'))f.submit()}document.addEventListener('click',function(e){const s=e.target.closest('summary');document.querySelectorAll('details').forEach(function(d){if(!s||d!==s.parentElement)d.open=false});if(s){e.preventDefault();const d=s.parentElement;d.open=true;const m=d.querySelector(':scope > div');if(m){const r=s.getBoundingClientRect();m.style.position='fixed';m.style.top=(r.bottom+2)+'px';m.style.right=Math.max(10,window.innerWidth-r.right)+'px';m.style.left='auto';m.style.zIndex='60';}}});window.addEventListener('scroll',function(){document.querySelectorAll('details[open]').forEach(function(d){d.open=false})},{passive:true});document.querySelectorAll('details').forEach(function(d){const s=[...d.querySelectorAll('span')].find(x=>x.textContent.trim()==='Active now');const del=d.querySelector('form[action*="/delete"]');if(s&&del){const f=document.createElement('form');f.method='POST';f.action=del.action.replace('/delete','/deactivate');f.innerHTML='<input type="hidden" name="_token" value="'+document.querySelector('meta[name=csrf-token]')?.content+'"><button class="w-full px-2 py-1.5 text-left text-[10px] text-amber-700 hover:bg-amber-50"><i class="fas fa-toggle-off w-4"></i>Deactivate</button>';s.replaceWith(f);}});document.querySelectorAll('details').forEach(function(d){const row=d.closest('tr'),cells=row?row.querySelectorAll('td'):[];const menu=d.querySelector(':scope > div');if(!menu||menu.querySelector('.gateway-details-btn'))return;const b=document.createElement('button');b.type='button';b.className='gateway-details-btn w-full px-2 py-1.5 text-left text-[10px] text-slate-700 hover:bg-slate-50';b.innerHTML='<i class="fas fa-circle-info w-4 text-blue-600"></i>Details';b.onclick=function(){if(window.Swal){Swal.fire({title:cells[1]?.innerText||'Gateway details',html:'<div style="text-align:left;font-size:12px;line-height:1.8"><b>Provider:</b> '+(cells[2]?.innerText||'—')+'<br><b>Sender ID:</b> '+(cells[3]?.innerText||'—')+'<br><b>Balance:</b> '+(cells[4]?.innerText||'—')+'<br><b>Per SMS:</b> '+(cells[5]?.innerText||'—')+'<br><b>Total SMS:</b> '+(cells[6]?.innerText||'—')+'<br><b>Status:</b> '+(cells[7]?.innerText||'—')+'</div>',confirmButtonText:'Close'})}d.open=false};menu.prepend(b)});</script>
<script>
document.querySelectorAll('details').forEach(function (details) {
    const menu = details.querySelector(':scope > div');
    const row = details.closest('tr');
    if (menu) {
        menu.style.width = '190px';
        menu.style.minWidth = '190px';
        menu.style.padding = '6px';
        menu.style.borderRadius = '10px';
        menu.style.boxShadow = '0 12px 30px rgba(15,23,42,.16)';
    }
    if (row && menu && row.cells[7]?.innerText.trim() === 'Active' && !menu.querySelector('.deactivate-action')) {
        const activeText = [...menu.querySelectorAll('span')].find(el => el.innerText.trim() === 'Active now');
        const deleteForm = menu.querySelector('form[action*="/delete"]');
        if (activeText && deleteForm) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = deleteForm.action.replace('/delete', '/deactivate');
            form.className = 'deactivate-action';
            form.innerHTML = '<input type="hidden" name="_token" value="' + (document.querySelector('meta[name="csrf-token"]')?.content || '') + '"><button type="submit" class="w-full px-2 py-1.5 rounded-md text-left text-[10px] text-amber-700 hover:bg-amber-50"><i class="fas fa-toggle-off w-4"></i>Deactivate</button>';
            activeText.replaceWith(form);
        }
    }
});
</script>
<style>
    .gateway-action-menu { width: 176px; min-width: 176px; padding: 6px; }
    .gateway-action-item { display: flex; width: 100%; min-height: 30px; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 6px; text-align: left; font-size: 10px; line-height: 1.25; }
    .gateway-action-item > i { width: 14px; flex: 0 0 14px; text-align: center; }
    .gateway-action-item span { flex: 1 1 auto; white-space: nowrap; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.gateway-action-menu').forEach(function (menu) {
        const detailButtons = [...menu.querySelectorAll('button')].filter(function (button) {
            return button.textContent.trim() === 'Details';
        });
        detailButtons.forEach(function (button, index) {
            if (index > 0) button.remove();
        });
    });
});
function showGatewayDetails(button) {
    const cells = button.closest('tr')?.querySelectorAll('td') || [];
    if (window.Swal) {
        Swal.fire({
            title: cells[1]?.innerText || 'Gateway details',
            html: '<div style="text-align:left;font-size:12px;line-height:1.8"><b>Provider:</b> ' + (cells[2]?.innerText || '—') + '<br><b>Sender ID:</b> ' + (cells[3]?.innerText || '—') + '<br><b>Balance:</b> ' + (cells[4]?.innerText || '—') + '<br><b>Per SMS:</b> ' + (cells[5]?.innerText || '—') + '<br><b>Total SMS:</b> ' + (cells[6]?.innerText || '—') + '<br><b>Status:</b> ' + (cells[7]?.innerText || '—') + '</div>',
            confirmButtonText: 'Close'
        });
    }
    button.closest('details')?.removeAttribute('open');
}
</script>
<script>
@php
    $smsGatewayEditFields = $gateways->mapWithKeys(function ($gateway) {
        return [(string) $gateway->id => [
            'sms_api_url' => $gateway->sms_api_url,
            'balance_api_url' => $gateway->balance_api_url,
            'rate_per_part' => $gateway->rate_per_part,
        ]];
    })->toJson();
@endphp
window.smsGatewayEditFields = {!! $smsGatewayEditFields !!};

const originalGatewayPage = window.gatewayPage;
if (typeof originalGatewayPage === 'function') {
    window.gatewayPage = function () {
        const page = originalGatewayPage();
        const originalOpenEdit = page.openEdit;
        page.openEdit = function (gateway) {
            const fields = window.smsGatewayEditFields?.[gateway.id] || {};
            originalOpenEdit.call(this, { ...gateway, ...fields });
        };
        return page;
    };
}
</script>
@endpush
