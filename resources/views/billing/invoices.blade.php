@extends('layouts.app')

@section('title', 'الفواتير وسندات القبض')
@section('page_title', 'الفواتير النهائية وسندات القبض')
@section('page_subtitle', 'سجل الفواتير الصادرة عند المغادرة وإيصالات الدفع المستلمة')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-[#0F3D5E]">الفواتير النهائية ({{ count($invoices) }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">رقم الفاتورة</th>
                        <th class="px-4 py-3">النزيل</th>
                        <th class="px-4 py-3">الإجمالي</th>
                        <th class="px-4 py-3">المدفوع</th>
                        <th class="px-4 py-3">المتبقي</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $inv)
                        <tr>
                            <td class="px-4 py-3 font-extrabold text-[#0F3D5E]">{{ $inv['invoice_no'] }}</td>
                            <td class="px-4 py-3">{{ $inv['customer_name'] }} (#{{ $inv['booking_id'] }})</td>
                            <td class="px-4 py-3 font-bold">{{ number_format($inv['total_amount'], 2) }}</td>
                            <td class="px-4 py-3 text-emerald-700 font-bold">{{ number_format($inv['net_paid'], 2) }}</td>
                            <td class="px-4 py-3 font-bold">{{ number_format($inv['balance_due'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">لا توجد فواتير نهائية صادرة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-[#0F3D5E]">سندات القبض والمدفوعات ({{ count($payments) }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">رقم الإيصال</th>
                        <th class="px-4 py-3">النزيل / الحجز</th>
                        <th class="px-4 py-3">النوع والطريقة</th>
                        <th class="px-4 py-3">المبلغ</th>
                        <th class="px-4 py-3">المستلم</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $p)
                        <tr>
                            <td class="px-4 py-3 font-extrabold">{{ $p['receipt_no'] }}</td>
                            <td class="px-4 py-3">{{ $p['customer_name'] }} (#{{ $p['booking_id'] }})</td>
                            <td class="px-4 py-3">{{ $p['payment_type_label'] }} — {{ $p['method_name'] }}</td>
                            <td class="px-4 py-3 font-extrabold text-emerald-700">{{ number_format($p['amount'], 2) }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $p['received_by_name'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">لا توجد سندات قبض مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
