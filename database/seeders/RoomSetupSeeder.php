<?php

namespace Database\Seeders;

use App\BLL\Enums\PriceType;
use App\BLL\Enums\RoomStatusCode;
use App\DAL\Models\Room;
use App\DAL\Models\RoomStatus;
use App\DAL\Models\RoomType;
use App\DAL\Models\Season;
use App\DAL\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomSetupSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [];
        foreach (RoomStatusCode::cases() as $code) {
            $statuses[$code->value] = RoomStatus::query()->updateOrCreate(
                ['status_code' => $code->value],
                [
                    'status_name' => $code->labelAr(),
                    'color' => $code->defaultColor(),
                ]
            );
        }

        $typeDefs = [
            ['type_name' => 'مفرد', 'capacity' => 1, 'base' => 250],
            ['type_name' => 'مزدوج', 'capacity' => 2, 'base' => 380],
            ['type_name' => 'جناح', 'capacity' => 4, 'base' => 650],
            ['type_name' => 'مجلس', 'capacity' => 10, 'base' => 900],
            ['type_name' => 'قاعة', 'capacity' => 50, 'base' => 2200],
        ];

        $types = [];
        foreach ($typeDefs as $def) {
            $types[$def['type_name']] = RoomType::query()->updateOrCreate(
                ['type_name' => $def['type_name']],
                ['capacity' => $def['capacity']]
            );
        }

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $roomsMatrix = [
            // Floor 4
            ['401', 4, 'مفرد', 250, RoomStatusCode::OCCUPIED->value],
            ['402', 4, 'مزدوج', 380, RoomStatusCode::AVAILABLE->value],
            ['403', 4, 'مزدوج', 380, RoomStatusCode::OCCUPIED->value],
            ['404', 4, 'جناح', 650, RoomStatusCode::RESERVED->value],
            ['405', 4, 'مفرد', 250, RoomStatusCode::CLEANING->value],
            ['406', 4, 'جناح', 680, RoomStatusCode::AVAILABLE->value],
            // Floor 3
            ['301', 3, 'مفرد', 240, RoomStatusCode::AVAILABLE->value],
            ['302', 3, 'مزدوج', 360, RoomStatusCode::OCCUPIED->value],
            ['303', 3, 'مزدوج', 360, RoomStatusCode::AVAILABLE->value],
            ['304', 3, 'جناح', 620, RoomStatusCode::RESERVED->value],
            ['305', 3, 'مفرد', 240, RoomStatusCode::MAINTENANCE->value],
            ['306', 3, 'جناح', 620, RoomStatusCode::AVAILABLE->value],
            // Floor 2
            ['201', 2, 'مفرد', 230, RoomStatusCode::AVAILABLE->value],
            ['202', 2, 'مزدوج', 350, RoomStatusCode::AVAILABLE->value],
            ['203', 2, 'مزدوج', 350, RoomStatusCode::CLEANING->value],
            ['204', 2, 'جناح', 600, RoomStatusCode::AVAILABLE->value],
            ['205', 2, 'مفرد', 230, RoomStatusCode::OUT_OF_SERVICE->value],
            ['206', 2, 'مجلس', 900, RoomStatusCode::AVAILABLE->value],
            // Floor 1
            ['101', 1, 'مجلس', 900, RoomStatusCode::AVAILABLE->value],
            ['102', 1, 'قاعة', 2200, RoomStatusCode::AVAILABLE->value],
        ];

        $seededRooms = [];
        foreach ($roomsMatrix as [$num, $floor, $typeName, $basePrice, $statusCode]) {
            $seededRooms[] = Room::query()->updateOrCreate(
                ['room_number' => $num],
                [
                    'floor' => $floor,
                    'base_price' => $basePrice,
                    'room_type_id' => $types[$typeName]->room_type_id,
                    'status_id' => $statuses[$statusCode]->status_id,
                    'managed_by_user_id' => $admin->user_id,
                ]
            );
        }

        // Seed Seasons (active current peak season + upcoming holiday season)
        $currentSeason = Season::query()->updateOrCreate(
            ['season_name' => 'موسم الشتاء والفعاليات'],
            [
                'start_date' => Carbon::today()->subDays(10)->toDateString(),
                'end_date' => Carbon::today()->addDays(45)->toDateString(),
                'price_type' => PriceType::SEASONAL->value,
            ]
        );

        Season::query()->updateOrCreate(
            ['season_name' => 'موسم الأعياد الذروة'],
            [
                'start_date' => Carbon::today()->addDays(60)->toDateString(),
                'end_date' => Carbon::today()->addDays(90)->toDateString(),
                'price_type' => PriceType::PEAK->value,
            ]
        );

        foreach ($seededRooms as $room) {
            $seasonalPrice = round((float) $room->base_price * 1.25, 2);
            DB::table('room_season_prices')->updateOrInsert(
                ['room_id' => $room->room_id, 'season_id' => $currentSeason->season_id],
                ['seasonal_price' => $seasonalPrice, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
