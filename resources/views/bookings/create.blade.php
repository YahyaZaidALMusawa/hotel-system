@extends('layouts.app')

@section('title', 'إنشاء حجز جديد')
@section('page_title', 'إنشاء حجز جديد متعدد الغرف')
@section('page_subtitle', 'حساب الليالي والسعر الموسمي تلقائياً وتوثيق العقد والمرافقين')

@section('content')
<form method="POST" action="{{ route('bookings.store') }}" class="space-y-5">
    @csrf
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
            <h2 class="text-sm font-extrabold text-[#0F3D5E]">1. بيانات النزيل والفترة</h2>

            <div>
                <label class="block font-bold mb-1">اختر النزيل</label>
                <select name="customer_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 bg-white">
                    @foreach($customers as $c)
                        <option value="{{ $c->customerId }}">{{ $c->fullName }} — {{ $c->phone }} ({{ $c->idNumber }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">تاريخ الدخول</label>
                    <input type="date" name="check_in_date" required value="{{ date('Y-m-d') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">تاريخ المغادرة</label>
                    <input type="date" name="check_out_date" required value="{{ date('Y-m-d', strtotime('+2 days')) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">الخصم (اختياري)</label>
                    <input type="number" step="0.01" name="discount_amount" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">قناة الإشعار</label>
                    <select name="notification_channel" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                        @foreach($channels as $ch)
                            <option value="{{ $ch->value }}">{{ $ch->labelAr() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1">طلبات خاصة</label>
                <textarea name="special_requests" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2" placeholder="دور علوي، سرير إضافي..."></textarea>
            </div>

            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 font-bold">
                    <input type="checkbox" name="confirm_immediately" value="1" checked class="rounded">
                    <span>تأكيد الحجز مباشرة</span>
                </label>
                <label class="flex items-center gap-2 font-bold">
                    <input type="checkbox" name="sign_contract_now" value="1" class="rounded">
                    <span>توثيق وتوقيع العقد الآن</span>
                </label>
            </div>
        </div>

        {{-- Room Selection --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h2 class="text-sm font-extrabold text-[#0F3D5E]">2. اختيار الغرف (يمكن تحديد أكثر من غرفة في نفس الحجز)</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 text-xs">
                @foreach($board['floors'] as $floor => $rooms)
                    @foreach($rooms as $room)
                        @php $blocked = in_array($room->statusCode, ['MAINTENANCE', 'OUT_OF_SERVICE']); @endphp
                        <label class="rounded-xl border p-3 cursor-pointer transition {{ $blocked ? 'opacity-50 bg-slate-100 cursor-not-allowed' : 'hover:border-sky-400 bg-white' }}">
                            <div class="flex items-center justify-between mb-1">
                                <input type="checkbox" name="room_ids[]" value="{{ $room->roomId }}"
                                       @checked($preselectedRoomId === $room->roomId)
                                       @disabled($blocked)>
                                <span class="font-extrabold text-sm">{{ $room->roomNumber }}</span>
                            </div>
                            <div class="font-bold text-slate-700">{{ $room->roomTypeName }} (طابق {{ $floor }})</div>
                            <div class="text-[11px] font-bold mt-1" style="color: {{ $room->statusColor }}">{{ $room->statusName }}</div>
                            <div class="text-[11px] text-sky-700 font-bold mt-0.5">{{ number_format($room->effectivePrice, 2) }} / ليلة</div>
                        </label>
                    @endforeach
                @endforeach
            </div>

            <hr class="border-slate-100">

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold text-slate-700">3. بيانات المرافقين (اختياري)</h3>
                    <button type="button" onclick="addCompanionRow()" class="text-xs font-bold text-sky-700 hover:underline">+ إضافة مرافق</button>
                </div>
                <div id="companionsWrap" class="space-y-2 text-xs">
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="companions[0][full_name]" placeholder="اسم المرافق" class="rounded-xl border border-slate-300 px-3 py-2">
                        <input type="text" name="companions[0][id_number]" placeholder="رقم الهوية" class="rounded-xl border border-slate-300 px-3 py-2">
                        <input type="text" name="companions[0][relation]" placeholder="صلة القرابة (زوجة، ابن...)" class="rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-6 py-3 rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-extrabold text-sm shadow-sm">
                    حفظ الحجز وتثبيت التسعير الموسمي وإصدار العقد
                </button>
            </div>
        </div>
    </div>
</form>

<script>
let compIndex = 1;
function addCompanionRow() {
    const wrap = document.getElementById('companionsWrap');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-3 gap-2';
    div.innerHTML = `
        <input type="text" name="companions[${compIndex}][full_name]" placeholder="اسم المرافق" class="rounded-xl border border-slate-300 px-3 py-2">
        <input type="text" name="companions[${compIndex}][id_number]" placeholder="رقم الهوية" class="rounded-xl border border-slate-300 px-3 py-2">
        <input type="text" name="companions[${compIndex}][relation]" placeholder="صلة القرابة" class="rounded-xl border border-slate-300 px-3 py-2">
    `;
    wrap.appendChild(div);
    compIndex++;
}
</script>
@endsection
