<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addresses)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('addresses.index', ['user' => $user, 'addresses' => $user->addresses()->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $address = $this->save($request);

        if ($request->input('address_context') === 'checkout') {
            return redirect()->route('checkout')->with('checkout_address', $address->id)
                ->with('address_status', 'Address added.');
        }

        return redirect()->route('addresses.index')->with('address_status', 'Address added.');
    }

    public function edit(Request $request, string $address): View
    {
        return view('addresses.edit', ['address' => $request->user()->addresses()->findOrFail($address)]);
    }

    public function update(Request $request, string $address): RedirectResponse
    {
        $this->save($request, $address);

        return redirect()->route('addresses.index')->with('address_status', 'Address updated.');
    }

    public function destroy(Request $request, string $address): RedirectResponse
    {
        $this->addresses->delete($request->user(), $address);

        return redirect()->route('addresses.index')->with('address_status', 'Address removed.');
    }

    private function save(Request $request, ?string $id = null): Address
    {
        $details = $request->validateWithBag('address', ...AddressService::validation());

        return $this->addresses->save($request->user(), $details, $id);
    }
}
