/* ============================================================
   ВИДЖЕТ: отзывы (content/reviews)
   Слайдер с автопрокруткой без зацикливания.
   ============================================================ */
(function () {
    'use strict';

    document.querySelectorAll('[data-reviews-slider]').forEach(function (widget) {
        const track = widget.querySelector('[data-reviews-track]');
        const dotsBox = widget.querySelector('[data-reviews-dots]');
        const prev = widget.querySelector('[data-dir="prev"]');
        const next = widget.querySelector('[data-dir="next"]');
        const items = Array.prototype.slice.call(track ? track.children : []);

        if (!track || !items.length) {
            return;
        }

        let perView = 3;
        let idx = 0;
        let timer = null;

        function calcPerView() {
            const w = window.innerWidth;
            perView = w < 640 ? 1 : w < 1024 ? 2 : 3;
        }

        function maxIndex() {
            return Math.max(0, items.length - perView);
        }

        function render() {
            idx = Math.min(idx, maxIndex());

            items.forEach(function (item) {
                item.style.width = (100 / perView) + '%';
            });

            track.style.transform = 'translateX(-' + (idx * 100 / perView) + '%)';

            if (dotsBox) {
                dotsBox.innerHTML = '';
                for (let k = 0; k <= maxIndex(); k++) {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'reviews-widget__dot' + (k === idx ? ' is-active' : '');
                    dot.setAttribute('aria-label', 'Отзыв ' + (k + 1));
                    (function (i) {
                        dot.addEventListener('click', function () {
                            idx = i;
                            render();
                            restart();
                        });
                    })(k);
                    dotsBox.appendChild(dot);
                }
            }
        }

        function go(dir) {
            const max = maxIndex();
            idx = dir === 'next'
                ? (idx >= max ? 0 : idx + 1)
                : (idx <= 0 ? max : idx - 1);
            render();
        }

        function start() {
            stop();
            timer = setInterval(function () {
                idx = idx >= maxIndex() ? 0 : idx + 1;
                render();
            }, 5000);
        }

        function stop() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        function restart() {
            start();
        }

        if (prev) {
            prev.addEventListener('click', function () {
                go('prev');
                restart();
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                go('next');
                restart();
            });
        }

        window.addEventListener('resize', function () {
            calcPerView();
            render();
        });

        calcPerView();
        render();
        start();
    });
})();
