<?php

namespace App\BLL\Services;

use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\Permission;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\ReportRepositoryInterface;
use Carbon\Carbon;

class ReportService
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
        private readonly BookingRepositoryInterface $bookings,
        private readonly PermissionService $permissions,
    ) {}

    public function generatePeriodReport(UserDTO $actor, string $period = 'daily', ?string $referenceDate = null): array
    {
        $this->permissions->authorize($actor, Permission::REPORTS_VIEW);

        $ref = $referenceDate ? Carbon::parse($referenceDate) : Carbon::today();

        [$from, $to, $label] = match ($period) {
            'weekly' => [$ref->copy()->startOfWeek()->toDateString(), $ref->copy()->endOfWeek()->toDateString(), 'التقرير الأسبوعي'],
            'monthly' => [$ref->copy()->startOfMonth()->toDateString(), $ref->copy()->endOfMonth()->toDateString(), 'التقرير الشهري'],
            'yearly' => [$ref->copy()->startOfYear()->toDateString(), $ref->copy()->endOfYear()->toDateString(), 'التقرير السنوي'],
            default => [$ref->toDateString(), $ref->toDateString(), 'التقرير اليومي'],
        };

        $data = $this->reports->operationalAndFinancialSummary($from, $to);
        $data['period'] = $period;
        $data['period_label'] = $label;

        return $data;
    }

    public function getTodayFrontDeskMovements(UserDTO $actor): array
    {
        $this->permissions->authorize($actor, Permission::DASHBOARD_VIEW);

        $today = Carbon::today()->toDateString();

        return [
            'arrivals' => $this->bookings->todayArrivals($today)->map(fn ($b) => [
                'booking_id' => (int) $b->booking_id,
                'customer_name' => $b->customer?->full_name ?? '',
                'customer_phone' => $b->customer?->phone ?? '',
                'booking_status' => $b->booking_status,
                'rooms' => $b->bookingRooms->map(fn ($br) => $br->room?->room_number)->filter()->implode('، '),
            ])->all(),
            'departures' => $this->bookings->todayDepartures($today)->map(fn ($b) => [
                'booking_id' => (int) $b->booking_id,
                'customer_name' => $b->customer?->full_name ?? '',
                'customer_phone' => $b->customer?->phone ?? '',
                'booking_status' => $b->booking_status,
                'rooms' => $b->bookingRooms->map(fn ($br) => $br->room?->room_number)->filter()->implode('، '),
            ])->all(),
        ];
    }
}
