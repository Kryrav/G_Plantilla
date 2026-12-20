@if(session('status'))
  <div class="card" style="margin-bottom:1rem;padding:.75rem 1rem;border-left:4px solid #2a9d6e"><strong>{{ session('status') }}</strong></div>
@endif
@if($errors->any())
  <div class="card" style="margin-bottom:1rem;padding:.75rem 1rem;border-left:4px solid #d9534f">
    <strong>Revisa los datos:</strong>
    <ul style="margin:.5rem 0 0 1rem">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif
