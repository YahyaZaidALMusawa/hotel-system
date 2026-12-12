@extends('layouts.app')

@section('title', 'سجل التدقيق والعمليات')
@section('page_title', 'سجل التدقيق ومتابعة العمليات (Audit Log)')
@section('page_subtitle', 'توثيق تلقائي لكل عملية مع الموظف المنفذ والتاريخ والوقت الدقيق')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
    <form method="GET" action="{{ route('admin.audit-logs') }}" class="grid grid-cols-1 md:grid-cols-4 gap-2.5 text-xs">
        <input type="text" name="operation_type" value="{{ $filters['operation_type'] ?? '' }}" placeholder="نوع العملية (مثال: BOOKING, PAYMENT...)" class="rounded-xl border border-slate-300 px-3 py-2">
        <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="rounded-xl border border-slate-300 px-3 py-2">
        <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="rounded-xl border border-slate-300 px-3 py-2">
        <button type="submit" class="rounded-xl bg-[#0284C7] text-white font-bold py-2">تصفية السجل</button>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-right">
            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">التاريخ والوقت</th>
                    <th class="px-4 py-3">الموظف</th>
                    <th class="px-4 py-3">نوع العملية</th>
                    <th class="px-4 py-3">التفاصيل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-3 font-bold">{{ $log->logId }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $log->opDatetime }}</td>
                        <td class="px-4 py-3 font-bold">{{ $log->userName }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[11px]">{{ $log->operationType }}</span></td>
                        <td class="px-4 py-3">{{ $log->details }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">لا توجد سجلات مطابقة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
