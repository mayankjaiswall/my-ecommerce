<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AddressController extends Controller
{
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
        DB::transaction(function () use ($request, $address) {
            $owner = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $owner->addresses()->findOrFail($address)->delete();
        }, 3);

        return redirect()->route('addresses.index')->with('address_status', 'Address removed.');
    }

    private function save(Request $request, ?string $id = null): Address
    {
        return DB::transaction(function () use ($request, $id) {
            $owner = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $address = $id === null ? $owner->addresses()->make() : $owner->addresses()->findOrFail($id);
            $phone = ['string', 'max:25', 'regex:/^\+?(?:[ ().-]*[0-9]){7,15}[ ().-]*$/D'];
            $singleLine = 'not_regex:/[\x00-\x1f\x7f]/';
            $details = $request->validateWithBag('address', [
                'full_name' => ['required', 'string', 'max:255', $singleLine],
                'phone' => ['required', ...$phone],
                'alternate_phone' => ['nullable', ...$phone],
                'address_line_1' => ['required', 'string', 'max:255', $singleLine],
                'address_line_2' => ['nullable', 'string', 'max:255', $singleLine],
                'city' => ['required', 'string', 'max:100', $singleLine],
                'state' => ['required', 'string', 'max:100', $singleLine],
                'postal_code' => ['required', 'string', 'max:20', $singleLine],
                'country' => ['required', 'string', 'max:100', $singleLine],
                'address_type' => ['required', Rule::in(Address::TYPES)],
                'is_default_shipping' => ['sometimes', 'boolean'],
                'is_default_billing' => ['sometimes', 'boolean'],
            ], [
                'phone.regex' => 'Enter a phone number with 7 to 15 digits.',
                'alternate_phone.regex' => 'Enter an alternate phone number with 7 to 15 digits.',
            ]);

            foreach (['is_default_shipping', 'is_default_billing'] as $flag) {
                $details[$flag] = (bool) ($details[$flag] ?? false);
                if ($details[$flag]) {
                    $owner->addresses()->where($flag, true)
                        ->when($id !== null, fn ($query) => $query->where('id', '!=', $id))
                        ->update([$flag => false]);
                }
            }

            $address->fill($details)->save();

            return $address;
        }, 3);
    }
}
