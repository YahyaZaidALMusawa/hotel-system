@extends('layouts.app')

@section('title', 'تفاصيل الحجز #' . $booking->bookingId)
@section('page_title', 'ملف الحجز #' . $booking->bookingId . ' — ' . $booking->customerName)
@section('page_subtitle', 'حالة الحجز: ' . $booking->bookingStatusLabel . ' | المدة: ' . $booking->durationNights . ' ليالٍ')

@section('content')
{{-- Top Financial KPIs & Quick Action Buttons --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">تكلفة الإقامة والغرف</div>
        <div class="text-xl font-extrabold text-slate-800 mt-1">{{ number_format($booking->roomChargesTotal, 2) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">الخدمات + الأضرار</div>
        <div class="text-xl font-extrabold text-amber-600 mt-1">{{ number_format($booking->servicesTotal + $booking->damageTotal, 2) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">الإجمالي بعد الخصم</div>
        <div class="text-xl font-extrabold text-[#0F3D5E] mt-1">{{ number_format($booking->grossTotal, 2) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">صافي المدفوع</div>
        <div class="text-xl font-extrabold text-emerald-600 mt-1">{{ number_format($booking->netPaid, 2) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">الرصيد المتبقي</div>
        <div class="text-xl font-extrabold {{ $booking->balanceDue > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">{{ number_format($booking->balanceDue, 2) }}</div>
    </div>
</div>

{{-- Workflow Action Bar --}}
<div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="text-xs space-y-1">
        <div><strong>النزيل:</strong> {{ $booking->customerName }} | <strong>الهاتف:</strong> {{ $booking->customerPhone }} | <strong>الهوية:</strong> {{ $booking->customerIdNumber }}</div>
        @if($booking->contract)
            <div>
                <strong>العقد:</strong> {{ $booking->contract['contract_no'] }} ({{ $booking->contract['contract_date'] }})
                — <span class="font-bold {{ $booking->contract['is_signed'] ? 'text-emerald-600' : 'text-amber-600' }}">{{ $booking->contract['is_signed'] ? 'موقّع' : 'غير موقّع' }}</span>
            </div>
        @endif
    </div>

    <div class="flex flex-wrap gap-2 text-xs">
        @if(in_array($booking->bookingStatus, ['pending', 'confirmed']) && $currentUser->hasPermission('checkin.execute'))
            <form method="POST" action="{{ route('bookings.check-in', $booking->bookingId) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                    ✓ تسجيل الوصول (Check-In)
                </button>
            </form>
        @endif

        @if($booking->bookingStatus === 'checked_in' && $currentUser->hasPermission('checkout.execute'))
            <form method="POST" action="{{ route('bookings.check-out', $booking->bookingId) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold">
                    🧾 تسجيل المغادرة وإصدار الفاتورة
                </button>
            </form>
        @endif
    </div>
</div>

@if($booking->unsettledServicesCount > 0)
    <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-900">
        تنبيه: توجد ({{ $booking->unsettledServicesCount }}) فاتورة خدمات خارجية غير مسددة؛ سيمنع النظام إتمام المغادرة حتى تتم تسويتها أدناه.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Rooms, Extensions & Transfers --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">الغرف المحجوزة والعمليات</h2>
        @foreach($booking->rooms as $rm)
            <div class="rounded-xl border border-slate-200 p-3.5 space-y-3 text-xs bg-slate-50/50">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-sm">غرفة {{ $rm['room_number'] }} ({{ $rm['room_type'] }})</span>
                    <span class="px-2 py-0.5 rounded-full font-bold text-[11px]" style="background-color: {{ $rm['room_status_color'] }}20; color: {{ $rm['room_status_color'] }};">
                        {{ $rm['room_status_name'] }}
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-slate-600">
                    <div>الدخول: <strong>{{ $rm['check_in_date'] }}</strong></div>
                    <div>المغادرة: <strong>{{ $rm['check_out_date'] }}</strong></div>
                    <div>الليالي: <strong>{{ $rm['nights'] }}</strong> × {{ number_format($rm['nightly_price'], 2) }}</div>
                </div>
                <div class="text-slate-700 font-bold">
                    الإجمالي الفرعي: {{ number_format($rm['subtotal'], 2) }}
                    @if($rm['transfer_delta'] != 0)
                        <span class="text-amber-700">(فرق نقل: {{ number_format($rm['transfer_delta'], 2) }})</span>
                    @endif
                </div>

                @if(in_array($booking->bookingStatus, ['confirmed', 'checked_in']))
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 pt-2 border-t border-slate-200">
                        @if($currentUser->hasPermission('stays.extend'))
                        <form method="POST" action="{{ route('operations.extend') }}" class="flex gap-1.5">
                            @csrf
                            <input type="hidden" name="booking_room_id" value="{{ $rm['booking_room_id'] }}">
                            <input type="date" name="new_check_out" required min="{{ date('Y-m-d', strtotime($rm['check_out_date'] . ' +1 day')) }}" class="flex-1 rounded-lg border border-slate-300 px-2 py-1">
                            <button type="submit" class="rounded-lg bg-slate-800 text-white font-bold px-2.5 py-1">تمديد</button>
                        </form>
                        @endif

                        @if($currentUser->hasPermission('rooms.transfer'))
                        <form method="POST" action="{{ route('operations.transfer') }}" class="flex gap-1.5">
                            @csrf
                            <input type="hidden" name="booking_room_id" value="{{ $rm['booking_room_id'] }}">
                            <select name="to_room_id" required class="flex-1 rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                <option value="">نقل إلى غرفة...</option>
                                @foreach($availableRooms['floors'] as $flRooms)
                                    @foreach($flRooms as $ar)
                                        <option value="{{ $ar->roomId }}">{{ $ar->roomNumber }} ({{ $ar->roomTypeName }})</option>
                                    @endforeach
                                @endforeach
                            </select>
                            <input type="text" name="reason" required placeholder="السبب" class="w-24 rounded-lg border border-slate-300 px-2 py-1">
                            <button type="submit" class="rounded-lg bg-amber-600 text-white font-bold px-2.5 py-1">نقل</button>
                        </form>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach

        @if(!empty($booking->companions))
            <div class="pt-2">
                <h3 class="text-xs font-extrabold text-slate-700 mb-1.5">المرافقون المسجلون</h3>
                <div class="space-y-1 text-xs">
                    @foreach($booking->companions as $comp)
                        <div class="px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-100 flex justify-between">
                            <span class="font-bold">{{ $comp['full_name'] }} ({{ $comp['relation'] }})</span>
                            <span class="text-slate-500">هوية: {{ $comp['id_number'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Payments & Receipts --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">المدفوعات وسندات القبض</h2>

        @if($booking->bookingStatus !== 'cancelled' && $booking->balanceDue > 0 && $currentUser->hasPermission('payments.receive'))
        <form method="POST" action="{{ route('payments.store') }}" class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs p-3 rounded-xl bg-sky-50/70 border border-sky-100">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->bookingId }}">
            <input type="number" step="0.01" name="amount" required max="{{ $booking->balanceDue }}" value="{{ $booking->balanceDue }}" class="rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
            <select name="payment_type" class="rounded-lg border border-slate-300 px-2 py-2 bg-white">
                @foreach($paymentTypes as $pt)
                    <option value="{{ $pt->value }}">{{ $pt->labelAr() }}</option>
                @endforeach
            </select>
            <select name="method_id" class="rounded-lg border border-slate-300 px-2 py-2 bg-white">
                @foreach($paymentMethods as $pm)
                    <option value="{{ $pm['method_id'] }}">{{ $pm['method_name'] }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-2">إصدار سند قبض</button>
        </form>
        @endif

        <div class="space-y-1.5 text-xs">
            @forelse($payments as $p)
                <div class="flex items-center justify-between p-2.5 rounded-xl border border-slate-100 bg-slate-50/70">
                    <div>
                        <span class="font-extrabold text-[#0F3D5E]">{{ $p['receipt_no'] }}</span>
                        <span class="text-slate-500 mr-2">{{ $p['payment_type_label'] }} — {{ $p['method_name'] }}</span>
                    </div>
                    <div class="font-extrabold text-emerald-700">{{ number_format($p['amount'], 2) }}</div>
                </div>
            @empty
                <p class="text-xs text-slate-400">لا توجد دفعات مسجلة حتى الآن.</p>
            @endforelse
        </div>

        <hr class="border-slate-100">

        {{-- External Services for this Booking --}}
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">فواتير الخدمات الخارجية</h2>
        @if(in_array($booking->bookingStatus, ['confirmed', 'checked_in']) && $currentUser->hasPermission('services.manage'))
        <form method="POST" action="{{ route('service-invoices.store') }}" class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->bookingId }}">
            <select name="service_type_id" class="rounded-lg border border-slate-300 px-2 py-2 bg-white">
                @foreach($serviceTypes as $st)
                    <option value="{{ $st['service_type_id'] }}">{{ $st['service_name'] }}</option>
                @endforeach
            </select>
            <input type="text" name="external_inv_no" required placeholder="رقم الفاتورة" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <input type="number" step="0.01" name="amount" required placeholder="المبلغ" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <button type="submit" class="rounded-lg bg-[#0F3D5E] text-white font-bold px-3 py-2">إضافة خدمة</button>
        </form>
        @endif

        <div class="space-y-1.5 text-xs">
            @forelse($serviceInvoices as $si)
                <div class="flex items-center justify-between p-2.5 rounded-xl border border-slate-100 bg-slate-50/70">
                    <div>
                        <span class="font-bold">{{ $si['service_name'] }}</span>
                        <span class="text-slate-500 mr-1">(#{{ $si['external_inv_no'] }})</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold">{{ number_format($si['amount'], 2) }}</span>
                        @if($si['is_settled'])
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold">مسددة</span>
                        @elseif($currentUser->hasPermission('services.manage'))
                            <form method="POST" action="{{ route('service-invoices.settle', $si['service_inv_id']) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500 text-white font-bold">تسوية</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400">لا توجد فواتير خدمات خارجية.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Edit Booking & Cancellation --}}
@if(in_array($booking->bookingStatus, ['pending', 'confirmed', 'checked_in']))
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    @if($currentUser->hasPermission('bookings.edit'))
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-800 mb-3">تعديل الحجز وتوثيق العقد</h2>
        <form method="POST" action="{{ route('bookings.update', $booking->bookingId) }}" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">الخصم</label>
                    <input type="number" step="0.01" name="discount_amount" value="{{ $booking->discountAmount }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 font-bold">
                        <input type="checkbox" name="sign_contract" value="1" @checked($booking->contract['is_signed'] ?? false)>
                        <span>العقد موقّع</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">الطلبات الخاصة</label>
                <input type="text" name="special_requests" value="{{ $booking->specialRequests }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="rounded-xl bg-slate-800 text-white font-bold px-4 py-2">حفظ التعديلات</button>
        </form>
    </div>
    @endif

    @if(in_array($booking->bookingStatus, ['pending', 'confirmed']) && $currentUser->hasPermission('bookings.cancel'))
    <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-rose-700 mb-3">إلغاء الحجز</h2>
        <form method="POST" action="{{ route('bookings.cancel', $booking->bookingId) }}" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">قناة الإلغاء</label>
                    <select name="cancel_channel" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                        @foreach($cancelChannels as $cc)
                            <option value="{{ $cc->value }}">{{ $cc->labelAr() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">سبب الإلغاء</label>
                    <input type="text" name="reason" required placeholder="طلب العميل / تغيير الموعد" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold px-4 py-2">تأكيد إلغاء الحجز</button>
        </form>
    </div>
    @endif
</div>
@endif
@endsection
