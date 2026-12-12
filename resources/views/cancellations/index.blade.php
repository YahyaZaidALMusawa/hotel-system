@extends('layouts.app')

@section('title', 'الإلغاء والقيود المعاكسة')
@section('page_title', 'إدارة الإلغاءات والقيود المعاكسة (Reversal Entries)')
@section('page_subtitle', 'توثيق عمليات الإلغاء واحتساب الاسترداد واعتماد القيود المعاكسة المرتبطة بالدفعات الأصلية')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">سجل الحجوزات الملغاة وطلبات الاسترداد</h2>
        @forelse($cancellations as $c)
            <div class="rounded-xl border border-slate-200 p-4 space-y-3 text-xs bg-slate-50/50">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-extrabold text-sm text-rose-700">إلغاء #{{ $c['cancel_id'] }} — حجز #{{ $c['booking_id'] }} ({{ $c['customer_name'] }})</span>
                        <span class="text-slate-500 mr-2">المرحلة: {{ $c['booking_stage'] }} | القناة: {{ $c['cancel_channel'] }} | السبب: {{ $c['reason'] }}</span>
                    </div>
                    <div class="font-extrabold">
                        المستحق استرداده: <span class="text-sky-700">{{ number_format($c['refund_amount'], 2) }}</span>
                        | المتبقي: <span class="text-rose-600">{{ number_format($c['remaining_refund'], 2) }}</span>
                    </div>
                </div>

                @if($c['remaining_refund'] > 0 && !empty($c['payments']) && $currentUser->hasPermission('reversals.approve'))
                    <form method="POST" action="{{ route('reversals.store') }}" class="grid grid-cols-1 md:grid-cols-5 gap-2 p-3 rounded-xl bg-white border border-slate-200">
                        @csrf
                        <input type="hidden" name="cancel_id" value="{{ $c['cancel_id'] }}">
                        <select name="payment_id" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                            @foreach($c['payments'] as $pmt)
                                <option value="{{ $pmt['payment_id'] }}">إيصال {{ $pmt['receipt_no'] }} ({{ number_format($pmt['amount'], 2) }})</option>
                            @endforeach
                        </select>
                        <select name="method_id" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm['method_id'] }}">{{ $pm['method_name'] }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" name="amount" required max="{{ $c['remaining_refund'] }}" value="{{ $c['remaining_refund'] }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="reason" required placeholder="ملاحظة اعتماد الاسترداد" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <button type="submit" class="rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold px-3 py-1.5">اعتماد قيد معاكس</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-400">لا توجد حالات إلغاء مسجلة حالياً.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-[#0F3D5E]">القيود المعاكسة المعتمدة ({{ count($reversals) }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">التاريخ</th>
                        <th class="px-4 py-3">الحجز / النزيل</th>
                        <th class="px-4 py-3">الإيصال الأصلي</th>
                        <th class="px-4 py-3">الطريقة</th>
                        <th class="px-4 py-3">المبلغ</th>
                        <th class="px-4 py-3">المعتمد</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reversals as $rev)
                        <tr>
                            <td class="px-4 py-3 font-bold">#{{ $rev['reversal_id'] }}</td>
                            <td class="px-4 py-3">{{ $rev['reversal_date'] }}</td>
                            <td class="px-4 py-3">#{{ $rev['booking_id'] }} — {{ $rev['customer_name'] }}</td>
                            <td class="px-4 py-3 font-bold">{{ $rev['receipt_no'] }}</td>
                            <td class="px-4 py-3">{{ $rev['method_name'] }}</td>
                            <td class="px-4 py-3 font-extrabold text-rose-700">{{ number_format($rev['amount'], 2) }}</td>
                            <td class="px-4 py-3">{{ $rev['approved_by_name'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">لا توجد قيود معاكسة معتمدة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
