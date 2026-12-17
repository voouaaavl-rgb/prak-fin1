{{-- Список уведомлений пользователя: непрочитанные выделены, «Отметить прочитанным» и «Прочитать все». --}}
@extends('layouts.app')

@section('title', 'Уведомления')

@section('content')
    <div class="container page">
        <div class="page-head">
            <div>
                <h1>Уведомления</h1>
                <p class="muted mb-0">Непрочитанных: {{ $unread }}</p>
            </div>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline">Отметить все как прочитанные</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <p class="empty">Уведомлений пока нет.</p>
        @else
            <ul class="list-plain notification-list">
                @foreach ($notifications as $notification)
                    <li class="card notification {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                        <div>
                            @unless ($notification->read_at)
                                <span class="badge badge-warning">Новое</span>
                            @endunless
                            <p class="mb-0">{{ $notification->data['text'] ?? '' }}</p>
                            <p class="small muted mb-0">{{ Fmt::dt($notification->created_at) }}
                                @if (! empty($notification->data['url']))
                                    · <a href="{{ url($notification->data['url']) }}">Подробнее</a>
                                @endif
                            </p>
                        </div>
                        @unless ($notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="inline-form">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline">Прочитано</button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
            {{ $notifications->links() }}
        @endif
    </div>
@endsection
