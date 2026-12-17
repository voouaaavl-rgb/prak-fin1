{{-- Карточка мероприятия: $event (с occupied_seats), $teamRegistration (опционально) --}}
@php($occupied = $event->occupiedSeats())
<article class="event-card">
    <img class="event-img" src="{{ $event->imageUrl('thumb') }}" alt="" width="400" height="225" loading="lazy">
    <div class="event-body">
        <div class="btn-row">
            <span class="badge badge-{{ $event->status->badge() }}">{{ $event->status->label() }}</span>
            <span class="badge">{{ $event->direction->name }}</span>
        </div>
        <h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>
        <p class="mb-0">{{ $event->excerpt(200) }}</p>
        <ul class="event-meta">
            <li><img src="{{ asset('icons/calendar.svg') }}" alt="" width="20" height="20"><span>{{ Fmt::date($event->starts_at) }}, {{ Fmt::time($event->starts_at) }}–{{ Fmt::time($event->ends_at) }}</span></li>
            <li><img src="{{ asset('icons/location.svg') }}" alt="" width="20" height="20"><span>{{ $event->address }}</span></li>
        </ul>
        <div>
            <p class="seats mb-0">Занято {{ $occupied }}, свободно {{ max(0, $event->max_participants - $occupied) }} из {{ $event->max_participants }}</p>
            <progress class="seats-bar" max="{{ $event->max_participants }}" value="{{ min($occupied, $event->max_participants) }}" aria-label="Заполненность мест"></progress>
        </div>
        @if (! empty($teamRegistration))
            <p class="mb-0 small"><strong>Ваша команда:</strong>
                <span class="badge badge-{{ $teamRegistration->status->badge() }}">{{ $teamRegistration->status->label() }}</span></p>
        @endif
        <div class="event-foot">
            <a class="btn btn-sm btn-outline" href="{{ route('events.show', $event) }}" aria-label="Подробнее о мероприятии «{{ $event->title }}»">Подробнее</a>
        </div>
    </div>
</article>
