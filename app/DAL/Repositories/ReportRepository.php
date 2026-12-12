<?php

namespace App\DAL\Repositories;

use App\DAL\Contracts\ReportRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ReportRepository implements ReportRepositoryInterface
{
    public function operationalAndFinancialSummary(string $fromDate, string $toDate): array
    {
        $bookingsByStatus = DB::table('bookings')
            ->whereDate('booking_date', '>=', $fromDate)
            ->whereDate('booking_date', '<=', $toDate)
            ->select('booking_status', DB::raw('COUNT(*) as total'))
            ->groupBy('booking_status')
            ->pluck('total', 'booking_status')
            ->all();

        $totalRoomNights = (int) DB::table('booking_rooms')
            ->join('bookings', 'bookings.booking_id', '=', 'booking_rooms.booking_id')
            ->where('bookings.booking_status', '!=', 'cancelled')
            ->whereDate('bookings.booking_date', '>=', $fromDate)
            ->whereDate('bookings.booking_date', '<=', $toDate)
            ->get()
            ->sum(function ($row) {
                $in = \Carbon\Carbon::parse($row->check_in_date);
                $out = \Carbon\Carbon::parse($row->check_out_date);

                return max(1, $in->diffInDays($out));
            });

        $paymentsCollected = (float) DB::table('payments')
            ->where('status', 'completed')
            ->whereDate('payment_date', '>=', $fromDate)
            ->whereDate('payment_date', '<=', $toDate)
            ->sum('amount');

        $paymentsByMethod = DB::table('payments')
            ->join('payment_methods', 'payment_methods.method_id', '=', 'payments.method_id')
            ->where('payments.status', 'completed')
            ->whereDate('payments.payment_date', '>=', $fromDate)
            ->whereDate('payments.payment_date', '<=', $toDate)
            ->select('payment_methods.method_name', DB::raw('SUM(payments.amount) as total_amount'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_methods.method_id', 'payment_methods.method_name')
            ->get()
            ->map(fn ($r) => [
                'method_name' => $r->method_name,
                'total_amount' => round((float) $r->total_amount, 2),
                'count' => (int) $r->count,
            ])
            ->all();

        $reversalsTotal = (float) DB::table('reversal_entries')
            ->whereDate('reversal_date', '>=', $fromDate)
            ->whereDate('reversal_date', '<=', $toDate)
            ->sum('amount');

        $servicesTotal = (float) DB::table('service_invoices')
            ->whereDate('invoice_date', '>=', $fromDate)
            ->whereDate('invoice_date', '<=', $toDate)
            ->sum('amount');

        $invoicesTotal = (float) DB::table('invoices')
            ->whereDate('issue_date', '>=', $fromDate)
            ->whereDate('issue_date', '<=', $toDate)
            ->sum('total_amount');

        $roomStatuses = DB::table('room_statuses')
            ->leftJoin('rooms', 'rooms.status_id', '=', 'room_statuses.status_id')
            ->select('room_statuses.status_name', 'room_statuses.status_code', 'room_statuses.color', DB::raw('COUNT(rooms.room_id) as total'))
            ->groupBy('room_statuses.status_id', 'room_statuses.status_name', 'room_statuses.status_code', 'room_statuses.color')
            ->get()
            ->map(fn ($r) => [
                'status_name' => $r->status_name,
                'status_code' => $r->status_code,
                'color' => $r->color,
                'total' => (int) $r->total,
            ])
            ->all();

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'bookings_by_status' => $bookingsByStatus,
            'total_bookings' => array_sum($bookingsByStatus),
            'total_room_nights' => $totalRoomNights,
            'payments_collected' => round($paymentsCollected, 2),
            'reversals_total' => round($reversalsTotal, 2),
            'net_cash_revenue' => round($paymentsCollected - $reversalsTotal, 2),
            'payments_by_method' => $paymentsByMethod,
            'services_total' => round($servicesTotal, 2),
            'invoices_total' => round($invoicesTotal, 2),
            'room_statuses' => $roomStatuses,
        ];
    }
}
