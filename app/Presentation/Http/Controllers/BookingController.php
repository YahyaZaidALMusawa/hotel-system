<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\CancelChannel;
use App\BLL\Enums\NotificationChannel;
use App\BLL\Enums\PaymentType;
use App\BLL\Services\BookingService;
use App\BLL\Services\CustomerService;
use App\BLL\Services\PaymentService;
use App\BLL\Services\RoomRackService;
use App\BLL\Services\ServiceBillingService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController
{
    use ResolvesActor;

    public function __construct(
        private readonly BookingService $bookings,
        private readonly CustomerService $customers,
        private readonly RoomRackService $roomRack,
        private readonly PaymentService $payments,
        private readonly ServiceBillingService $services,
    ) {}

    public function index(Request $request): View
    {
        $actor = $this->actor($request);

        return view('bookings.index', [
            'bookings' => $this->bookings->listBookings(
                $actor,
                $request->input('status'),
                $request->input('q'),
                $request->input('from_date'),
                $request->input('to_date'),
            ),
            'statuses' => BookingStatus::cases(),
            'filters' => $request->only(['status', 'q', 'from_date', 'to_date']),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $this->actor($request);

        return view('bookings.create', [
            'customers' => $this->customers->search($actor),
            'board' => $this->roomRack->getBoard($actor),
            'channels' => NotificationChannel::cases(),
            'preselectedRoomId' => $request->filled('room_id') ? (int) $request->input('room_id') : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['integer'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'special_requests' => ['nullable', 'string'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'confirm_immediately' => ['nullable', 'boolean'],
            'sign_contract_now' => ['nullable', 'boolean'],
            'notification_channel' => ['nullable', 'string'],
            'companions' => ['nullable', 'array'],
        ]);

        $roomsInput = array_map(fn ($rid) => [
            'room_id' => (int) $rid,
            'check_in_date' => $validated['check_in_date'],
            'check_out_date' => $validated['check_out_date'],
        ], $validated['room_ids']);

        $channel = NotificationChannel::tryFrom($validated['notification_channel'] ?? 'WhatsApp')
            ?? NotificationChannel::WHATSAPP;

        $createdId = null;

        $response = $this->handleAction(function () use ($request, $validated, $roomsInput, $channel, &$createdId) {
            $booking = $this->bookings->createBooking(
                actor: $this->actor($request),
                customerId: (int) $validated['customer_id'],
                roomsInput: $roomsInput,
                companionsInput: $validated['companions'] ?? [],
                specialRequests: $validated['special_requests'] ?? null,
                discountAmount: (float) ($validated['discount_amount'] ?? 0),
                confirmImmediately: (bool) ($validated['confirm_immediately'] ?? true),
                signContractNow: (bool) ($validated['sign_contract_now'] ?? false),
                notificationChannel: $channel,
            );
            $createdId = $booking->bookingId;
        }, 'تم إنشاء الحجز وحساب التسعير الموسمي وتوليد العقد بنجاح.');

        if ($createdId !== null) {
            return redirect()->route('bookings.show', $createdId)->with('success', 'تم إنشاء الحجز بنجاح.');
        }

        return $response;
    }

    public function show(Request $request, int $bookingId): View
    {
        $actor = $this->actor($request);
        $booking = $this->bookings->getBooking($actor, $bookingId);

        return view('bookings.show', [
            'booking' => $booking,
            'paymentMethods' => $this->payments->listPaymentMethods($actor),
            'paymentTypes' => PaymentType::cases(),
            'payments' => $this->payments->listPayments($actor, $bookingId),
            'serviceTypes' => $this->services->listServiceTypes($actor),
            'serviceInvoices' => $this->services->listServiceInvoices($actor, $bookingId),
            'availableRooms' => $this->roomRack->getBoard($actor, statusCode: 'AVAILABLE'),
            'cancelChannels' => CancelChannel::cases(),
        ]);
    }

    public function update(Request $request, int $bookingId): RedirectResponse
    {
        $validated = $request->validate([
            'special_requests' => ['nullable', 'string'],
            'discount_amount' => ['required', 'numeric', 'min:0'],
            'booking_status' => ['nullable', 'string'],
            'sign_contract' => ['nullable', 'boolean'],
        ]);

        return $this->handleAction(function () use ($request, $bookingId, $validated) {
            $this->bookings->updateBooking(
                actor: $this->actor($request),
                bookingId: $bookingId,
                specialRequests: $validated['special_requests'] ?? null,
                discountAmount: (float) $validated['discount_amount'],
                bookingStatus: $validated['booking_status'] ?? null,
                signContract: $request->has('sign_contract') ? (bool) $request->input('sign_contract') : null,
            );
        }, 'تم تحديث بيانات الحجز بنجاح.', 'bookings.show', ['bookingId' => $bookingId]);
    }

    public function checkIn(Request $request, int $bookingId): RedirectResponse
    {
        return $this->handleAction(function () use ($request, $bookingId) {
            $this->bookings->checkIn($this->actor($request), $bookingId, true);
        }, 'تم تسجيل وصول النزيل وتحديث حالة الغرف إلى مشغولة.', 'bookings.show', ['bookingId' => $bookingId]);
    }
}
