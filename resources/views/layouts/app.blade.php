<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام إدارة الحجز والاستقبال الفندقي')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex bg-[#F4F7FA] text-slate-800 antialiased">

    @isset($currentUser)
    {{-- Deep Ocean Navy Right Sidebar (RTL) --}}
    <aside class="w-68 shrink-0 bg-gradient-to-b from-[#0F3D5E] via-[#12486F] to-[#0B2D47] text-white flex flex-col shadow-xl min-h-screen print:hidden">
        {{-- Brand --}}
        <div class="px-5 py-5 border-b border-white/10 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-400/20 border border-amber-300/40 flex items-center justify-center text-amber-300 font-extrabold text-lg">
                ★
            </div>
            <div>
                <div class="font-extrabold tracking-wide text-base leading-tight">OTELPREMIO</div>
                <div class="text-xs text-sky-200/80">نظام إدارة الحجز والاستقبال</div>
            </div>
        </div>

        {{-- User Badge --}}
        <div class="px-4 py-3.5 bg-white/5 border-b border-white/10 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-sky-400/20 border border-sky-300/30 flex items-center justify-center font-bold text-sm shrink-0">
                    {{ mb_substr($currentUser->fullName, 0, 1) }}
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-bold truncate">{{ $currentUser->fullName }}</div>
                    <div class="text-[11px] text-amber-300 font-medium truncate">{{ $currentUser->roleName }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="تسجيل الخروج" class="p-1.5 rounded-lg hover:bg-white/10 text-sky-200 hover:text-white transition text-xs">
                    خروج
                </button>
            </form>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-sky-500/25 text-white font-bold border border-sky-400/30' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🏨</span><span>مخطط الغرف (Room Rack)</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-sky-300/60">الحجوزات والنزلاء</div>
            @if($currentUser->hasPermission('bookings.create'))
            <a href="{{ route('bookings.create') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('bookings.create') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>➕</span><span>حجز جديد</span>
            </a>
            @endif
            <a href="{{ route('bookings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('bookings.index', 'bookings.show') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>📋</span><span>إدارة الحجوزات والعقود</span>
            </a>
            <a href="{{ route('customers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('customers.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>👥</span><span>سجل النزلاء</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-sky-300/60">المكاتب الأمامية والغرف</div>
            <a href="{{ route('operations.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('operations.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🔄</span><span>التمديد والنقل والفحص</span>
            </a>
            <a href="{{ route('rooms.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('rooms.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🛏️</span><span>الغرف والمواسم والتسعير</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-sky-300/60">الخدمات والمالية</div>
            <a href="{{ route('services.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('services.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🍽️</span><span>فواتير الخدمات الخارجية</span>
            </a>
            @if($currentUser->hasPermission('invoices.view'))
            <a href="{{ route('invoices.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('invoices.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🧾</span><span>الفواتير وسندات القبض</span>
            </a>
            @endif
            <a href="{{ route('cancellations.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('cancellations.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>↩️</span><span>الإلغاء والقيود المعاكسة</span>
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] font-bold text-sky-300/60">التقارير والإدارة</div>
            @if($currentUser->hasPermission('reports.view'))
            <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('reports.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>📊</span><span>التقارير التشغيلية والمالية</span>
            </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('notifications.*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🔔</span><span>سجل إشعارات العملاء</span>
            </a>
            @if($currentUser->hasPermission('users.manage'))
            <a href="{{ route('admin.users') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.users*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🔐</span><span>المستخدمون والصلاحيات</span>
            </a>
            @endif
            @if($currentUser->hasPermission('audit.view'))
            <a href="{{ route('admin.audit-logs') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.audit-logs') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>🛡️</span><span>سجل التدقيق (Audit Log)</span>
            </a>
            @endif
            @if($currentUser->hasPermission('backup.manage'))
            <a href="{{ route('admin.backups') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.backups*') ? 'bg-sky-500/25 text-white font-bold' : 'text-sky-100/85 hover:bg-white/10' }}">
                <span>💾</span><span>النسخ الاحتياطي</span>
            </a>
            @endif
        </nav>
    </aside>
    @endisset

    <main class="flex-1 min-w-0 flex flex-col">
        @isset($currentUser)
        <header class="bg-white border-b border-slate-200 px-6 py-3.5 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">@yield('page_title', 'لوحة الاستقبال')</h1>
                <p class="text-xs text-slate-500">@yield('page_subtitle', 'نظام إدارة الحجز والاستقبال الفندقي')</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                @if($currentUser->hasPermission('bookings.create'))
                <a href="{{ route('bookings.create') }}" class="px-3.5 py-2 rounded-lg bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold transition shadow-sm">
                    + حجز جديد
                </a>
                @endif
                <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold">
                    مخطط الغرف
                </a>
            </div>
        </header>
        @endisset

        <div class="p-6 space-y-4">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                    ✓ {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                    ⚠ {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

</body>
</html>
