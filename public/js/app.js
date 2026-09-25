document.addEventListener('DOMContentLoaded', function () {
    // Star rating: toggle class untuk state hover/checked sederhana
    document.querySelectorAll('[data-star-input]').forEach(function (wrap) {
        var stars = wrap.querySelectorAll('.star');
        stars.forEach(function (star, index) {
            star.addEventListener('mouseenter', function () {
                stars.forEach(function (s, i) {
                    s.classList.toggle('hovered', i <= index);
                });
            });
            star.addEventListener('mouseleave', function () {
                stars.forEach(function (s) { s.classList.remove('hovered'); });
            });
        });
    });
});
