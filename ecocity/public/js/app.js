// Небольшие улучшения удобства. Сайт полностью работает и без JavaScript.
// Перед отправкой формы с атрибутом data-confirm показываем окно подтверждения
// (удаление, исключение, блокировка и другие опасные действия).
document.addEventListener('submit', function (event) {
    var form = event.target; // форма, которую отправляют
    var text = form.getAttribute('data-confirm'); // текст вопроса
    if (text && !window.confirm(text)) {
        event.preventDefault(); // пользователь нажал «Отмена» — форма не отправляется
    }
});
