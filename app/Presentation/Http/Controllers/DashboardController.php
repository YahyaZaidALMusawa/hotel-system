<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Services\ReportService;
use App\BLL\Services\RoomManagementService;
use App\BLL\Services\RoomRackService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    use ResolvesActor;

    public function __construct(
        private readonly RoomRackService $roomRack,
        private readonly RoomManagementService $rooms,
        private readonly ReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        $actor = $this->actor($request);
        $floor = $request->filled('floor') ? (int) $request->input('floor') : null;
        $roomTypeId = $request->filled('room_type_id') ? (int) $request->input('room_type_id') : null;
        $statusCode = $request->input('status_code');
        $search = $request->input('search');

        return view('dashboard.index', [
            'board' => $this->roomRack->getBoard($actor, $floor, $roomTypeId, $statusCode, $search),
            'roomTypes' => $this->rooms->listRoomTypes($actor),
            'movements' => $this->reports->getTodayFrontDeskMovements($actor),
            'dailyReport' => $actor->hasPermission('reports.view')
                ? $this->reports->generatePeriodReport($actor, 'daily')
                : null,
            'filters' => [
                'floor' => $floor,
                'room_type_id' => $roomTypeId,
                'status_code' => $statusCode,
                'search' => $search,
            ],
        ]);
    }
}
