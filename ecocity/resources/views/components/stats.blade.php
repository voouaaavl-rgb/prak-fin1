{{-- Компонент: блок «EcoCity в цифрах» (данные из App\View\Components\Stats). --}}
<section class="section section-mint" aria-labelledby="stats-title">
    <div class="container">
        <div class="section-head">
            <h2 id="stats-title">{{ $heading }}</h2>
            <p>Цифры считаются по данным платформы и обновляются автоматически.</p>
        </div>
        <div class="stats">
            <div class="stat">
                <span class="stat-value">{{ $stats['users'] }}</span>
                <span class="stat-label">{{ Fmt::plural($stats['users'], 'участник', 'участника', 'участников') }} платформы</span>
            </div>
            <div class="stat">
                <span class="stat-value">{{ $stats['teams'] }}</span>
                <span class="stat-label">{{ Fmt::plural($stats['teams'], 'активная команда', 'активные команды', 'активных команд') }}</span>
            </div>
            <div class="stat">
                <span class="stat-value">{{ $stats['events'] }}</span>
                <span class="stat-label">{{ Fmt::plural($stats['events'], 'проведённое мероприятие', 'проведённых мероприятия', 'проведённых мероприятий') }}</span>
            </div>
            <div class="stat">
                <span class="stat-value">{{ $stats['volunteers'] }}</span>
                <span class="stat-label">{{ Fmt::plural($stats['volunteers'], 'волонтёр', 'волонтёра', 'волонтёров') }} вышли на уборку</span>
            </div>
        </div>
    </div>
</section>
