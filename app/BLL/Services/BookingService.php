<?php

namespace App\BLL\Services;

use App\BLL\DTOs\BookingDTO;
use App\BLL\DTOs\UserDTO;
use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\NotificationChannel;
use App\BLL\Enums\Permission;
use App\BLL\Enums\RoomStatusCode;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\CustomerRepositoryInterface;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Models\Booking;
use App\DAL\Models\BookingRoom;
use Carbon\Carbon;

class BookingService
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly CustomerRepositoryInterface $customers,
        private readonly RoomRepositoryInterface $rooms,
        private readonly SeasonPricingService $pricing,
        private readonly RoomManagementService $roomManagement,
        private readonly NotificationService $notifications,
        private readonly TransactionManagerInterface $tx,
        private readonly PermissionService $permissions,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return array<BookingDTO> */
    public function listBookings(UserDTO $actor, ?string $status = null, ?string $query = null, ?string $fromDate = null, ?string $toDate = null): array
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        return $this->bookings
            ->search($status, $query, $fromDate, $toDate)
            ->map(fn (Booking $b) => $this->mapToDto($b))
            ->all();
    }

    public function getBooking(UserDTO $actor, int $bookingId): BookingDTO
    {
        $this->permissions->authorize($actor, Permission::BOOKINGS_VIEW);

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        return $this->mapToDto($booking);
    }

    /**
     * Create a multi-room booking with companions, automatic seasonal price locking, contract generation,
     * room status updates, and customer notification.
     *
     * @param  array<array{room_id: int, check_in_date: string, check_out_date: string}>  $roomsInput
     * @param  array<array{full_name: string, id_number: string, relation: string}>  $companionsInput
     */
    public function createBooking(
        UserDTO $actor,
        int $customerId,
        array $roomsInput,
        array $companionsInput = [],
        ?string $specialRequests = null,
        float $discountAmount = 0.0,
        bool $confirmImmediately = true,
        bool $signContractNow = false,
        NotificationChannel $notificationChannel = NotificationChannel::WHATSAPP,
    ): BookingDTO {
        $this->permissions->authorize($actor, Permission::BOOKINGS_CREATE);

        $customer = $this->customers->findById($customerId);
        if (! $customer) {
            throw new EntityNotFoundException('النزيل المحدد غير موجود.');
        }

        if (empty($roomsInput)) {
            throw new BusinessRuleException('يجب اختيار غرفة واحدة على الأقل للحجز.');
        }

        if ($discountAmount < 0) {
            throw new BusinessRuleException('قيمة الخصم لا يمكن أن تكون سالبة.');
        }

        return $this->tx->run(function () use (
            $actor,
            $customer,
            $roomsInput,
            $companionsInput,
            $specialRequests,
            $discountAmount,
            $confirmImmediately,
            $signContractNow,
            $notificationChannel
        ) {
            $status = $confirmImmediately ? BookingStatus::CONFIRMED : BookingStatus::PENDING;

            $booking = $this->bookings->createBooking([
                'booking_date' => Carbon::today()->toDateString(),
                'booking_status' => $status->value,
                'special_requests' => $specialRequests,
                'discount_amount' => $discountAmount,
                'customer_id' => $customer->customer_id,
                'created_by_user_id' => $actor->userId,
            ]);

            $seenRoomIds = [];
            foreach ($roomsInput as $item) {
                $roomId = (int) $item['room_id'];
                if (in_array($roomId, $seenRoomIds, true)) {
                    throw new BusinessRuleException('لا يمكن تكرار نفس الغرفة مرتين في الحجز الواحد.');
                }
                $seenRoomIds[] = $roomId;

                $checkIn = Carbon::parse($item['check_in_date'])->startOfDay();
                $checkOut = Carbon::parse($item['check_out_date'])->startOfDay();
                if ($checkOut->lte($checkIn)) {
                    throw new BusinessRuleException('تاريخ المغادرة يجب أن يكون بعد تاريخ الدخول بليلة واحدة على الأقل.');
                }

                $room = $this->rooms->findById($roomId);
                if (! $room) {
                    throw new EntityNotFoundException("الغرفة رقم #{$roomId} غير موجودة.");
                }

                $blockedCodes = [RoomStatusCode::MAINTENANCE->value, RoomStatusCode::OUT_OF_SERVICE->value];
                if (in_array($room->status?->status_code, $blockedCodes, true)) {
                    throw new BusinessRuleException("الغرفة {$room->room_number} في حالة ({$room->status?->status_name}) ولا يمكن حجزها.");
                }

                if (! $this->rooms->isRoomAvailableForPeriod($roomId, $checkIn->toDateString(), $checkOut->toDateString())) {
                    throw new BusinessRuleException("الغرفة {$room->room_number} محجوزة أو مشغولة خلال الفترة المحددة.");
                }

                // Lock effective price (seasonal or base) at booking time
                $resolved = $this->pricing->resolveEffectivePrice($room, $checkIn->toDateString());

                $this->bookings->addBookingRoom([
                    'booking_id' => $booking->booking_id,
                    'room_id' => $roomId,
                    'check_in_date' => $checkIn->toDateString(),
                    'check_out_date' => $checkOut->toDateString(),
                    'nightly_price' => $resolved['price'],
                ]);

                if ($room->status?->status_code === RoomStatusCode::AVAILABLE->value) {
                    $this->roomManagement->transitionRoomStatus(
                        $roomId,
                        RoomStatusCode::RESERVED,
                        $actor->userId,
                        "حجز رقم #{$booking->booking_id}"
                    );
                }
            }

            $validCompanions = array_values(array_filter(
                $companionsInput,
                fn (array $c) => trim($c['full_name'] ?? '') !== ''
            ));
            $this->bookings->replaceCompanions((int) $booking->booking_id, $validCompanions);

            $contractNo = sprintf('CNT-%s-%05d', Carbon::now()->format('Y'), $booking->booking_id);
            $this->bookings->createOrUpdateContract(
                (int) $booking->booking_id,
                $contractNo,
                Carbon::today()->toDateString(),
                $signContractNow
            );

            $this->notifications->sendForBooking(
                (int) $booking->booking_id,
                "عزيزي {$customer->full_name}، تم تسجيل حجزكم رقم #{$booking->booking_id} بحالة ({$status->labelAr()}). عقد رقم {$contractNo}.",
                $notificationChannel,
                $actor->userId
            );

            $this->auditLog->log($actor->userId, 'BOOKING_CREATE', "إنشاء حجز #{$booking->booking_id} للنزيل {$customer->full_name} بعدد " . count($roomsInput) . ' غرف');

            return $this->mapToDto($this->bookings->findByIdWithDetails((int) $booking->booking_id));
        });
    }

    /**
     * Edit booking metadata, discount, special requests, companions, or confirm a pending booking.
     */
    public function updateBooking(
        UserDTO $actor,
        int $bookingId,
        ?string $specialRequests,
        float $discountAmount,
        ?string $bookingStatus = null,
        ?array $companionsInput = null,
        ?bool $signContract = null,
    ): BookingDTO {
        $this->permissions->authorize($actor, Permission::BOOKINGS_EDIT);

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        if (in_array($booking->booking_status, [BookingStatus::CHECKED_OUT->value, BookingStatus::CANCELLED->value], true)) {
            throw new BusinessRuleException('لا يمكن تعديل حجز مغادر أو ملغى.');
        }

        if ($discountAmount < 0) {
            throw new BusinessRuleException('قيمة الخصم لا يمكن أن تكون سالبة.');
        }

        return $this->tx->run(function () use ($actor, $booking, $specialRequests, $discountAmount, $bookingStatus, $companionsInput, $signContract) {
            $update = [
                'special_requests' => $specialRequests,
                'discount_amount' => $discountAmount,
            ];

            if ($bookingStatus === BookingStatus::CONFIRMED->value && $booking->booking_status === BookingStatus::PENDING->value) {
                $update['booking_status'] = BookingStatus::CONFIRMED->value;
            }

            $this->bookings->updateBooking((int) $booking->booking_id, $update);

            if ($companionsInput !== null) {
                $validCompanions = array_values(array_filter(
                    $companionsInput,
                    fn (array $c) => trim($c['full_name'] ?? '') !== ''
                ));
                $this->bookings->replaceCompanions((int) $booking->booking_id, $validCompanions);
            }

            if ($signContract !== null && $booking->contract) {
                $this->bookings->createOrUpdateContract(
                    (int) $booking->booking_id,
                    $booking->contract->contract_no,
                    $booking->contract->contract_date->format('Y-m-d'),
                    $signContract
                );
            }

            $this->auditLog->log($actor->userId, 'BOOKING_UPDATE', "تعديل بيانات الحجز #{$booking->booking_id}");

            return $this->mapToDto($this->bookings->findByIdWithDetails((int) $booking->booking_id));
        });
    }

    /**
     * Check-in workflow: verifies room readiness (cannot check in if CLEANING/MAINTENANCE/OUT_OF_SERVICE),
     * verifies/signs contract, updates booking status to checked_in, and marks rooms OCCUPIED.
     */
    public function checkIn(UserDTO $actor, int $bookingId, bool $signContract = true): BookingDTO
    {
        $this->permissions->authorize($actor, Permission::CHECKIN_EXECUTE);

        $booking = $this->bookings->findByIdWithDetails($bookingId);
        if (! $booking) {
            throw new EntityNotFoundException("الحجز رقم #{$bookingId} غير موجود.");
        }

        if (! in_array($booking->booking_status, [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value], true)) {
            throw new BusinessRuleException('لا يمكن تسجيل الوصول إلا لحجز مبدئي أو مؤكد.');
        }

        return $this->tx->run(function () use ($actor, $booking, $signContract) {
            if ($booking->contract) {
                $isSigned = $booking->contract->is_signed || $signContract;
                if (! $isSigned) {
                    throw new BusinessRuleException('يجب توقيع عقد الإقامة قبل تسليم مفاتيح الغرفة.');
                }
                if (! $booking->contract->is_signed && $signContract) {
                    $this->bookings->createOrUpdateContract(
                        (int) $booking->booking_id,
                        $booking->contract->contract_no,
                        $booking->contract->contract_date->format('Y-m-d'),
                        true
                    );
                }
            }

            foreach ($booking->bookingRooms as $br) {
                $room = $br->room;
                $statusCode = $room?->status?->status_code;
                if (in_array($statusCode, [
                    RoomStatusCode::CLEANING->value,
                    RoomStatusCode::MAINTENANCE->value,
                    RoomStatusCode::OUT_OF_SERVICE->value,
                    RoomStatusCode::OCCUPIED->value,
                ], true)) {
                    throw new BusinessRuleException("لا يمكن تسكين الغرفة {$room->room_number} لأن حالتها الحالية ({$room->status?->status_name}). يجب إتمام الفحص والتجهيز أولاً.");
                }

                $this->roomManagement->transitionRoomStatus(
                    (int) $br->room_id,
                    RoomStatusCode::OCCUPIED,
                    $actor->userId,
                    "تسجيل وصول الحجز #{$booking->booking_id}"
                );
            }

            $this->bookings->updateBooking((int) $booking->booking_id, [
                'booking_status' => BookingStatus::CHECKED_IN->value,
            ]);

            $this->notifications->sendForBooking(
                (int) $booking->booking_id,
                "أهلاً بكم {$booking->customer->full_name}، تم تسجيل وصولكم بنجاح للحجز #{$booking->booking_id}. نتمنى لكم إقامة سعيدة.",
                NotificationChannel::WHATSAPP,
                $actor->userId
            );

            $this->auditLog->log($actor->userId, 'CHECK_IN', "تسجيل وصول النزيل {$booking->customer->full_name} للحجز #{$booking->booking_id}");

            return $this->mapToDto($this->bookings->findByIdWithDetails((int) $booking->booking_id));
        });
    }

    public function mapToDto(Booking $booking): BookingDTO
    {
        $booking->loadMissing([
            'customer',
            'createdBy',
            'companions',
            'bookingRooms.room.roomType',
            'bookingRooms.room.status',
            'bookingRooms.stayExtensions',
            'bookingRooms.roomTransfers.toRoom',
            'bookingRooms.inspection',
            'contract',
            'serviceInvoices.serviceType',
            'payments.reversalEntries',
        ]);

        $roomCharges = 0.0;
        $damageTotal = 0.0;
        $minCheckIn = null;
        $maxCheckOut = null;

        $roomsData = $booking->bookingRooms->map(function (BookingRoom $br) use (&$roomCharges, &$damageTotal, &$minCheckIn, &$maxCheckOut) {
            $nights = max(1, (int) $br->check_in_date->diffInDays($br->check_out_date));
            $transferDelta = (float) $br->roomTransfers->sum('price_difference');
            $lineSubtotal = ($nights * (float) $br->nightly_price) + $transferDelta;
            $roomCharges += $lineSubtotal;

            if ($br->inspection && $br->inspection->has_damage) {
                $damageTotal += (float) $br->inspection->damage_cost;
            }

            if ($minCheckIn === null || $br->check_in_date->lt($minCheckIn)) {
                $minCheckIn = $br->check_in_date;
            }
            if ($maxCheckOut === null || $br->check_out_date->gt($maxCheckOut)) {
                $maxCheckOut = $br->check_out_date;
            }

            return [
                'booking_room_id' => (int) $br->booking_room_id,
                'room_id' => (int) $br->room_id,
                'room_number' => $br->room?->room_number ?? '',
                'room_type' => $br->room?->roomType?->type_name ?? '',
                'room_status_name' => $br->room?->status?->status_name ?? '',
                'room_status_color' => $br->room?->status?->color ?? '#64748B',
                'check_in_date' => $br->check_in_date->format('Y-m-d'),
                'check_out_date' => $br->check_out_date->format('Y-m-d'),
                'nights' => $nights,
                'nightly_price' => (float) $br->nightly_price,
                'transfer_delta' => $transferDelta,
                'subtotal' => round($lineSubtotal, 2),
                'extensions_count' => $br->stayExtensions->count(),
                'transfers_count' => $br->roomTransfers->count(),
                'has_inspection' => $br->inspection !== null,
                'inspection_damage_cost' => $br->inspection?->has_damage ? (float) $br->inspection->damage_cost : 0.0,
            ];
        })->all();

        $durationNights = ($minCheckIn && $maxCheckOut) ? max(1, (int) $minCheckIn->diffInDays($maxCheckOut)) : 0;

        $servicesTotal = (float) $booking->serviceInvoices->sum('amount');
        $unsettledServicesCount = $booking->serviceInvoices->where('is_settled', false)->count();

        $grossTotal = max(0.0, round($roomCharges + $servicesTotal + $damageTotal - (float) $booking->discount_amount, 2));

        $completedPaid = (float) $booking->payments
            ->where('status', 'completed')
            ->sum('amount');
        $reversedTotal = (float) $booking->payments->sum(fn ($p) => $p->reversalEntries->sum('amount'));
        $netPaid = max(0.0, round($completedPaid - $reversedTotal, 2));
        $balanceDue = round($grossTotal - $netPaid, 2);

        $statusEnum = BookingStatus::tryFrom($booking->booking_status);

        return new BookingDTO(
            bookingId: (int) $booking->booking_id,
            bookingDate: $booking->booking_date->format('Y-m-d'),
            bookingStatus: $booking->booking_status,
            bookingStatusLabel: $statusEnum?->labelAr() ?? $booking->booking_status,
            specialRequests: $booking->special_requests,
            discountAmount: (float) $booking->discount_amount,
            durationNights: $durationNights,
            customerId: (int) $booking->customer_id,
            customerName: $booking->customer?->full_name ?? '',
            customerPhone: $booking->customer?->phone ?? '',
            customerIdNumber: $booking->customer?->id_number ?? '',
            createdByUserId: (int) $booking->created_by_user_id,
            createdByName: $booking->createdBy?->full_name ?? '',
            rooms: $roomsData,
            companions: $booking->companions->map(fn ($c) => [
                'companion_id' => (int) $c->companion_id,
                'full_name' => $c->full_name,
                'id_number' => $c->id_number,
                'relation' => $c->relation,
            ])->all(),
            contract: $booking->contract ? [
                'contract_id' => (int) $booking->contract->contract_id,
                'contract_no' => $booking->contract->contract_no,
                'contract_date' => $booking->contract->contract_date->format('Y-m-d'),
                'is_signed' => (bool) $booking->contract->is_signed,
            ] : null,
            roomChargesTotal: round($roomCharges, 2),
            servicesTotal: round($servicesTotal, 2),
            damageTotal: round($damageTotal, 2),
            grossTotal: $grossTotal,
            netPaid: $netPaid,
            balanceDue: $balanceDue,
            unsettledServicesCount: $unsettledServicesCount,
        );
    }
}
