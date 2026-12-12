@extends('layouts.app')

@section('title', 'التقارير التشغيلية والمالية')
@section('page_title', $report['period_label'] ?? 'التقارير')
@section('page_subtitle', 'من ' . $report['from_date'] . ' إلى ' . $report['to_date'])

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-xs">
        @foreach(['daily' => 'يومي', 'weekly' => 'أسبوعي', 'monthly' => 'شهري', 'yearly' => 'سنوي'] as $key => $label)
            <a href="{{ route('reports.index', ['period' => $key, 'date' => $refDate]) }}"
               class="px-4 py-2 rounded-xl font-bold {{ $period === $key ? 'bg-[#0F3D5E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2 text-xs">
        <input type="hidden" name="period" value="{{ $period }}">
        <input type="date" name="date" value="{{ $refDate ?? date('Y-m-d') }}" class="rounded-xl border border-slate-300 px-3 py-2">
        <button type="submit" class="rounded-xl bg-[#0284C7] text-white font-bold px-4 py-2">عرض</button>
        <button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4 py-2 font-bold">طباعة</button>
    </form>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">إجمالي الحجوزات</div>
        <div class="text-2xl font-extrabold text-[#0F3D5E] mt-1">{{ $report['total_bookings'] }}</div>
        <div class="text-xs text-slate-500 mt-1">ليالي محجوزة: {{ $report['total_room_nights'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">المتحصلات النقدية</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($report['payments_collected'], 2) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">القيود المعاكسة (المسترد)</div>
        <div class="text-2xl font-extrabold text-rose-600 mt-1">{{ number_format($report['reversals_total'], 2) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">صافي الإيراد النقدي</div>
        <div class="text-2xl font-extrabold text-[#0284C7] mt-1">{{ number_format($report['net_cash_revenue'], 2) }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#0F3D5E] mb-3">التحصيل حسب طريقة الدفع</h2>
        <div class="space-y-2 text-xs">
            @forelse($report['payments_by_method'] as $pm)
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50">
                    <span class="font-bold">{{ $pm['method_name'] }} ({{ $pm['count'] }} عملية)</span>
                    <span class="font-extrabold text-emerald-700">{{ number_format($pm['total_amount'], 2) }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">لا توجد مدفوعات خلال هذه الفترة.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#0F3D5E] mb-3">توزيع حالات الغرف الحالية</h2>
        <div class="space-y-2 text-xs">
            @foreach($report['room_statuses'] as $rs)
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50">
                    <span class="flex items-center gap-2 font-bold">
                        <span class="w-3 h-3 rounded-full" style="background-color: {{ $rs['color'] }}"></span>
                        {{ $rs['status_name'] }}
                    </span>
                    <span class="font-extrabold">{{ $rs['total'] }} غرفة</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
