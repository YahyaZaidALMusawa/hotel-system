@extends('layouts.app')

@section('title', 'التمديد والنقل والفحص')
@section('page_title', 'عمليات الإقامة وفحص الغرف')
@section('page_subtitle', 'متابعة فحص الغرف بعد المغادرة، الصيانة، تمديد الإقامة، ونقل الغرف')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Pending Post-Stay Inspections --}}
    @if($currentUser->hasPermission('inspections.manage'))
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
        <h2 class="text-sm font-extrabold text-orange-600">غرف بانتظار الفحص والتجهيز ({{ count($pendingInspections) }})</h2>
        @forelse($pendingInspections as $pi)
            <form method="POST" action="{{ route('operations.inspect') }}" class="p-3 rounded-xl border border-orange-200 bg-orange-50/50 space-y-2 text-xs">
                @csrf
                <input type="hidden" name="booking_room_id" value="{{ $pi['booking_room_id'] }}">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold">غرفة {{ $pi['room_number'] }} — حجز #{{ $pi['booking_id'] }}</span>
                    <span class="text-slate-600">{{ $pi['customer_name'] }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex items-center gap-1.5 font-bold">
                        <input type="checkbox" name="has_damage" value="1">
                        <span>يوجد ضرر</span>
                    </label>
                    <input type="number" step="0.01" name="damage_cost" placeholder="تكلفة الضرر (إن وجد)" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    <button type="submit" class="rounded-lg bg-emerald-600 text-white font-bold px-3 py-1.5">اعتماد الفحص</button>
                </div>
            </form>
        @empty
            <p class="text-xs text-slate-400">جميع الغرف المغادرة مفحوصة ومجهزة.</p>
        @endforelse

        @if(!empty($maintenanceBoard['floors']))
            <hr class="border-slate-100">
            <h3 class="text-xs font-extrabold text-rose-700">غرف قيد الصيانة</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($maintenanceBoard['floors'] as $flRooms)
                    @foreach($flRooms as $mr)
                        <form method="POST" action="{{ route('operations.room-ready', $mr->roomId) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold hover:bg-emerald-50 hover:border-emerald-300 hover:text-emerald-800">
                                غرفة {{ $mr->roomNumber }} — إنهاء الصيانة وإتاحتها
                            </button>
                        </form>
                    @endforeach
                @endforeach
            </div>
        @endif
    </div>
    @endif

    {{-- Inspections History --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">سجل الفحوصات السابقة</h2>
        <div class="space-y-2 text-xs">
            @forelse($inspections as $in)
                <div class="p-2.5 rounded-xl border border-slate-100 bg-slate-50 flex items-center justify-between">
                    <div>
                        <span class="font-bold">غرفة {{ $in['room_number'] }}</span>
                        <span class="text-slate-500 mr-1">(حجز #{{ $in['booking_id'] }} — {{ $in['inspection_date'] }})</span>
                    </div>
                    <span class="font-bold {{ $in['has_damage'] ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $in['has_damage'] ? 'أضرار: ' . number_format($in['damage_cost'], 2) : 'سليمة' }}
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-400">لا توجد فحوصات مسجلة بعد.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#0F3D5E] mb-3">سجل تمديد الإقامة</h2>
        <div class="space-y-2 text-xs">
            @forelse($extensions as $ext)
                <div class="p-2.5 rounded-xl border border-slate-100 bg-slate-50 flex justify-between">
                    <span>حجز #{{ $ext['booking_id'] }} ({{ $ext['customer_name'] }}) — غرفة {{ $ext['room_number'] }}</span>
                    <span class="font-bold text-sky-700">+{{ $ext['extra_nights'] }} ليالٍ حتى {{ $ext['new_check_out'] }} ({{ number_format($ext['financial_impact'], 2) }})</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">لا توجد عمليات تمديد مسجلة.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#0F3D5E] mb-3">سجل نقل الغرف</h2>
        <div class="space-y-2 text-xs">
            @forelse($transfers as $tr)
                <div class="p-2.5 rounded-xl border border-slate-100 bg-slate-50 flex justify-between">
                    <span>حجز #{{ $tr['booking_id'] }} ({{ $tr['customer_name'] }}) -> غرفة {{ $tr['to_room_number'] }} ({{ $tr['reason'] }})</span>
                    <span class="font-bold text-amber-700">فرق السعر: {{ number_format($tr['price_difference'], 2) }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">لا توجد عمليات نقل مسجلة.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
