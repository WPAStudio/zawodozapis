@extends('layouts.app')
@section('title', 'Przekierowanie do płatności')
@section('content')
<div class="card"><h1>Przekierowanie do Autopay</h1><p>Za chwilę nastąpi przejście do bezpiecznej płatności.</p><form id="autopay-form" method="post" action="{{ $action }}">@foreach($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach<noscript><button class="btn primary">Przejdź do płatności</button></noscript></form><script>document.getElementById('autopay-form').submit();</script></div>
@endsection
