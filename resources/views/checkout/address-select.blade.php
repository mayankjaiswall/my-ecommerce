@php
  $name = $kind . '_address_id';
  $current = is_numeric($selected) ? $addresses->firstWhere('id', (int) $selected) : null;
@endphp

<div class="mb-3" data-address-section="{{ $kind }}">
  <label class="form-label" for="{{ $name }}">{{ ucfirst($kind) }} address</label>
  <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}"
    form="checkout-order" @required($kind === 'shipping') data-address-select>
    <option value="">Choose a saved address</option>
    @foreach ($addresses as $address)
      <option value="{{ $address->id }}" @selected($current?->id === $address->id)>
        {{ ucfirst($address->address_type) }} · {{ $address->full_name }} · {{ $address->address_line_1 }}, {{ $address->city }}
      </option>
    @endforeach
  </select>
  @error($name)
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
  <div class="border rounded p-3 mt-2 small" data-address-preview @if (! $current) hidden @endif>
    @if ($current)
      @include('addresses.details', ['details' => $current->snapshot()])
    @endif
  </div>
</div>
