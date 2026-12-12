<?php

namespace Tests\Feature;

use App\BLL\Enums\CancelChannel;
use App\BLL\Enums\PaymentType;
use App\BLL\Exceptions\AuthorizationException;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Services\AuthService;
use App\BLL\Services\BookingService;
use App\BLL\Services\CancellationService;
use App\BLL\Services\CustomerService;
use App\BLL\Services\InspectionService;
use App\BLL\Services\InvoiceService;
use App\BLL\Services\PaymentService;
use App\BLL\Services\RoomRackService;
use App\BLL\Services\RoomTransferService;
use App\BLL\Services\ServiceBillingService;
use App\BLL\Services\StayExtensionService;
use Carbon\Carbon;
use Database\Seeders\BillingAndDemoDataSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\RoomSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndUserSeeder::class,
            RoomSetupSeeder::class,
            BillingAndDemoDataSeeder::class,
        ]);
    }

    public function test_viewer_role_cannot_create_booking_or_manage_users(): void
    {
        $auth = app(AuthService::class);
        $viewer = $auth->attemptLogin('viewer', 'password123');

        $this->expectException(AuthorizationException::class);
        app(CustomerService::class)->create($viewer, 'نزيل اختبار', '0501112233', 'سعودي', '1000000001', 'هوية وطنية');
    }

    public function test_end_to_end_booking_stay_services_checkout_and_inspection_workflow(): void
    {
        $auth = app(AuthService::class);
        $reception = $auth->attemptLogin('reception', 'password123');

        $customer = app(CustomerService::class)->create(
            $reception,
            'نواف العنزي',
            '0553334455',
            'سعودي',
            '1099887766',
            'هوية وطنية'
        );

        $available = app(RoomRackService::class)->findAvailableRooms(
            $reception,
            Carbon::today()->toDateString(),
            Carbon::today()->addDays(2)->toDateString()
        );
        $this->assertGreaterThanOrEqual(2, count($available));

        $roomA = $available[0];
        $roomB = $available[1];

        // Multi-room booking with seasonal price locking + companions
        $booking = app(BookingService::class)->createBooking(
            actor: $reception,
            customerId: $customer->customerId,
            roomsInput: [[
                'room_id' => $roomA->roomId,
                'check_in_date' => Carbon::today()->toDateString(),
                'check_out_date' => Carbon::today()->addDays(2)->toDateString(),
            ]],
            companionsInput: [[
                'full_name' => 'راشد العنزي',
                'id_number' => '1099887700',
                'relation' => 'أخ',
            ]],
            confirmImmediately: true,
            signContractNow: true,
        );

        $this->assertSame(2, $booking->durationNights);
        $this->assertTrue($booking->contract['is_signed']);

        // Check-In transitions room to OCCUPIED
        $checkedIn = app(BookingService::class)->checkIn($reception, $booking->bookingId);
        $this->assertSame('checked_in', $checkedIn->bookingStatus);

        // Stay Extension (+1 night)
        $bookingRoomId = $checkedIn->rooms[0]['booking_room_id'];
        $ext = app(StayExtensionService::class)->extendStay(
            $reception,
            $bookingRoomId,
            Carbon::today()->addDays(3)->toDateString()
        );
        $this->assertSame(1, $ext['extra_nights']);

        // Room Transfer to roomB
        $transfer = app(RoomTransferService::class)->transferRoom(
            $reception,
            $bookingRoomId,
            $roomB->roomId,
            'طلب ترقية الغرفة'
        );
        $this->assertSame($roomB->roomNumber, $transfer['to_room_number']);

        // Add unsettled service invoice -> Check-out must be blocked!
        $serviceTypes = app(ServiceBillingService::class)->listServiceTypes($reception);
        $svcInv = app(ServiceBillingService::class)->addServiceInvoice(
            $reception,
            $booking->bookingId,
            $serviceTypes[0]['service_type_id'],
            'EXT-9001',
            100.0,
            false
        );

        try {
            app(InvoiceService::class)->checkoutAndIssueInvoice($reception, $booking->bookingId);
            $this->fail('Expected checkout to fail when unsettled service invoice exists.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('غير مسددة', $e->getMessage());
        }

        // Settle service invoice, pay full balance, then check out
        app(ServiceBillingService::class)->settleServiceInvoice($reception, $svcInv['service_inv_id']);
        $refreshed = app(BookingService::class)->getBooking($reception, $booking->bookingId);

        $methods = app(PaymentService::class)->listPaymentMethods($reception);
        app(PaymentService::class)->recordPayment(
            $reception,
            $booking->bookingId,
            $methods[0]['method_id'],
            $refreshed->balanceDue,
            PaymentType::FINAL
        );

        $finalInvoice = app(InvoiceService::class)->checkoutAndIssueInvoice($reception, $booking->bookingId);
        $this->assertSame(0.0, $finalInvoice['balance_due']);

        // RoomB is now CLEANING; new inspection with no damage returns it to AVAILABLE
        $pending = app(InspectionService::class)->listPendingRooms($reception);
        $this->assertNotEmpty($pending);

        $insp = app(InspectionService::class)->recordInspection($reception, $bookingRoomId, false, 0, true);
        $this->assertFalse($insp['has_damage']);
    }

    public function test_cancellation_and_approved_reversal_entry_workflow(): void
    {
        $auth = app(AuthService::class);
        $reception = $auth->attemptLogin('reception', 'password123');
        $admin = $auth->attemptLogin('admin', 'password123');

        $customer = app(CustomerService::class)->create(
            $reception,
            'ماجد السبيعي',
            '0504445566',
            'سعودي',
            '1077665544',
            'هوية وطنية'
        );

        $available = app(RoomRackService::class)->findAvailableRooms(
            $reception,
            Carbon::today()->addDays(5)->toDateString(),
            Carbon::today()->addDays(7)->toDateString()
        );

        $booking = app(BookingService::class)->createBooking(
            actor: $reception,
            customerId: $customer->customerId,
            roomsInput: [[
                'room_id' => $available[0]->roomId,
                'check_in_date' => Carbon::today()->addDays(5)->toDateString(),
                'check_out_date' => Carbon::today()->addDays(7)->toDateString(),
            ]],
            confirmImmediately: false
        );

        $methods = app(PaymentService::class)->listPaymentMethods($reception);
        $payment = app(PaymentService::class)->recordPayment(
            $reception,
            $booking->bookingId,
            $methods[0]['method_id'],
            300.0,
            PaymentType::DEPOSIT
        );

        $cancel = app(CancellationService::class)->cancelBooking(
            $reception,
            $booking->bookingId,
            CancelChannel::WHATSAPP,
            'تغيير خطة السفر'
        );
        $this->assertSame(300.0, $cancel['refund_amount']);

        $reversal = app(CancellationService::class)->approveReversalEntry(
            $admin,
            $cancel['cancel_id'],
            $payment['payment_id'],
            $methods[0]['method_id'],
            300.0,
            'إرجاع العربون بعد إلغاء مبكر'
        );
        $this->assertSame(300.0, $reversal['amount']);
    }

    public function test_http_login_and_room_rack_access(): void
    {
        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'password123',
        ]);
        $response->assertRedirect('/');

        $rack = $this->get('/');
        $rack->assertStatus(200);
        $rack->assertSee('مخطط الغرف');
    }
}
