{{-- Флеш-сообщения (успех, предупреждение, ошибка, информация) после действий пользователя. --}}
@if (session('success') || session('error') || session('warning') || session('info'))
    <div class="container">
        @if (session('success'))
            <div class="flash flash-success" role="status"><p>{{ session('success') }}</p></div>
        @endif
        @if (session('warning'))
            <div class="flash flash-warning" role="status"><p>{{ session('warning') }}</p></div>
        @endif
        @if (session('info'))
            <div class="flash flash-info" role="status"><p>{{ session('info') }}</p></div>
        @endif
        @if (session('error'))
            <div class="flash flash-error" role="alert"><p>{{ session('error') }}</p></div>
        @endif
    </div>
@endif
