@php
  $fields = [
      'full_name' => ['Full name', 'name', 255, 'text', true, 'col-12'],
      'phone' => ['Phone number', 'tel', 25, 'tel', true, 'col-sm-6'],
      'alternate_phone' => ['Alternate phone (optional)', 'tel', 25, 'tel', false, 'col-sm-6'],
      'address_line_1' => ['Address line 1', 'address-line1', 255, 'text', true, 'col-12'],
      'address_line_2' => ['Address line 2 (optional)', 'address-line2', 255, 'text', false, 'col-12'],
      'city' => ['City', 'address-level2', 100, 'text', true, 'col-sm-6'],
      'state' => ['State or province', 'address-level1', 100, 'text', true, 'col-sm-6'],
      'postal_code' => ['Postal code', 'postal-code', 20, 'text', true, 'col-sm-6'],
      'country' => ['Country', 'country-name', 100, 'text', true, 'col-sm-6'],
  ];
@endphp

<div class="row g-3">
  @foreach ($fields as $name => [$label, $autocomplete, $max, $type, $required, $column])
    @php($value = old($name, $values[$name] ?? ''))
    <div class="{{ $column }}">
      <label class="form-label" for="address_{{ $name }}">{{ $label }}</label>
      <input class="form-control @error($name, 'address') is-invalid @enderror" id="address_{{ $name }}"
        name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}"
        value="{{ is_string($value) ? $value : '' }}" @required($required)>
      @error($name, 'address')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>
  @endforeach
  <div class="col-sm-6">
    <label class="form-label" for="address_type">Address type</label>
    <select class="form-select @error('address_type', 'address') is-invalid @enderror" id="address_type" name="address_type" required>
      @foreach (\App\Models\Address::TYPES as $type)
        <option value="{{ $type }}" @selected(old('address_type', $values['address_type'] ?? 'home') === $type)>{{ ucfirst($type) }}</option>
      @endforeach
    </select>
    @error('address_type', 'address')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
  <div class="col-12">
    @foreach (['is_default_shipping' => 'Default shipping address', 'is_default_billing' => 'Default billing address'] as $name => $label)
      <div class="form-check">
        <input type="hidden" name="{{ $name }}" value="0">
        <input class="form-check-input @error($name, 'address') is-invalid @enderror" type="checkbox"
          name="{{ $name }}" id="{{ $name }}" value="1" @checked(old($name, $values[$name] ?? false))>
        <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
        @error($name, 'address')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
    @endforeach
  </div>
</div>
