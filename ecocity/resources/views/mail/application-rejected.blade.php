{{-- Письмо об отклонении заявки волонтёра с причиной. --}}
@extends('mail.layout')

@section('body')
    <p>Здравствуйте, {{ $application->full_name }}!</p>
    <p>К сожалению, ваша заявка волонтёра №{{ $application->id }} отклонена.</p>
    <p><strong>Причина:</strong></p>
    <p style="white-space:pre-line;">{{ $application->reject_reason }}</p>
    <p>Вы можете подать новую заявку на сайте EcoCity.</p>
@endsection
