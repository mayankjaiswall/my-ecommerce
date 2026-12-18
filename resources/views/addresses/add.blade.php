<details class="border rounded p-3 p-md-4 mb-4" @if ($addresses->isEmpty() || $errors->getBag('address')->any()) open @endif>
  <summary class="fw-semibold">Add a new address</summary>
  <form method="POST" action="{{ route('addresses.store') }}" class="mt-3">
    @csrf
    @if ($inCheckout)
      <input type="hidden" name="address_context" value="checkout">
    @endif
    @if ($addresses->isEmpty() && $user->delivery_address)
      <p class="small text-secondary text-break">Previously saved delivery address<br>{{ $user->delivery_address }}</p>
    @endif
    @include('addresses.form', ['values' => [
        'full_name' => $addresses->isEmpty() ? ($user->delivery_name ?? $user->name) : $user->name,
        'phone' => $addresses->isEmpty() ? $user->phone : null,
    ]])
    <button class="btn btn-outline-dark mt-3" type="submit">Save address</button>
  </form>
</details>
