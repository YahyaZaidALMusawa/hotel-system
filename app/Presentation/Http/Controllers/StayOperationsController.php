<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Services\InspectionService;
use App\BLL\Services\RoomRackService;
use App\BLL\Services\RoomTransferService;
use App\BLL\Services\StayExtensionService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StayOperationsController
{
    use ResolvesActor;

    public function __construct(
        private readonly StayExtensionService $extensions,
        private readonly RoomTransferService $transfers,
        private readonly InspectionService $inspections,
        private readonly RoomRackService $roomRack,
    ) {}

    public function index(Request $request): View
    {
        $actor = $this->actor($request);

        return view('operations.index', [
            'extensions' => $this->extensions->listExtensions($actor),
            'transfers' => $this->transfers->listTransfers($actor),
            'inspections' => $actor->hasPermission('inspections.manage')
                ? $this->inspections->listInspections($actor)
                : [],
            'pendingInspections' => $actor->hasPermission('inspections.manage')
                ? $this->inspections->listPendingRooms($actor)
                : [],
            'maintenanceBoard' => $this->roomRack->getBoard($actor, statusCode: 'MAINTENANCE'),
        ]);
    }

    public function extendStay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_room_id' => ['required', 'integer'],
            'new_check_out' => ['required', 'date'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->extensions->extendStay(
                $this->actor($request),
                (int) $validated['booking_room_id'],
                $validated['new_check_out']
            );
        }, 'تم تمديد الإقامة وتحديث التكلفة بنجاح.');
    }

    public function transferRoom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_room_id' => ['required', 'integer'],
            'to_room_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->transfers->transferRoom(
                $this->actor($request),
                (int) $validated['booking_room_id'],
                (int) $validated['to_room_id'],
                $validated['reason']
            );
        }, 'تم نقل النزيل إلى الغرفة الجديدة وتحديث الحالات بنجاح.');
    }

    public function recordInspection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_room_id' => ['required', 'integer'],
            'has_damage' => ['nullable', 'boolean'],
            'damage_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->inspections->recordInspection(
                $this->actor($request),
                (int) $validated['booking_room_id'],
                (bool) ($validated['has_damage'] ?? false),
                (float) ($validated['damage_cost'] ?? 0),
                true
            );
        }, 'تم تسجيل نتيجة الفحص وتحديث حالة الغرفة بنجاح.');
    }

    public function markRoomReady(Request $request, int $roomId): RedirectResponse
    {
        return $this->handleAction(function () use ($request, $roomId) {
            $this->inspections->markRoomReady($this->actor($request), $roomId);
        }, 'تم تجهيز الغرفة وإتاحتها للتسكين بنجاح.');
    }
}
