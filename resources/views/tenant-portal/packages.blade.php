@extends('tenant-portal.layouts.app')

@section('title', __('প্যাকেজ') . ' - ' . $brandName)

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('ইন্টারনেট প্যাকেজসমূহ') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('আপনার প্রয়োজন অনুযায়ী সেরা প্যাকেজটি বেছে নিন') }}</p>
    </div>

    @if($packages->isEmpty())
        <div class="rounded-xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
            {{ __('বর্তমানে কোনো সক্রিয় প্যাকেজ পাওয়া যায়নি।') }}
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($packages as $pkg)
                <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">{{ __('ফাইবার ব্রডব্যান্ড') }}</span>
                        <h3 class="mt-2 text-lg font-extrabold text-slate-900">{{ $pkg->package_name ?: $pkg->name }}</h3>
                        <p class="mt-1 text-xs font-semibold text-slate-500">
                            {{ __('ডাউনলোড') }}: {{ $pkg->download_speed ?? '-' }} Mbps • {{ __('আপলোড') }}: {{ $pkg->upload_speed ?? '-' }} Mbps
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xl font-extrabold text-slate-900">@currency($pkg->price)</span>
                        <a href="{{ route('tenant.portal.new-connection') }}" class="px-3.5 py-2 rounded-lg bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-xs font-bold">{{ __('সংযোগ নিন') }}</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
