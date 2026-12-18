@extends('layouts.app')

@section('title', 'Saved addresses')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section">
    <div class="container py-4 py-md-5">
      <a class="btn-link default-underline" href="{{ route('account') }}">My account</a>
      <h1 class="section-title mb-4">Saved addresses</h1>

      @if (session('address_status'))
        <div class="alert alert-success" role="status">{{ session('address_status') }}</div>
      @endif
      <div class="row g-4 mb-4">
        @forelse ($addresses as $address)
          <div class="col-md-6 col-xl-4">
            <section class="border rounded h-100 p-3">
              <h2 class="h6">{{ ucfirst($address->address_type) }}</h2>
              @include('addresses.details', ['details' => $address->snapshot()])
              @if ($address->is_default_shipping || $address->is_default_billing)
                <p class="small text-secondary mt-2 mb-0">
                  {{ $address->is_default_shipping && $address->is_default_billing ? 'Default shipping and billing' : ($address->is_default_shipping ? 'Default shipping' : 'Default billing') }}
                </p>
              @endif
              <div class="d-flex align-items-baseline gap-3 mt-3">
                <a class="btn-link default-underline" href="{{ route('addresses.edit', $address) }}">Edit</a>
                <form method="POST" action="{{ route('addresses.destroy', $address) }}" onsubmit="return confirm('Remove this saved address?')">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-link text-danger p-0" type="submit">Remove</button>
                </form>
              </div>
            </section>
          </div>
        @empty
          <p class="text-secondary mb-0">You have no saved addresses.</p>
        @endforelse
      </div>
      @include('addresses.add', ['inCheckout' => false])
    </div>
  </main>
@endsection
