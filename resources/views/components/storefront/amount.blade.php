@props(['amount', 'currency' => 'USD'])

@if ($amount === null)
  —
@else
  {{ ($currency === 'USD' ? '$' : $currency . ' ') . preg_replace('/\B(?=(\d{3})+\.)/', ',', $amount) }}
@endif
