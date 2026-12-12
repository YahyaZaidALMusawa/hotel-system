@extends('layouts.app')

@section('title', 'المستخدمون والصلاحيات')
@section('page_title', 'إدارة المستخدمين والأدوار والصلاحيات (RBAC)')
@section('page_subtitle', 'إنشاء حسابات الموظفين وتخصيص صلاحيات كل دور وظيفي')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-extrabold text-[#0F3D5E] mb-3">إضافة موظف جديد</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="full_name" required placeholder="الاسم الكامل" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="username" required placeholder="اسم المستخدم" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <input type="password" name="password" required minlength="6" placeholder="كلمة المرور (6+ أحرف)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="phone" placeholder="رقم الهاتف" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <select name="role_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                @foreach($roles as $role)
                    <option value="{{ $role->roleId }}">{{ $role->roleName }}</option>
                @endforeach
            </select>
            <button type="submit" class="w-full rounded-xl bg-[#0284C7] text-white font-bold py-2.5">إنشاء الحساب</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800">حسابات الموظفين ({{ count($users) }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">الاسم</th>
                        <th class="px-4 py-3">المستخدم</th>
                        <th class="px-4 py-3">الدور</th>
                        <th class="px-4 py-3">الحالة</th>
                        <th class="px-4 py-3">تحديث</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-4 py-3 font-bold">{{ $u->fullName }}</td>
                            <td class="px-4 py-3">{{ $u->username }}</td>
                            <td class="px-4 py-3">{{ $u->roleName }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full font-bold text-[11px] {{ $u->isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $u->isActive ? 'نشط' : 'موقوف' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.users.update', $u->userId) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="full_name" value="{{ $u->fullName }}">
                                    <input type="hidden" name="phone" value="{{ $u->phone }}">
                                    <select name="role_id" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                        @foreach($roles as $r)
                                            <option value="{{ $r->roleId }}" @selected($r->roleId === $u->roleId)>{{ $r->roleName }}</option>
                                        @endforeach
                                    </select>
                                    <label class="flex items-center gap-1">
                                        <input type="checkbox" name="is_active" value="1" @checked($u->isActive)>
                                        <span>نشط</span>
                                    </label>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold">حفظ</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Role Permissions Editor --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    @foreach($roles as $role)
        <form method="POST" action="{{ route('admin.roles.permissions', $role->roleId) }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h3 class="text-sm font-extrabold text-[#0F3D5E]">{{ $role->roleName }}</h3>
                @if(in_array('*', $role->permissions, true))
                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">صلاحيات كاملة (*)</span>
                @endif
            </div>
            @if(!in_array('*', $role->permissions, true))
                <div class="max-h-60 overflow-y-auto space-y-1.5">
                    @foreach($allPermissions as $perm)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->value }}" @checked(in_array($perm->value, $role->permissions, true))>
                            <span>{{ $perm->labelAr() }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#0F3D5E] text-white font-bold py-2">حفظ الصلاحيات</button>
            @endif
        </form>
    @endforeach
</div>
@endsection
