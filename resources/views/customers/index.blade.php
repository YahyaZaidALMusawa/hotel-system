@extends('layouts.app')

@section('title', 'سجل النزلاء')
@section('page_title', 'إدارة بيانات النزلاء')
@section('page_subtitle', 'إضافة والبحث السريع في بيانات النزلاء والهويات')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    @if($currentUser->hasPermission('customers.manage'))
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#0F3D5E] mb-3">إضافة نزيل جديد</h2>
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold mb-1">الاسم الكامل</label>
                <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-bold mb-1">رقم الهاتف</label>
                <input type="text" name="phone" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">نوع الهوية</label>
                    <select name="id_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                        <option value="هوية وطنية">هوية وطنية</option>
                        <option value="إقامة">إقامة</option>
                        <option value="جواز سفر">جواز سفر</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">رقم الهوية</label>
                    <input type="text" name="id_number" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">الجنسية</label>
                <input type="text" name="nationality" required value="سعودي" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold py-2.5">تسجيل النزيل</button>
        </form>
    </div>
    @endif

    <div class="{{ $currentUser->hasPermission('customers.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-extrabold text-slate-800">قائمة النزلاء ({{ count($customers) }})</h2>
            <form method="GET" action="{{ route('customers.index') }}" class="flex gap-2 text-xs">
                <input type="text" name="q" value="{{ $query ?? '' }}" placeholder="بحث بالاسم أو الهاتف أو الهوية..." class="rounded-xl border border-slate-300 px-3 py-1.5 w-64">
                <button type="submit" class="rounded-xl bg-[#0284C7] text-white font-bold px-4 py-1.5">بحث</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">الاسم الكامل</th>
                        <th class="px-4 py-3">الهاتف</th>
                        <th class="px-4 py-3">الهوية</th>
                        <th class="px-4 py-3">الجنسية</th>
                        <th class="px-4 py-3">عدد الحجوزات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $c)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-bold">{{ $c->customerId }}</td>
                            <td class="px-4 py-3 font-extrabold text-slate-800">{{ $c->fullName }}</td>
                            <td class="px-4 py-3">{{ $c->phone }}</td>
                            <td class="px-4 py-3">{{ $c->idType }} — {{ $c->idNumber }}</td>
                            <td class="px-4 py-3">{{ $c->nationality }}</td>
                            <td class="px-4 py-3 font-bold text-sky-700">{{ $c->bookingsCount }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">لا توجد بيانات نزلاء مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
