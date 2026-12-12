<?php

namespace App\BLL\Services;

use App\BLL\DTOs\SeasonDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\SeasonRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Models\Room;
use App\DAL\Models\Season;
use Carbon\Carbon;

class SeasonPricingService
{
    public function __construct(
        private readonly SeasonRepositoryInterface $seasons,
        private readonly RoomRepositoryInterface $rooms,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return array<SeasonDTO> */
    public function listSeasons(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::ROOMS_VIEW);

        return $this->seasons
            ->allWithPrices()
            ->map(fn (Season $s) => $this->toDto($s))
            ->all();
    }

    public function createSeason(
        UserDTO $actor,
        string $seasonName,
        string $startDate,
        string $endDate,
        string $priceType,
        array $roomPrices = [],
    ): SeasonDTO {
        $this->permissions->authorize($actor, Permission::SEASONS_MANAGE);

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        if ($end->lt($start)) {
            throw new BusinessRuleException('تاريخ نهاية الموسم يجب أن يكون مساوياً لتاريخ البداية أو بعده.');
        }

        return $this->tx->run(function () use ($actor, $seasonName, $start, $end, $priceType, $roomPrices) {
            $season = $this->seasons->create([
                'season_name' => trim($seasonName),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'price_type' => $priceType,
            ]);

            foreach ($roomPrices as $roomId => $price) {
                if ($price !== null && $price !== '' && (float) $price >= 0) {
                    $this->seasons->upsertRoomSeasonalPrice((int) $roomId, (int) $season->season_id, (float) $price);
                }
            }

            $this->auditLog->log($actor->userId, 'SEASON_CREATE', "إضافة موسم تسعير: {$season->season_name} ({$start->toDateString()} - {$end->toDateString()})");

            return $this->toDto($this->seasons->findById((int) $season->season_id));
        });
    }

    public function setRoomSeasonalPrice(UserDTO $actor, int $seasonId, int $roomId, float $price): void
    {
        $this->permissions->authorize($actor, Permission::SEASONS_MANAGE);

        if ($price < 0) {
            throw new BusinessRuleException('السعر الموسمي لا يمكن أن يكون سالباً.');
        }

        $season = $this->seasons->findById($seasonId);
        $room = $this->rooms->findById($roomId);
        if (! $season || ! $room) {
            throw new EntityNotFoundException('الموسم أو الغرفة غير موجودة.');
        }

        $this->tx->run(function () use ($actor, $season, $room, $price) {
            $this->seasons->upsertRoomSeasonalPrice((int) $room->room_id, (int) $season->season_id, $price);
            $this->auditLog->log($actor->userId, 'ROOM_SEASON_PRICE_SET', "تحديد سعر الغرفة {$room->room_number} في موسم {$season->season_name}: {$price}");
        });
    }

    /**
     * Resolve effective nightly price for a room on a check-in date.
     * Uses seasonal price automatically if an active season matches, otherwise falls back to room base_price.
     *
     * @return array{price: float, season_name: ?string}
     */
    public function resolveEffectivePrice(Room $room, ?string $date = null): array
    {
        $targetDate = $date ?? Carbon::today()->toDateString();
        $activeSeason = $this->seasons->findActiveSeasonForDate($targetDate);

        if ($activeSeason) {
            $seasonalPrice = $this->seasons->getSeasonalPriceForRoom((int) $room->room_id, (int) $activeSeason->season_id);
            if ($seasonalPrice !== null) {
                return [
                    'price' => $seasonalPrice,
                    'season_name' => $activeSeason->season_name,
                ];
            }
        }

        return [
            'price' => (float) $room->base_price,
            'season_name' => null,
        ];
    }

    private function toDto(Season $season): SeasonDTO
    {
        $prices = $season->rooms->map(fn (Room $room) => [
            'room_id' => (int) $room->room_id,
            'room_number' => $room->room_number,
            'room_type' => $room->roomType?->type_name ?? '',
            'base_price' => (float) $room->base_price,
            'seasonal_price' => (float) $room->pivot->seasonal_price,
        ])->all();

        return new SeasonDTO(
            seasonId: (int) $season->season_id,
            seasonName: $season->season_name,
            startDate: $season->start_date->format('Y-m-d'),
            endDate: $season->end_date->format('Y-m-d'),
            priceType: $season->price_type,
            roomPrices: $prices,
        );
    }
}
