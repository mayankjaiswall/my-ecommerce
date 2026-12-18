@extends('layouts.app')

@section('title', 'Edit address')

@section('content')
  <main class="container mw-1620 bg-white border-radius-10 storefront-section">
    <div class="container py-4 py-md-5">
      <a class="btn-link default-underline" href="{{ route('addresses.index') }}">Saved addresses</a>
      <h1 class="section-title mb-4">Edit address</h1>
      <form class="col-lg-8" method="POST" action="{{ route('addresses.update', $address) }}">
        @csrf
        @method('PUT')
        @include('addresses.form', ['values' => $address->getAttributes()])
        <button class="btn btn-dark mt-4" type="submit">Save changes</button>
      </form>
    </div>
  </main>
@endsection
