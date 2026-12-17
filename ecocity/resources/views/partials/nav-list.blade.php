{{-- Пункты меню; текущий раздел выделяется. --}}
<ul class="nav-list">
    @foreach ($navItems as $item)
        <li>
            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>
                {{ $item['label'] }}
                @if ($item['counter'])
                    <span class="counter" aria-label="{{ $item['counter'] }} новых">{{ $item['counter'] }}</span>
                @endif
            </a>
        </li>
    @endforeach
    @auth
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="linklike">Выход</button>
            </form>
        </li>
    @endauth
</ul>
