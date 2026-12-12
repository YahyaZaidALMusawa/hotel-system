<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Enums\Permission;
use App\BLL\Services\AuditLogService;
use App\BLL\Services\BackupService;
use App\BLL\Services\NotificationService;
use App\BLL\Services\ReportService;
use App\BLL\Services\UserManagementService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController
{
    use ResolvesActor;

    public function __construct(
        private readonly UserManagementService $users,
        private readonly AuditLogService $auditLogs,
        private readonly NotificationService $notifications,
        private readonly ReportService $reports,
        private readonly BackupService $backups,
    ) {}

    public function usersIndex(Request $request): View
    {
        $actor = $this->actor($request);

        return view('admin.users', [
            'users' => $this->users->listUsers($actor),
            'roles' => $this->users->listRoles($actor),
            'allPermissions' => Permission::cases(),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->users->createUser(
                $this->actor($request),
                $validated['full_name'],
                $validated['username'],
                $validated['password'],
                $validated['phone'] ?? null,
                (int) $validated['role_id'],
                true
            );
        }, 'تم إنشاء حساب الموظف بنجاح.');
    }

    public function updateUser(Request $request, int $userId): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        return $this->handleAction(function () use ($request, $userId, $validated) {
            $this->users->updateUser(
                $this->actor($request),
                $userId,
                $validated['full_name'],
                $validated['phone'] ?? null,
                (int) $validated['role_id'],
                (bool) ($validated['is_active'] ?? false),
                $validated['password'] ?? null
            );
        }, 'تم تحديث بيانات المستخدم بنجاح.');
    }

    public function updateRolePermissions(Request $request, int $roleId): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
        ]);

        return $this->handleAction(function () use ($request, $roleId, $validated) {
            $this->users->updateRolePermissions(
                $this->actor($request),
                $roleId,
                $validated['permissions'] ?? []
            );
        }, 'تم تحديث صلاحيات الدور الوظيفي بنجاح.');
    }

    public function auditLogs(Request $request): View
    {
        $actor = $this->actor($request);

        return view('admin.audit_logs', [
            'logs' => $this->auditLogs->search(
                $actor,
                $request->input('operation_type'),
                $request->filled('user_id') ? (int) $request->input('user_id') : null,
                $request->input('from_date'),
                $request->input('to_date'),
            ),
            'filters' => $request->only(['operation_type', 'user_id', 'from_date', 'to_date']),
        ]);
    }

    public function notifications(Request $request): View
    {
        return view('admin.notifications', [
            'notifications' => $this->notifications->list($this->actor($request)),
        ]);
    }

    public function reports(Request $request): View
    {
        $period = $request->input('period', 'monthly');
        $refDate = $request->input('date');

        return view('admin.reports', [
            'report' => $this->reports->generatePeriodReport($this->actor($request), $period, $refDate),
            'period' => $period,
            'refDate' => $refDate,
        ]);
    }

    public function backups(Request $request): View
    {
        return view('admin.backups', [
            'backups' => $this->backups->listBackups($this->actor($request)),
        ]);
    }

    public function createBackup(Request $request): RedirectResponse
    {
        return $this->handleAction(function () use ($request) {
            $this->backups->createBackup($this->actor($request));
        }, 'تم إنشاء نسخة احتياطية لقاعدة البيانات بنجاح.');
    }

    public function downloadBackup(Request $request, string $filename): BinaryFileResponse
    {
        $backups = $this->backups->listBackups($this->actor($request));
        foreach ($backups as $b) {
            if ($b['filename'] === basename($filename)) {
                return response()->download($b['path']);
            }
        }

        abort(404);
    }
}
