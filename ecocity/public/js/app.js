// Небольшие улучшения удобства. Сайт полностью работает и без JavaScript.
document.addEventListener('submit', function (event) {
    var form = event.target;
    var text = form.getAttribute('data-confirm');
    if (text && !window.confirm(text)) {
        event.preventDefault();
    }
});
