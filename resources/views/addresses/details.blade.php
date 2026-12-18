<address class="mb-0 text-break">
  <strong>{{ $details['full_name'] }}</strong><br>
  {{ $details['address_line_1'] }}<br>
  @if ($details['address_line_2'])
    {{ $details['address_line_2'] }}<br>
  @endif
  {{ $details['city'] }}, {{ $details['state'] }} {{ $details['postal_code'] }}<br>
  {{ $details['country'] }}<br>
  {{ $details['phone'] }}
  @if ($details['alternate_phone'])
    <br>{{ $details['alternate_phone'] }}
  @endif
</address>
