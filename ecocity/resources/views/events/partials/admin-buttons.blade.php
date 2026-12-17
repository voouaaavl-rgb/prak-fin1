{{-- Кнопки администратора на странице мероприятия: «Редактировать», «Удалить» (только черновик). --}}
@can('update', $event)
    <div class="btn-row">
        <a class="btn btn-outline" href="{{ route('events.edit', $event) }}">Редактировать</a>
        @can('delete', $event)
            <form method="POST" action="{{ route('events.destroy', $event) }}" class="inline-form"
                  data-confirm="Удалить черновик «{{ $event->title }}»? Действие необратимо.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Удалить</button>
            </form>
        @endcan
    </div>
@endcan
