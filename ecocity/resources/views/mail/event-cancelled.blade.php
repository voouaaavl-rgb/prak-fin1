{{-- Письмо участникам об отмене мероприятия с причиной. --}}
@extends('mail.layout')

@section('body')
    <p>Здравствуйте, {{ $recipientName }}!</p>
    <p>Мероприятие <strong>«{{ $event->title }}»</strong>, запланированное на {{ Fmt::dt($event->starts_at) }}
        ({{ $event->address }}), отменено.</p>
    <p><strong>Причина:</strong></p>
    <p style="white-space:pre-line;">{{ $event->cancel_reason }}</p>
    <p>Регистрация вашей команды на это мероприятие прекращена. Следите за новыми акциями на сайте EcoCity.</p>
    <p><a href="{{ route('events.index') }}">Посмотреть другие мероприятия</a></p>
@endsection
