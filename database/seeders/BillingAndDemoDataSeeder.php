<?php

namespace Database\Seeders;

use App\BLL\Enums\BookingStatus;
use App\BLL\Enums\PaymentStatus;
use App\BLL\Enums\PaymentType;
use App\DAL\Models\Booking;
use App\DAL\Models\BookingRoom;
use App\DAL\Models\Companion;
use App\DAL\Models\Contract;
use App\DAL\Models\Customer;
use App\DAL\Models\Payment;
use App\DAL\Models\PaymentMethod;
use App\DAL\Models\Room;
use App\DAL\Models\ServiceInvoice;
use App\DAL\Models\ServiceType;
use App\DAL\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BillingAndDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $cash = PaymentMethod::query()->updateOrCreate(
            ['method_name' => 'نقداً'],
            ['provider_name' => 'صندوق الاستقبال']
        );
        $card = PaymentMethod::query()->updateOrCreate(
            ['method_name' => 'بطاقة / مدى'],
            ['provider_name' => 'نقاط البيع POS']
        );
        PaymentMethod::query()->updateOrCreate(
            ['method_name' => 'محفظة إلكترونية'],
            ['provider_name' => 'STC Pay / Apple Pay']
        );
        PaymentMethod::query()->updateOrCreate(
            ['method_name' => 'تحويل بنكي'],
            ['provider_name' => 'الحساب البنكي للفندق']
        );

        $restaurant = ServiceType::query()->updateOrCreate(['service_name' => 'المطعم']);
        $laundry = ServiceType::query()->updateOrCreate(['service_name' => 'المغسلة']);
        ServiceType::query()->updateOrCreate(['service_name' => 'البقالة']);
        ServiceType::query()->updateOrCreate(['service_name' => 'خدمة الغرف']);

        if (Booking::query()->exists()) {
            return;
        }

        $reception = User::query()->where('username', 'reception')->firstOrFail();

        $cust1 = Customer::query()->create([
            'full_name' => 'أحمد محمد القحطاني',
            'phone' => '0551234567',
            'nationality' => 'سعودي',
            'id_number' => '1098765432',
            'id_type' => 'هوية وطنية',
        ]);

        $cust2 = Customer::query()->create([
            'full_name' => 'خالد سعد الحربي',
            'phone' => '0559876543',
            'nationality' => 'سعودي',
            'id_number' => '1044556677',
            'id_type' => 'هوية وطنية',
        ]);

        $cust3 = Customer::query()->create([
            'full_name' => 'عبدالله فهد العتيبي',
            'phone' => '0507778899',
            'nationality' => 'إماراتي',
            'id_number' => 'P88990011',
            'id_type' => 'جواز سفر',
        ]);

        // Active checked-in booking on rooms 401 and 403
        $room401 = Room::query()->where('room_number', '401')->first();
        $room403 = Room::query()->where('room_number', '403')->first();
        $room302 = Room::query()->where('room_number', '302')->first();
        $room404 = Room::query()->where('room_number', '404')->first();

        if ($room401 && $room403) {
            $b1 = Booking::query()->create([
                'booking_date' => Carbon::today()->subDays(1)->toDateString(),
                'booking_status' => BookingStatus::CHECKED_IN->value,
                'special_requests' => 'إطلالة هادئة + وسائد إضافية',
                'discount_amount' => 50,
                'customer_id' => $cust1->customer_id,
                'created_by_user_id' => $reception->user_id,
            ]);

            BookingRoom::query()->create([
                'booking_id' => $b1->booking_id,
                'room_id' => $room401->room_id,
                'check_in_date' => Carbon::today()->subDays(1)->toDateString(),
                'check_out_date' => Carbon::today()->addDays(2)->toDateString(),
                'nightly_price' => 312.50,
            ]);

            BookingRoom::query()->create([
                'booking_id' => $b1->booking_id,
                'room_id' => $room403->room_id,
                'check_in_date' => Carbon::today()->subDays(1)->toDateString(),
                'check_out_date' => Carbon::today()->addDays(2)->toDateString(),
                'nightly_price' => 475.00,
            ]);

            Companion::query()->create([
                'booking_id' => $b1->booking_id,
                'full_name' => 'سلمان أحمد القحطاني',
                'id_number' => '1122334455',
                'relation' => 'ابن',
            ]);

            Contract::query()->create([
                'contract_no' => 'CNT-' . Carbon::now()->format('Y') . '-00001',
                'contract_date' => Carbon::today()->subDays(1)->toDateString(),
                'is_signed' => true,
                'booking_id' => $b1->booking_id,
            ]);

            Payment::query()->create([
                'receipt_no' => 'REC-' . Carbon::now()->format('Y') . '-00001',
                'payment_date' => Carbon::now()->subDay(),
                'amount' => 1000.00,
                'payment_type' => PaymentType::PARTIAL->value,
                'status' => PaymentStatus::COMPLETED->value,
                'booking_id' => $b1->booking_id,
                'method_id' => $card->method_id,
                'received_by_user_id' => $reception->user_id,
            ]);

            ServiceInvoice::query()->create([
                'external_inv_no' => 'REST-1024',
                'invoice_date' => Carbon::today()->toDateString(),
                'amount' => 145.00,
                'is_settled' => false,
                'booking_id' => $b1->booking_id,
                'service_type_id' => $restaurant->service_type_id,
            ]);
        }

        if ($room302) {
            $b2 = Booking::query()->create([
                'booking_date' => Carbon::today()->toDateString(),
                'booking_status' => BookingStatus::CHECKED_IN->value,
                'special_requests' => null,
                'discount_amount' => 0,
                'customer_id' => $cust2->customer_id,
                'created_by_user_id' => $reception->user_id,
            ]);

            BookingRoom::query()->create([
                'booking_id' => $b2->booking_id,
                'room_id' => $room302->room_id,
                'check_in_date' => Carbon::today()->toDateString(),
                'check_out_date' => Carbon::today()->addDays(2)->toDateString(),
                'nightly_price' => 450.00,
            ]);

            Contract::query()->create([
                'contract_no' => 'CNT-' . Carbon::now()->format('Y') . '-00002',
                'contract_date' => Carbon::today()->toDateString(),
                'is_signed' => true,
                'booking_id' => $b2->booking_id,
            ]);

            Payment::query()->create([
                'receipt_no' => 'REC-' . Carbon::now()->format('Y') . '-00002',
                'payment_date' => Carbon::now(),
                'amount' => 900.00,
                'payment_type' => PaymentType::FINAL->value,
                'status' => PaymentStatus::COMPLETED->value,
                'booking_id' => $b2->booking_id,
                'method_id' => $cash->method_id,
                'received_by_user_id' => $reception->user_id,
            ]);

            ServiceInvoice::query()->create([
                'external_inv_no' => 'LND-308',
                'invoice_date' => Carbon::today()->toDateString(),
                'amount' => 60.00,
                'is_settled' => true,
                'booking_id' => $b2->booking_id,
                'service_type_id' => $laundry->service_type_id,
            ]);
        }

        if ($room404) {
            $b3 = Booking::query()->create([
                'booking_date' => Carbon::today()->toDateString(),
                'booking_status' => BookingStatus::CONFIRMED->value,
                'special_requests' => 'وصول متأخر الساعة 10 مساءً',
                'discount_amount' => 0,
                'customer_id' => $cust3->customer_id,
                'created_by_user_id' => $reception->user_id,
            ]);

            BookingRoom::query()->create([
                'booking_id' => $b3->booking_id,
                'room_id' => $room404->room_id,
                'check_in_date' => Carbon::today()->toDateString(),
                'check_out_date' => Carbon::today()->addDays(3)->toDateString(),
                'nightly_price' => 812.50,
            ]);

            Contract::query()->create([
                'contract_no' => 'CNT-' . Carbon::now()->format('Y') . '-00003',
                'contract_date' => Carbon::today()->toDateString(),
                'is_signed' => false,
                'booking_id' => $b3->booking_id,
            ]);

            Payment::query()->create([
                'receipt_no' => 'REC-' . Carbon::now()->format('Y') . '-00003',
                'payment_date' => Carbon::now(),
                'amount' => 500.00,
                'payment_type' => PaymentType::DEPOSIT->value,
                'status' => PaymentStatus::COMPLETED->value,
                'booking_id' => $b3->booking_id,
                'method_id' => $cash->method_id,
                'received_by_user_id' => $reception->user_id,
            ]);
        }
    }
}
