@extends('layouts.app')

@section('title', 'إدارة الغرف والمواسم والتسعير')
@section('page_title', 'إدارة الغرف والمواسم والتسعير')
@section('page_subtitle', 'إعداد الغرف وأنواعها وحالاتها وتواريخ المواسم والأسعار الموسمية التلقائية')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    {{-- Add Room Form --}}
    @if($currentUser->hasPermission('rooms.manage'))
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">إضافة غرفة جديدة</h2>
        <form method="POST" action="{{ route('rooms.store') }}" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">رقم الغرفة</label>
                    <input type="text" name="room_number" required placeholder="مثال: 501" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">الطابق</label>
                    <input type="number" name="floor" required value="1" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold mb-1">نوع الغرفة</label>
                    <select name="room_type_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                        @foreach($roomTypes as $rt)
                            <option value="{{ $rt['room_type_id'] }}">{{ $rt['type_name'] }} (سعة {{ $rt['capacity'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">السعر العادي / ليلة</label>
                    <input type="number" step="0.01" name="base_price" required placeholder="300" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold mb-1">الحالة الابتدائية</label>
                <select name="status_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                    @foreach($roomStatuses as $st)
                        <option value="{{ $st['status_id'] }}">{{ $st['status_name'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold py-2.5">حفظ الغرفة</button>
        </form>

        <hr class="border-slate-100">
        <h3 class="text-xs font-extrabold text-slate-700">إضافة نوع غرفة جديد</h3>
        <form method="POST" action="{{ route('room-types.store') }}" class="flex gap-2 text-xs">
            @csrf
            <input type="text" name="type_name" required placeholder="الاسم (مثال: ديلوكس)" class="flex-1 rounded-xl border border-slate-300 px-3 py-2">
            <input type="number" name="capacity" required min="1" value="2" class="w-20 rounded-xl border border-slate-300 px-3 py-2">
            <button type="submit" class="rounded-xl bg-slate-800 text-white font-bold px-3">إضافة</button>
        </form>
    </div>
    @endif

    {{-- Seasons & Seasonal Pricing --}}
    @if($currentUser->hasPermission('seasons.manage'))
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 lg:col-span-2">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">برمجة المواسم والتسعير الموسمي</h2>
        <form method="POST" action="{{ route('seasons.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            @csrf
            <input type="text" name="season_name" required placeholder="اسم الموسم (مثال: موسم رمضان)" class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="date" name="start_date" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="date" name="end_date" required class="rounded-xl border border-slate-300 px-3 py-2">
            <div class="flex gap-2">
                <select name="price_type" class="flex-1 rounded-xl border border-slate-300 px-2 py-2 bg-white">
                    @foreach($priceTypes as $pt)
                        <option value="{{ $pt->value }}">{{ $pt->labelAr() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold px-4">إضافة موسم</button>
            </div>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($seasons as $season)
                <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/70">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-sm text-slate-800">{{ $season->seasonName }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">{{ $season->priceType }}</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">من {{ $season->startDate }} إلى {{ $season->endDate }}</div>
                    <div class="text-xs text-slate-600 mt-2">عدد الغرف المسعّرة: <strong>{{ count($season->roomPrices) }}</strong></div>
                </div>
            @endforeach
        </div>

        @if(!empty($seasons))
        <form method="POST" action="{{ route('seasons.room-price') }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs">
            @csrf
            <span class="font-bold text-slate-700">تعيين سعر غرفة في موسم:</span>
            <select name="season_id" class="rounded-xl border border-slate-300 px-3 py-2 bg-white">
                @foreach($seasons as $s)
                    <option value="{{ $s->seasonId }}">{{ $s->seasonName }}</option>
                @endforeach
            </select>
            <select name="room_id" class="rounded-xl border border-slate-300 px-3 py-2 bg-white">
                @foreach($board['floors'] as $flRooms)
                    @foreach($flRooms as $r)
                        <option value="{{ $r->roomId }}">غرفة {{ $r->roomNumber }} ({{ $r->roomTypeName }})</option>
                    @endforeach
                @endforeach
            </select>
            <input type="number" step="0.01" name="seasonal_price" required placeholder="السعر الموسمي" class="w-32 rounded-xl border border-slate-300 px-3 py-2">
            <button type="submit" class="rounded-xl bg-[#0F3D5E] text-white font-bold px-4 py-2">تثبيت السعر</button>
        </form>
        @endif
    </div>
    @endif
</div>

{{-- Rooms Table --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-sm font-extrabold text-slate-800">قائمة جميع الغرف ({{ $board['total_rooms'] }})</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-right">
            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">رقم الغرفة</th>
                    <th class="px-4 py-3">الطابق</th>
                    <th class="px-4 py-3">النوع والسعة</th>
                    <th class="px-4 py-3">السعر العادي</th>
                    <th class="px-4 py-3">السعر الفعّال اليوم</th>
                    <th class="px-4 py-3">الحالة</th>
                    @if($currentUser->hasPermission('rooms.manage'))
                    <th class="px-4 py-3">تحديث سريع</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($board['floors'] as $flRooms)
                    @foreach($flRooms as $room)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 font-extrabold text-slate-800">{{ $room->roomNumber }}</td>
                            <td class="px-4 py-3">الطابق {{ $room->floor }}</td>
                            <td class="px-4 py-3">{{ $room->roomTypeName }} ({{ $room->capacity }})</td>
                            <td class="px-4 py-3">{{ number_format($room->basePrice, 2) }}</td>
                            <td class="px-4 py-3 font-bold text-sky-700">
                                {{ number_format($room->effectivePrice, 2) }}
                                @if($room->activeSeasonName)
                                    <span class="text-[10px] text-amber-600">({{ $room->activeSeasonName }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-bold text-[11px]"
                                      style="background-color: {{ $room->statusColor }}20; color: {{ $room->statusColor }};">
                                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $room->statusColor }}"></span>
                                    {{ $room->statusName }}
                                </span>
                            </td>
                            @if($currentUser->hasPermission('rooms.manage'))
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('rooms.update', $room->roomId) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="room_number" value="{{ $room->roomNumber }}">
                                    <input type="hidden" name="floor" value="{{ $room->floor }}">
                                    <input type="hidden" name="room_type_id" value="{{ $room->roomTypeId }}">
                                    <input type="number" step="0.01" name="base_price" value="{{ $room->basePrice }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1">
                                    <select name="status_id" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                        @foreach($roomStatuses as $st)
                                            <option value="{{ $st['status_id'] }}" @selected($st['status_id'] === $room->statusId)>{{ $st['status_name'] }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold">حفظ</button>
                                </form>
                            </td>
                            @endif
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
