@extends('layouts.app')

@section('title', 'سجل إشعارات العملاء')
@section('page_title', 'سجل إشعارات العملاء (SMS / Email / WhatsApp)')
@section('page_subtitle', 'متابعة حالة تسليم الإشعارات المرسلة عند الحجز والوصول والمغادرة والإلغاء')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-right">
            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">التاريخ</th>
                    <th class="px-4 py-3">الحجز / النزيل</th>
                    <th class="px-4 py-3">القناة</th>
                    <th class="px-4 py-3">حالة التسليم</th>
                    <th class="px-4 py-3">المحتوى</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($notifications as $n)
                    <tr>
                        <td class="px-4 py-3 font-bold">{{ $n->notificationId }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $n->notificationDate }}</td>
                        <td class="px-4 py-3">#{{ $n->bookingId }} — {{ $n->customerName }} ({{ $n->customerPhone }})</td>
                        <td class="px-4 py-3 font-bold">{{ $n->channel }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold">{{ $n->deliveryStatus }}</span></td>
                        <td class="px-4 py-3">{{ $n->notificationContent }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">لا توجد إشعارات مرسلة بعد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
