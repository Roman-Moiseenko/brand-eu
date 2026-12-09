import jQuery from "jquery";

window.$ = jQuery;

(function () {
    "use strict";
    console.log("Slider")
    //Карусели
    let optionsSliderBase = {
        rtl: false,
        startPosition: 0,
        items: 1,
        autoplay: true, //
        smartSpeed: 1500, //Время движения слайда
        autoplayTimeout: 5000, //Время смены слайда
        autoplayHoverPause: true,
        margin: 10,
        loop: true,
        dots: true,
        nav: false,
        navText: ['<i class="fa fa-chevron-left"></i>', '<i class="fa fa-chevron-right"></i>'],
        singleItem: true,
        transitionStyle: "fade",
        touchDrag: true,
        mouseDrag: true,
        dotsEach: 1,
        responsive: {}
    };

    function initOwlAria($slider) {
        $slider.find('.owl-prev').attr('aria-label', 'Предыдущий слайд');
        $slider.find('.owl-next').attr('aria-label', 'Следующий слайд');
        $slider.find('.owl-dot').each(function (index) {
            $(this).attr('aria-label', 'Перейти к слайду ' + (index + 1));
        });
    }

    if (document.querySelectorAll('.widget-slider-common').length) {
        $('.widget-slider-common').each(function () {
            let sliderWidget = $(this);
            let optionsSliderWidget = { ...optionsSliderBase };

            let mouseScroll = sliderWidget.data('mouse-scroll');
            let autoSpeed  = sliderWidget.data('auto-speed');
            let items  = sliderWidget.data('items');
            let autoplay  = sliderWidget.data('autoplay');
            let dots  = sliderWidget.data('dots');
            let nav  = sliderWidget.data('button');
            let touchDrag  = sliderWidget.data('touch-drag');
            let mouseDrag  = sliderWidget.data('mouse-drag');

            optionsSliderWidget.autoplayTimeout = autoSpeed;
            optionsSliderWidget.items = items;
            optionsSliderWidget.autoplay = autoplay;
            optionsSliderWidget.dots = dots;
            optionsSliderWidget.nav = nav;
            optionsSliderWidget.touchDrag = touchDrag;
            optionsSliderWidget.mouseDrag = mouseDrag;
            if (items == '1') optionsSliderWidget.responsive = {};

            if (Number(mouseScroll) === 1) {
                sliderWidget.on('mousewheel', '.owl-stage', function (e) {
                    if (e.originalEvent.deltaY > 0) {
                        sliderWidget.trigger('next.owl');
                    } else {
                        sliderWidget.trigger('prev.owl');
                    }
                    e.preventDefault();
                });
            }

            sliderWidget.on('initialized.owl.carousel', function () {
                setTimeout(function() {
                    initOwlAria(sliderWidget);
                }, 0);
            });

            sliderWidget.owlCarousel(optionsSliderWidget);
        });
    }


    if (document.querySelectorAll('.widget-slider-products').length) {
        $('.widget-slider-products').each(function () {
            let sliderWidget = $(this);
            let optionsSliderWidget = { ...optionsSliderBase };

            let items  = sliderWidget.data('items');
            let items_mob  = sliderWidget.data('items-mob');
            let dots  = sliderWidget.data('dots');
            let nav  = sliderWidget.data('nav');
            let autoplay  = sliderWidget.data('autoplay');

            if (items_mob === undefined) items_mob = items;

            optionsSliderWidget.items = items_mob;
            optionsSliderWidget.dots = dots;
            optionsSliderWidget.nav = nav;
            if (autoplay !== undefined) {
                optionsSliderWidget.autoplay = autoplay;
            }
            optionsSliderWidget.responsive = {
                756: {
                    items: items
                }
            };

            // Группа товаров: свои стрелки в шапке и прогресс-полоска снизу
            let groupWidget = sliderWidget.closest('.group-products-widget');
            if (groupWidget.length) {
                optionsSliderWidget.loop = false;

                let progressBar = groupWidget.find('.group-products-widget__progress-bar');
                let arrows = groupWidget.find('.group-products-widget__arrow');
                let prevArrow = arrows.filter('[data-dir="prev"]');
                let nextArrow = arrows.filter('[data-dir="next"]');

                function updateGroupControls() {
                    let core = sliderWidget.data('owl.carousel');
                    if (!core) {
                        return;
                    }

                    let index = core.relative(core.current());
                    let max = core.maximum(true);
                    let progress = max > 0 ? index / max : 1;

                    if (progressBar.length) {
                        progressBar.css('width', Math.max(12, progress * 100) + '%');
                    }

                    let atStart = index <= core.minimum(true);
                    let atEnd = index >= max;
                    prevArrow.toggleClass('disabled', atStart).prop('disabled', atStart);
                    nextArrow.toggleClass('disabled', atEnd).prop('disabled', atEnd);
                }

                sliderWidget.on('initialized.owl.carousel changed.owl.carousel refreshed.owl.carousel resized.owl.carousel', updateGroupControls);

                arrows.on('click', function () {
                    if ($(this).prop('disabled')) {
                        return;
                    }
                    let dir = $(this).data('dir');
                    if (dir === 'prev') {
                        sliderWidget.trigger('prev.owl.carousel');
                    } else {
                        sliderWidget.trigger('next.owl.carousel');
                    }
                });
            }

            sliderWidget.on('initialized.owl.carousel', function () {
                setTimeout(function() {
                    initOwlAria(sliderWidget);
                }, 0);
            });
            sliderWidget.owlCarousel(optionsSliderWidget);
        });
    }

    if (document.getElementById('slider-payment') !== null) {
        let sliderPayment = $('#slider-payment');
        let optionsSliderPayment = {...optionsSliderBase};
        optionsSliderPayment.autoplay = false;
        optionsSliderPayment.items = 5;
        optionsSliderPayment.loop = false;
        optionsSliderPayment.nav = false;

        sliderPayment.on('mousewheel', '.owl-stage', function (e) {
            if (e.originalEvent.deltaY > 0) {
                sliderPayment.trigger('next.owl');
            } else {
                sliderPayment.trigger('prev.owl');
            }
            e.preventDefault();
        });

        sliderPayment.owlCarousel(optionsSliderPayment);
    }
    if (document.getElementById('slider-main-specials') !== null) {
        let sliderPayment = $('#slider-main-specials');
        sliderPayment.owlCarousel(optionsSliderBase);
        //sliderPayment.on('mousewheel', '.owl-stage', function (e) {
            //if (e.originalEvent.deltaY > 0) {
               // sliderPayment.trigger('next.owl');
           // } else {
              //  sliderPayment.trigger('prev.owl');
           // }
           // e.preventDefault();
       // });
    }
    if (document.getElementById('slider-main-interesting') !== null) {
        let sliderPayment = $('#slider-main-interesting');
        sliderPayment.owlCarousel(optionsSliderBase);
    }
    if (document.getElementById('slider-delivery-company') !== null) {
        let sliderDeliveryCompany = $('#slider-delivery-company');
        let optionsSliderDelivery = {...optionsSliderBase};
        optionsSliderDelivery.autoplay = false;
        optionsSliderDelivery.items = 5;
        optionsSliderDelivery.loop = false;
        optionsSliderDelivery.nav = false;
        optionsSliderDelivery.dots = false;
        sliderDeliveryCompany.owlCarousel(optionsSliderDelivery);
        sliderDeliveryCompany.on('mousewheel', '.owl-stage', function (e) {
            if (e.originalEvent.deltaY > 0) {
                sliderDeliveryCompany.trigger('next.owl');
            } else {
                sliderDeliveryCompany.trigger('prev.owl');
            }
            e.preventDefault();
        });
    }
    if (document.getElementById('main-slider-reviews') !== null) {
        let sliderOldReviews = $('#main-slider-reviews');
        let optionsOldReviews = optionsSliderBase;
        optionsOldReviews.mouseDrag = true;
        optionsOldReviews.margin = 40;
        optionsOldReviews.dotsEach = 1;
        optionsOldReviews.responsive = { 0: {items: 1}, 576: {items: 2}, 768: {items: 3}, 991: {items: 4}, 1200: {items: 5}, 1400: {items: 6}};
        sliderOldReviews.owlCarousel(optionsOldReviews);
    }



    if (document.querySelectorAll('.slider-images-product') !== null) {

        let slidersImagesProduct = $('.slider-images-product');
        slidersImagesProduct.each(function (element) {
            let product_optionsSliderBase = optionsSliderBase;
            let sliderImagesProduct = $(this);
            let mouseScroll = sliderImagesProduct.data('mouse-scroll');
            let responsive = sliderImagesProduct.data('responsive');
            if (responsive === undefined || responsive.length !== 3) responsive = [2, 3, 4];
            product_optionsSliderBase.responsive = {0: {items: responsive[0]}, 576: {items: responsive[1]}, 991: {items: responsive[2]}};
            product_optionsSliderBase.loop = false;
            product_optionsSliderBase.margin = 0;
            if (mouseScroll !== 0) {
                sliderImagesProduct.on('mousewheel', '.owl-stage', function (e) {
                    if (e.originalEvent.deltaY > 0) {
                        sliderImagesProduct.trigger('next.owl');
                    } else {
                        sliderImagesProduct.trigger('prev.owl');
                    }
                    e.preventDefault();
                });
            }
            sliderImagesProduct.on('initialized.owl.carousel', function () {
                setTimeout(function() {
                    initOwlAria(sliderImagesProduct);
                }, 0);
            });
            sliderImagesProduct.owlCarousel(product_optionsSliderBase);
        });
    }
    if (document.getElementById('slider-old-catalog') !== null) {
        let sliderOldCatalog = $('#slider-old-catalog');
        let optionsOldCatalog = optionsSliderBase;
        optionsOldCatalog.mouseDrag = true;
        optionsOldCatalog.dots = true;
        optionsOldCatalog.nav = false;
        optionsOldCatalog.responsive = { 0: {items: 1}};
        sliderOldCatalog.owlCarousel(optionsOldCatalog);
    }

})();

