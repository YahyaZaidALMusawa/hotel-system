<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Services\CustomerService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController
{
    use ResolvesActor;

    public function __construct(private readonly CustomerService $customers) {}

    public function index(Request $request): View
    {
        $query = $request->input('q');

        return view('customers.index', [
            'customers' => $this->customers->search($this->actor($request), $query),
            'query' => $query,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'nationality' => ['required', 'string', 'max:80'],
            'id_number' => ['required', 'string', 'max:60'],
            'id_type' => ['required', 'string', 'max:50'],
        ]);

        return $this->handleAction(function () use ($request, $validated) {
            $this->customers->create(
                $this->actor($request),
                $validated['full_name'],
                $validated['phone'],
                $validated['nationality'],
                $validated['id_number'],
                $validated['id_type']
            );
        }, 'تم تسجيل بيانات النزيل بنجاح.');
    }

    public function update(Request $request, int $customerId): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'nationality' => ['required', 'string', 'max:80'],
            'id_number' => ['required', 'string', 'max:60'],
            'id_type' => ['required', 'string', 'max:50'],
        ]);

        return $this->handleAction(function () use ($request, $customerId, $validated) {
            $this->customers->update(
                $this->actor($request),
                $customerId,
                $validated['full_name'],
                $validated['phone'],
                $validated['nationality'],
                $validated['id_number'],
                $validated['id_type']
            );
        }, 'تم تحديث بيانات النزيل بنجاح.');
    }
}
