@extends('layouts.app')

@section('title', 'تسجيل الدخول - نظام إدارة الفندق')

@section('content')
<div class="min-h-[85vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-gradient-to-l from-[#0F3D5E] to-[#164E78] px-6 py-6 text-white text-center">
            <div class="text-2xl font-extrabold tracking-wide">OTELPREMIO</div>
            <p class="text-xs text-sky-200 mt-1">نظام إدارة الحجز والاستقبال الفندقي</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">اسم المستخدم</label>
                <input type="text" name="username" id="usernameInput" value="{{ old('username') }}" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">كلمة المرور</label>
                <input type="password" name="password" id="passwordInput" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold text-sm transition shadow-sm">
                تسجيل الدخول
            </button>
        </form>

        <div class="px-6 pb-6 pt-2 border-t border-slate-100">
            <div class="text-xs font-bold text-slate-500 mb-2">حسابات تجريبية (كلمة المرور: <code class="bg-slate-100 px-1.5 py-0.5 rounded">password123</code>):</div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <button type="button" onclick="fillDemo('admin')" class="p-2 rounded-lg border border-slate-200 hover:bg-sky-50 text-center">
                    <div class="font-bold text-slate-800">مدير النظام</div>
                    <div class="text-slate-500">admin</div>
                </button>
                <button type="button" onclick="fillDemo('reception')" class="p-2 rounded-lg border border-slate-200 hover:bg-sky-50 text-center">
                    <div class="font-bold text-slate-800">استقبال إدخال</div>
                    <div class="text-slate-500">reception</div>
                </button>
                <button type="button" onclick="fillDemo('viewer')" class="p-2 rounded-lg border border-slate-200 hover:bg-sky-50 text-center">
                    <div class="font-bold text-slate-800">موظف عرض</div>
                    <div class="text-slate-500">viewer</div>
                </button>
            </div>
        </div>
    </div>
</div>
<script>
function fillDemo(user) {
    document.getElementById('usernameInput').value = user;
    document.getElementById('passwordInput').value = 'password123';
}
</script>
@endsection