/* ============================================================
   ВИДЖЕТ: главный слайдер (media/main_slider)
   Кастомный слайдер: fade-переход, ken burns фона, анимированные
   полосы-точки, появление текста со сдвигом вверх.
   ============================================================ */
(function () {
    "use strict";

    const DEFAULTS = {
        duration: 6500,      // мс на один слайд
        autoplay: true,      // автопрокрутка
        pauseOnHover: true,  // пауза при наведении
        touch: true,         // свайпы на мобильных
        arrows: true,        // кнопки перехода
        mouseWheel: false    // прокрутка колесом отключена
    };

    function initMainSlider(root) {
        const slides = Array.prototype.slice.call(root.querySelectorAll('.main-slider-widget__slide'));
        const dots = Array.prototype.slice.call(root.querySelectorAll('.main-slider-widget__dot'));
        if (!slides.length) return;

        const duration = parseInt(root.getAttribute('data-duration'), 10) || DEFAULTS.duration;
        const autoplay = root.getAttribute('data-autoplay') !== 'false';

        root.style.setProperty('--main-slider-duration', duration + 'ms');

        let current = 0;
        let rafId = null;
        let startTime = 0;
        let elapsed = 0;
        let hoverPaused = false;

        function fillOf(index) {
            return dots[index] ? dots[index].querySelector('.main-slider-widget__bar-fill') : null;
        }

        function render() {
            slides.forEach(function (slide, i) {
                const active = i === current;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            });

            dots.forEach(function (dot, i) {
                const active = i === current;
                dot.classList.toggle('is-active', active);
                dot.classList.toggle('is-done', i < current);
                if (active) {
                    dot.setAttribute('aria-current', 'true');
                } else {
                    dot.removeAttribute('aria-current');
                }

                const fill = fillOf(i);
                if (fill) {
                    fill.style.width = i < current ? '100%' : '0%';
                }
            });
        }

        function tick(now) {
            const progress = Math.min(1, (now - startTime) / duration);
            const fill = fillOf(current);
            if (fill) {
                fill.style.width = (progress * 100) + '%';
            }
            if (progress >= 1) {
                go(current + 1);
            } else {
                rafId = window.requestAnimationFrame(tick);
            }
        }

        function play() {
            if (!autoplay || hoverPaused) return;
            startTime = window.performance.now() - elapsed;
            rafId = window.requestAnimationFrame(tick);
        }

        function stop() {
            if (rafId) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            elapsed = Math.min(duration, window.performance.now() - startTime);
        }

        function go(index) {
            current = (index + slides.length) % slides.length;
            elapsed = 0;
            render();
            if (rafId) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            play();
        }

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                go(i);
            });
        });

        if (DEFAULTS.arrows) {
            const prev = root.querySelector('.main-slider-widget__arrow[data-dir="prev"]');
            const next = root.querySelector('.main-slider-widget__arrow[data-dir="next"]');
            if (prev) {
                prev.addEventListener('click', function () {
                    go(current - 1);
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    go(current + 1);
                });
            }
        }

        if (DEFAULTS.pauseOnHover) {
            root.addEventListener('mouseenter', function () {
                hoverPaused = true;
                stop();
            });
            root.addEventListener('mouseleave', function () {
                hoverPaused = false;
                play();
            });
        }

        if (DEFAULTS.touch) {
            let touchX = null;
            root.addEventListener('touchstart', function (e) {
                touchX = e.touches[0].clientX;
            }, { passive: true });
            root.addEventListener('touchend', function (e) {
                if (touchX === null) return;
                const dx = e.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 50) {
                    go(current + (dx < 0 ? 1 : -1));
                }
                touchX = null;
            });
        }

        // Прокрутка колесом не используется (DEFAULTS.mouseWheel = false).

        render();
        play();
    }

    document.querySelectorAll('[data-main-slider]').forEach(function (root) {
        initMainSlider(root);
    });
})();

