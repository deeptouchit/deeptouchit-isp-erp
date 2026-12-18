@extends('layouts.base')

@section('title', 'OTP Verification | 3-Day Free Trial')

@section('body')
<div class="min-h-screen bg-[#f8fafc] flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="text-center mb-6">
            <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900">মোবাইল OTP ভেরিফিকেশন</h1>
            <p class="mt-1 text-xs text-slate-500">
                <span class="font-bold text-slate-700">{{ $registration->normalized_phone }}</span> নম্বরে পাঠানো ৬ সংখ্যার কোডটি দিন
            </p>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-700 font-medium">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('plans.trial.verify-otp') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="otp" class="block text-xs font-bold text-slate-700 mb-1">৬ সংখ্যার OTP কোড</label>
                <input type="text" id="otp" name="otp" maxlength="6" required autofocus inputmode="numeric"
                       placeholder="123456"
                       class="w-full h-11 px-3 text-center tracking-[0.4em] font-bold text-lg rounded-lg border @error('otp') border-rose-400 @else border-slate-300 @enderror focus:outline-none focus:border-blue-500">
                @error('otp') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">
                ভেরিফাই ও ট্রায়াল চালু করুন
            </button>
        </form>

        <form action="{{ route('plans.trial.resend-otp') }}" method="POST" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-xs font-bold text-blue-600 hover:underline">
                OTP পাননি? পুনরায় পাঠান
            </button>
        </form>
    </div>
</div>
@endsection
