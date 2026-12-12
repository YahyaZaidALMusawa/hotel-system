@extends('layouts.app')

@section('title', 'النسخ الاحتياطي')
@section('page_title', 'النسخ الاحتياطي لقاعدة البيانات')
@section('page_subtitle', 'إنشاء وتحميل نسخ احتياطية آمنة من بيانات النظام')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-extrabold text-[#0F3D5E]">النسخ الاحتياطية المتاحة ({{ count($backups) }})</h2>
        <form method="POST" action="{{ route('admin.backups.create') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold text-xs">
                + إنشاء نسخة احتياطية الآن
            </button>
        </form>
    </div>

    <div class="space-y-2 text-xs">
        @forelse($backups as $b)
            <div class="flex items-center justify-between p-3 rounded-xl border border-slate-100 bg-slate-50">
                <div>
                    <div class="font-bold text-slate-800">{{ $b['filename'] }}</div>
                    <div class="text-slate-500">التاريخ: {{ $b['created_at'] }} — الحجم: {{ number_format($b['size_bytes'] / 1024, 1) }} KB</div>
                </div>
                <a href="{{ route('admin.backups.download', $b['filename']) }}" class="px-3 py-1.5 rounded-lg bg-[#0F3D5E] text-white font-bold">تنزيل</a>
            </div>
        @empty
            <p class="text-xs text-slate-400">لم يتم إنشاء نسخ احتياطية بعد.</p>
        @endforelse
    </div>
</div>
@endsection
