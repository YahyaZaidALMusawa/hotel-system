@extends('layouts.app')

@section('title', 'فواتير الخدمات الخارجية')
@section('page_title', 'الخدمات الخارجية (المطعم، المغسلة، البقالة)')
@section('page_subtitle', 'ربط فواتير الخدمات بحساب النزيل ومنع المغادرة قبل التسوية')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    @if($currentUser->hasPermission('services.manage'))
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">إضافة فاتورة خدمة لحجز</h2>
        <form method="POST" action="{{ route('service-invoices.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block font-bold mb-1">الحجز المقيم</label>
                <select name="booking_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                    @foreach($activeBookings as $ab)
                        <option value="{{ $ab->bookingId }}">#{{ $ab->bookingId }} — {{ $ab->customerName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">نوع الخدمة</label>
                <select name="service_type_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                    @foreach($serviceTypes as $st)
                        <option value="{{ $st['service_type_id'] }}">{{ $st['service_name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="external_inv_no" required placeholder="رقم الفاتورة الخارجية" class="rounded-xl border border-slate-300 px-3 py-2">
                <input type="number" step="0.01" name="amount" required placeholder="المبلغ" class="rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <label class="flex items-center gap-2 font-bold">
                <input type="checkbox" name="is_settled" value="1">
                <span>مسددة نقداً مباشرة</span>
            </label>
            <button type="submit" class="w-full rounded-xl bg-[#0284C7] text-white font-bold py-2.5">حفظ الفاتورة</button>
        </form>

        <hr class="border-slate-100">
        <form method="POST" action="{{ route('service-types.store') }}" class="flex gap-2">
            @csrf
            <input type="text" name="service_name" required placeholder="إضافة نوع خدمة جديد..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2">
            <button type="submit" class="rounded-xl bg-slate-800 text-white font-bold px-3">إضافة</button>
        </form>
    </div>
    @endif

    <div class="{{ $currentUser->hasPermission('services.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800">قائمة فواتير الخدمات ({{ count($serviceInvoices) }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">رقم الفاتورة</th>
                        <th class="px-4 py-3">الخدمة</th>
                        <th class="px-4 py-3">الحجز / النزيل</th>
                        <th class="px-4 py-3">التاريخ</th>
                        <th class="px-4 py-3">المبلغ</th>
                        <th class="px-4 py-3">الحالة</th>
                        <th class="px-4 py-3">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($serviceInvoices as $si)
                        <tr>
                            <td class="px-4 py-3 font-bold">{{ $si['external_inv_no'] }}</td>
                            <td class="px-4 py-3">{{ $si['service_name'] }}</td>
                            <td class="px-4 py-3">#{{ $si['booking_id'] }} — {{ $si['customer_name'] }}</td>
                            <td class="px-4 py-3">{{ $si['invoice_date'] }}</td>
                            <td class="px-4 py-3 font-extrabold">{{ number_format($si['amount'], 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full font-bold text-[11px] {{ $si['is_settled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $si['is_settled'] ? 'مسددة' : 'غير مسددة' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if(! $si['is_settled'] && $currentUser->hasPermission('services.manage'))
                                    <form method="POST" action="{{ route('service-invoices.settle', $si['service_inv_id']) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500 text-white font-bold">تسوية</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">لا توجد فواتير خدمات مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
