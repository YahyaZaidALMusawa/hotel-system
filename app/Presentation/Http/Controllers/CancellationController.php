<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Enums\CancelChannel;
use App\BLL\Services\CancellationService;
use App\BLL\Services\PaymentService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CancellationController
{
    use ResolvesActor;

    public function __construct(
        private readonly CancellationService $cancellations,
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request): View
    {
        $actor = $this->actor($request);

        return view('cancellations.index', [
            'cancellations' => $this->cancellations->listCancellations($actor),
            'reversals' => $this->cancellations->listReversalEntries($actor),
            'paymentMethods' => $this->payments->listPaymentMethods($actor),
        ]);
    }

    public function cancelBooking(Request $request, int $bookingId): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_channel' => ['required', 'string'],
            'reason' => ['required', 'string'],
        ]);

        $channel = CancelChannel::tryFrom($validated['cancel_channel']) ?? CancelChannel::IN_PERSON;

        return $this->handleAction(function () use ($request, $bookingId, $channel, $validated) {
            $this->cancellations->cancelBooking(
                $this->actor($request),
                $bookingId,
                $channel,
                $validated['reason']
            );
        }, 'تم إلغاء الحجز واحتساب مبلغ الاسترداد وتحرير الغرف.', 'bookings.show', ['bookingId' => $bookingId]);
    }

    public function approveReversal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_id' => ['required', 'integer'],
            'payment_id' => ['required', 'integer'],
            'method_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->cancellations->approveReversalEntry(
                $this->actor($request),
                (int) $validated['cancel_id'],
                (int) $validated['payment_id'],
                (int) $validated['method_id'],
                (float) $validated['amount'],
                $validated['reason']
            );
        }, 'تم اعتماد القيد المعاكس وتنفيذ الاسترداد بنجاح.');
    }
}
