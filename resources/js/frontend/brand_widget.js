/* ============================================================
   ВИДЖЕТ: бренд с товарами по категориям (commerce/brand_widget)
   Переключение брендов и фильтрация товаров по категориям.
   «Все» — 5 случайных товаров бренда, категория — её товары (до 5).
   ============================================================ */
(function () {
    'use strict';

    function shuffle(list) {
        const arr = list.slice();
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            const tmp = arr[i];
            arr[i] = arr[j];
            arr[j] = tmp;
        }
        return arr;
    }

    document.querySelectorAll('.brand-widget').forEach(function (widget) {
        const tabs = Array.prototype.slice.call(widget.querySelectorAll('.brand-widget__tab'));
        const panels = Array.prototype.slice.call(widget.querySelectorAll('.brand-widget__panel'));

        function applyFilter(panel, catValue) {
            const cats = Array.prototype.slice.call(panel.querySelectorAll('.brand-widget__cat'));
            const products = Array.prototype.slice.call(panel.querySelectorAll('.brand-widget__product'));

            cats.forEach(function (cat) {
                cat.classList.toggle('is-active', cat.getAttribute('data-cat') === catValue);
            });

            if (catValue === 'all') {
                // Показываем 5 случайных товаров бренда
                const visible = shuffle(products).slice(0, 5);
                products.forEach(function (product) {
                    product.classList.add('is-hidden');
                });
                visible.forEach(function (product) {
                    product.classList.remove('is-hidden');
                });
            } else {
                products.forEach(function (product) {
                    const show = product.getAttribute('data-cat-index') === catValue;
                    product.classList.toggle('is-hidden', !show);
                });
            }
        }

        // Начальное состояние: у каждой панели выбран «Все» и показаны 5 случайных товаров
        panels.forEach(function (panel) {
            applyFilter(panel, 'all');
        });

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                const index = tab.getAttribute('data-brand-index');

                tabs.forEach(function (t) {
                    t.classList.toggle('is-active', t === tab);
                });

                panels.forEach(function (panel) {
                    const active = panel.getAttribute('data-brand-panel') === index;
                    panel.classList.toggle('is-active', active);
                    if (active) {
                        // При смене бренда сбрасываем на «Все» (как в шаблоне)
                        applyFilter(panel, 'all');
                    }
                });
            });
        });

        panels.forEach(function (panel) {
            const cats = Array.prototype.slice.call(panel.querySelectorAll('.brand-widget__cat'));

            cats.forEach(function (cat) {
                cat.addEventListener('click', function () {
                    if (cat.disabled) {
                        return;
                    }
                    applyFilter(panel, cat.getAttribute('data-cat'));
                });
            });
        });
    });
})();
