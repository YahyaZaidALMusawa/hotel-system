@extends('layouts.app')

@section('title', 'إدارة الحجوزات')
@section('page_title', 'سجل الحجوزات والعقود')
@section('page_subtitle', 'متابعة الحجوزات، الأرصدة، توقيع العقود، وتسجيل الوصول والمغادرة')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
    <form method="GET" action="{{ route('bookings.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-2.5 text-xs">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="رقم الحجز، اسم النزيل، الهاتف، أو الغرفة..." class="rounded-xl border border-slate-300 px-3 py-2">
        <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 bg-white">
            <option value="">كل الحالات</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->labelAr() }}</option>
            @endforeach
        </select>
        <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="rounded-xl border border-slate-300 px-3 py-2">
        <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="rounded-xl border border-slate-300 px-3 py-2">
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-xl bg-[#0284C7] text-white font-bold py-2">تصفية</button>
            <a href="{{ route('bookings.index') }}" class="rounded-xl border border-slate-200 px-3 py-2 bg-slate-50 font-bold">إعادة</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-right">
            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">رقم الحجز</th>
                    <th class="px-4 py-3">النزيل</th>
                    <th class="px-4 py-3">الغرف</th>
                    <th class="px-4 py-3">المدة</th>
                    <th class="px-4 py-3">الحالة</th>
                    <th class="px-4 py-3">الإجمالي</th>
                    <th class="px-4 py-3">المدفوع</th>
                    <th class="px-4 py-3">المتبقي</th>
                    <th class="px-4 py-3">إجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($bookings as $b)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-extrabold text-[#0F3D5E]">#{{ $b->bookingId }}</td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-800">{{ $b->customerName }}</div>
                            <div class="text-[11px] text-slate-500">{{ $b->customerPhone }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @foreach($b->rooms as $rm)
                                <span class="inline-block px-2 py-0.5 rounded bg-slate-100 font-bold text-slate-700 ml-1">{{ $rm['room_number'] }}</span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3">{{ $b->durationNights }} ليالٍ</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-bold text-[11px] bg-sky-100 text-sky-800">{{ $b->bookingStatusLabel }}</span>
                        </td>
                        <td class="px-4 py-3 font-bold">{{ number_format($b->grossTotal, 2) }}</td>
                        <td class="px-4 py-3 text-emerald-700 font-bold">{{ number_format($b->netPaid, 2) }}</td>
                        <td class="px-4 py-3 font-extrabold {{ $b->balanceDue > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($b->balanceDue, 2) }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('bookings.show', $b->bookingId) }}" class="px-3 py-1.5 rounded-lg bg-[#0F3D5E] text-white font-bold">فتح التفاصيل</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-6 text-center text-slate-400">لا توجد حجوزات مسجلة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
