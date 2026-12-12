<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Enums\PriceType;
use App\BLL\Services\RoomManagementService;
use App\BLL\Services\RoomRackService;
use App\BLL\Services\SeasonPricingService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController
{
    use ResolvesActor;

    public function __construct(
        private readonly RoomRackService $roomRack,
        private readonly RoomManagementService $rooms,
        private readonly SeasonPricingService $seasons,
    ) {}

    public function index(Request $request): View
    {
        $actor = $this->actor($request);

        return view('rooms.index', [
            'board' => $this->roomRack->getBoard($actor),
            'roomTypes' => $this->rooms->listRoomTypes($actor),
            'roomStatuses' => $this->rooms->listRoomStatuses($actor),
            'seasons' => $this->seasons->listSeasons($actor),
            'priceTypes' => PriceType::cases(),
        ]);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:20'],
            'floor' => ['required', 'integer'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'room_type_id' => ['required', 'integer'],
            'status_id' => ['nullable', 'integer'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->rooms->createRoom(
                $this->actor($request),
                $validated['room_number'],
                (int) $validated['floor'],
                (float) $validated['base_price'],
                (int) $validated['room_type_id'],
                isset($validated['status_id']) ? (int) $validated['status_id'] : null
            );
        }, 'تمت إضافة الغرفة بنجاح.');
    }

    public function updateRoom(Request $request, int $roomId): RedirectResponse
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:20'],
            'floor' => ['required', 'integer'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'room_type_id' => ['required', 'integer'],
            'status_id' => ['required', 'integer'],
        ]);

        return $this->handleAction(function () use ($request, $roomId, $validated) {
            $this->rooms->updateRoom(
                $this->actor($request),
                $roomId,
                $validated['room_number'],
                (int) $validated['floor'],
                (float) $validated['base_price'],
                (int) $validated['room_type_id'],
                (int) $validated['status_id']
            );
        }, 'تم تحديث بيانات الغرفة بنجاح.');
    }

    public function storeRoomType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type_name' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->rooms->createRoomType(
                $this->actor($request),
                $validated['type_name'],
                (int) $validated['capacity']
            );
        }, 'تمت إضافة نوع الغرفة بنجاح.');
    }

    public function storeSeason(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'season_name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'price_type' => ['required', 'string'],
            'room_prices' => ['nullable', 'array'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->seasons->createSeason(
                $this->actor($request),
                $validated['season_name'],
                $validated['start_date'],
                $validated['end_date'],
                $validated['price_type'],
                $validated['room_prices'] ?? []
            );
        }, 'تم حفظ الموسم وأسعاره بنجاح.');
    }

    public function setSeasonalPrice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'season_id' => ['required', 'integer'],
            'room_id' => ['required', 'integer'],
            'seasonal_price' => ['required', 'numeric', 'min:0'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->seasons->setRoomSeasonalPrice(
                $this->actor($request),
                (int) $validated['season_id'],
                (int) $validated['room_id'],
                (float) $validated['seasonal_price']
            );
        }, 'تم تحديث السعر الموسمي للغرفة.');
    }

    public function availableJson(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'room_type_id' => ['nullable', 'integer'],
        ]);

        $rooms = $this->roomRack->findAvailableRooms(
            $this->actor($request),
            $validated['check_in_date'],
            $validated['check_out_date'],
            isset($validated['room_type_id']) ? (int) $validated['room_type_id'] : null
        );

        return response()->json(['rooms' => $rooms]);
    }
}
