{{-- Подвал сайта: контакты и ссылки. --}}
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="footer-logo" href="{{ route('home') }}">
                    <img src="{{ asset('images/ecocity-logo-white.svg') }}" alt="EcoCity — на главную" width="170" height="45">
                </a>
                <p>Чистый город начинается с тебя. Организуем уборку парков, скверов, улиц и берегов водоёмов вместе с волонтёрами.</p>
            </div>
            <div>
                <h2>Контакты</h2>
                <address>
                    <ul>
                        <li class="contact-item"><img src="{{ asset('icons/location.svg') }}" alt="" width="22" height="22"> г. Астана, ул. Кенесары, 40, офис 12</li>
                        <li class="contact-item"><img src="{{ asset('icons/phone.svg') }}" alt="" width="22" height="22"> <a href="tel:+77172551234">+7 (7172) 55-12-34</a></li>
                        <li class="contact-item"><img src="{{ asset('icons/mail.svg') }}" alt="" width="22" height="22"> <a href="mailto:info@ecocity.kz">info@ecocity.kz</a></li>
                        <li class="contact-item"><img src="{{ asset('icons/clock.svg') }}" alt="" width="22" height="22"> Пн–Пт, 09:00–18:00</li>
                    </ul>
                </address>
            </div>
            <div>
                <h2>Разделы</h2>
                <ul>
                    <li><a href="{{ route('home') }}">Главная</a></li>
                    @if (Route::has('about'))<li><a href="{{ route('about') }}">О компании</a></li>@endif
                    @if (Route::has('events.index'))<li><a href="{{ route('events.index') }}">Экологические мероприятия</a></li>@endif
                    @if (Route::has('volunteer'))<li><a href="{{ route('volunteer') }}">Как стать волонтёром</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ now()->year }} EcoCity. Все права защищены.</span>
            <nav class="socials" aria-label="Социальные сети">
                <a href="https://instagram.com/ecocity.kz" rel="noopener">Instagram</a>
                <a href="https://t.me/ecocity_kz" rel="noopener">Telegram</a>
                <a href="https://youtube.com/@ecocity.kz" rel="noopener">YouTube</a>
            </nav>
        </div>
    </div>
</footer>
