@extends('layouts.app')

@section('title', 'مخطط الغرف (Room Rack)')
@section('page_title', 'مخطط الغرف (Room Rack)')
@section('page_subtitle', 'لوحة متابعة الغرف الفورية بالألوان وتدفق الوصول والمغادرة')

@section('content')
{{-- Top Summary & Occupancy Gauge --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 p-4 flex items-center justify-between shadow-sm">
        <div>
            <div class="text-xs text-slate-500 font-semibold">نسبة الإشغال الحالية</div>
            <div class="text-3xl font-extrabold text-[#0284C7] mt-1">{{ $board['occupancy_rate'] }}%</div>
            <div class="text-xs text-slate-500 mt-1">{{ $board['occupied_count'] }} مشغولة من {{ $board['total_rooms'] }} غرفة</div>
        </div>
        <div class="w-16 h-16 rounded-full border-4 border-sky-500 bg-sky-50 flex items-center justify-center font-extrabold text-sm text-[#0F3D5E]">
            {{ $board['occupied_count'] }}/{{ $board['total_rooms'] }}
        </div>
    </div>

    <div class="lg:col-span-9 bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col justify-between gap-3">
        {{-- Color Status Legend --}}
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold border {{ empty($filters['status_code']) ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                الكل ({{ $board['total_rooms'] }})
            </a>
            @foreach($board['status_summary'] as $st)
                <a href="{{ route('dashboard', array_merge($filters, ['status_code' => $st['status_code']])) }}"
                   class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold border transition {{ ($filters['status_code'] ?? '') === $st['status_code'] ? 'ring-2 ring-offset-1 ring-slate-400' : 'bg-white hover:bg-slate-50' }}"
                   style="border-color: {{ $st['color'] }}40;">
                    <span class="w-3 h-3 rounded-full inline-block" style="background-color: {{ $st['color'] }}"></span>
                    <span>{{ $st['status_name'] }} ({{ $st['total'] }})</span>
                </a>
            @endforeach
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 md:grid-cols-4 gap-2.5">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="ابحث برقم الغرفة، اسم النزيل، أو الهاتف..."
                class="rounded-xl border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-sky-500">

            <select name="floor" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                <option value="">كل الطوابق</option>
                @foreach($board['available_floors'] as $fl)
                    <option value="{{ $fl }}" @selected(($filters['floor'] ?? null) === $fl)>الطابق {{ $fl }}</option>
                @endforeach
            </select>

            <select name="room_type_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                <option value="">كل أنواع الغرف</option>
                @foreach($roomTypes as $rt)
                    <option value="{{ $rt['room_type_id'] }}" @selected(($filters['room_type_id'] ?? null) === $rt['room_type_id'])>{{ $rt['type_name'] }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white text-xs font-bold py-2 px-3">بحث وتصفية</button>
                <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold py-2 px-3 flex items-center">تحديث</a>
            </div>
        </form>
    </div>
</div>

{{-- Today's Arrivals & Departures Strip --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h2 class="text-sm font-extrabold text-slate-800">وصول اليوم ({{ count($movements['arrivals']) }})</h2>
            <span class="text-[11px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">تسكين متوقع</span>
        </div>
        @if(empty($movements['arrivals']))
            <p class="text-xs text-slate-400">لا توجد حجوزات مجدولة للوصول اليوم.</p>
        @else
            <div class="space-y-1.5">
                @foreach($movements['arrivals'] as $arr)
                    <a href="{{ route('bookings.show', $arr['booking_id']) }}" class="flex items-center justify-between text-xs p-2 rounded-lg bg-slate-50 hover:bg-sky-50">
                        <span class="font-bold">{{ $arr['customer_name'] }} (غرف: {{ $arr['rooms'] }})</span>
                        <span class="text-sky-700 font-semibold">حجز #{{ $arr['booking_id'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h2 class="text-sm font-extrabold text-slate-800">مغادرة اليوم ({{ count($movements['departures']) }})</h2>
            <span class="text-[11px] px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold">مراجعة الفواتير</span>
        </div>
        @if(empty($movements['departures']))
            <p class="text-xs text-slate-400">لا توجد حالات مغادرة مجدولة اليوم.</p>
        @else
            <div class="space-y-1.5">
                @foreach($movements['departures'] as $dep)
                    <a href="{{ route('bookings.show', $dep['booking_id']) }}" class="flex items-center justify-between text-xs p-2 rounded-lg bg-slate-50 hover:bg-sky-50">
                        <span class="font-bold">{{ $dep['customer_name'] }} (غرف: {{ $dep['rooms'] }})</span>
                        <span class="text-sky-700 font-semibold">حجز #{{ $dep['booking_id'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Room Rack Grouped By Floor --}}
<div class="space-y-4">
    @forelse($board['floors'] as $floor => $rooms)
        <section class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                <h3 class="text-sm font-extrabold text-[#0F3D5E]">الطابق رقم {{ $floor }}</h3>
                <span class="text-xs text-slate-500">{{ count($rooms) }} غرفة</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                @foreach($rooms as $room)
                    @php
                        $cardUrl = $room->activeBookingId
                            ? route('bookings.show', $room->activeBookingId)
                            : ($room->statusCode === 'AVAILABLE' && $currentUser->hasPermission('bookings.create')
                                ? route('bookings.create', ['room_id' => $room->roomId])
                                : route('rooms.index'));
                    @endphp
                    <a href="{{ $cardUrl }}"
                       class="group rounded-xl border border-slate-200 bg-white hover:shadow-md transition p-3 flex flex-col justify-between gap-2 relative overflow-hidden"
                       style="border-top: 4px solid {{ $room->statusColor }};">
                        <div class="flex items-center justify-between">
                            <span class="text-base font-extrabold text-slate-800">{{ $room->roomNumber }}</span>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">{{ $room->roomTypeName }}</span>
                        </div>

                        {{-- Door Icon Colored by Status --}}
                        <div class="flex items-center justify-center py-1">
                            <div class="w-11 h-14 rounded-lg flex items-center justify-center shadow-inner" style="background-color: {{ $room->statusColor }}20; border: 1.5px solid {{ $room->statusColor }};">
                                <svg class="w-7 h-9" viewBox="0 0 24 32" fill="none">
                                    <rect x="3" y="2" width="18" height="28" rx="2" fill="{{ $room->statusColor }}"/>
                                    <circle cx="17" cy="16" r="1.6" fill="#FFFFFF"/>
                                </svg>
                            </div>
                        </div>

                        <div class="text-center">
                            @if($room->activeGuestName)
                                <div class="text-xs font-extrabold text-slate-800 truncate" title="{{ $room->activeGuestName }}">{{ $room->activeGuestName }}</div>
                                <div class="text-[10px] text-slate-500">خروج: {{ $room->activeCheckOut }}</div>
                            @else
                                <div class="text-xs font-bold truncate" style="color: {{ $room->statusColor }}">{{ $room->statusName }}</div>
                                <div class="text-[11px] text-slate-500">{{ number_format($room->effectivePrice, 0) }} ر.س / ليلة</div>
                            @endif
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[10px] text-slate-500">
                            <span>سعة: {{ $room->capacity }}</span>
                            @if($room->activeSeasonName)
                                <span class="text-amber-600 font-bold truncate max-w-[85px]" title="{{ $room->activeSeasonName }}">موسمي</span>
                            @else
                                <span>سعر عادي</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            لا توجد غرف مطابقة لمعايير البحث الحالية.
        </div>
    @endforelse
</div>
@endsection
