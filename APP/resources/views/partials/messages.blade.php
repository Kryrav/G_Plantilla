@if(session('status'))
    @php($statusType = session('status_type', 'info'))
    @php($authStatus = config('notifications.auth_statuses')[session('status')] ?? null)
    @php($statusMessage = $authStatus['message'] ?? session('status'))
    @php($statusType = $authStatus['type'] ?? $statusType)
    @if(in_array($statusType, ['success', 'info'], true) && (session()->has('status_type') || $authStatus) && !($authStatus['persistent'] ?? false) && !$errors->any())
        <div class="notice" role="status" data-app-notification data-type="{{ $statusType }}" data-mode="toast" data-message="{{ $statusMessage }}">{{ $statusMessage }}</div>
    @else
        <div @class(['notice', 'warning' => $statusType === 'warning', 'info' => $statusType !== 'warning']) role="status">{{ $statusMessage }}</div>
    @endif
@endif
@if($errors->any())<div class="notice error" role="alert"><strong>Revisa los datos ingresados.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
