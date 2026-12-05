import jQuery from "jquery";
import common from "@/_common.js";

window.$ = jQuery;

(function () {
    "use strict";
    //Устанавливаем в сессию таймзону клиента
    sessionStorage.setItem("time", -(new Date().getTimezoneOffset()));

    /* От Заказчика*/
    //Кол-во столбцов в меню 1 - для маленьких, 3 для огромных - дублируется во _shop-l-classes.scss $count-col-submenu
    const countColSubMenu = 2;
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let main = $('main');
    /**  ПОИСК в ПАРСЕР   ***/
    /*
    let parserSearchInput = $('#parser-search');
    let parserSearch = $('.parser-search');
    let parserSearchButton = $('#parser-search-button');
    parserSearchInput.on('keyup', function (e){
        if (e.which === 13) $.post(parserSearch.data('route'), {search: parserSearchInput.val()}, function (data) {
            window.location.href = data
        });
    })
    parserSearchButton.on('click', function () {
        $.post(parserSearch.data('route'), {search: parserSearchInput.val()}, function (data) {
            window.location.href = data
        });
    })
    */
    /** КАТАЛОГ В МЕНЮ **/


    let timer;
    let catalog = $('.catalog');
 /*   let catalogParentItems = $('.dropdown-item');
    let catalogSubmenu = $('#catalog-submenu');
    catalogParentItems.first().addClass('active');
    _updateSubMenu(catalogParentItems.first());


    //Загрузка sub-menu при hover по пунктам меню 1го уровня
    catalogParentItems.hover(function () { //ф-ция для hoverIn
        catalogParentItems.removeClass('active'); //Удаляем метку выделенного пункта
        let ___item = $(this);
        timer = setTimeout(function () {//таймер закончился, удаляем метку активного элемента и запускаем обновление sub-menu
            catalogParentItems.removeClass('active-item');
            _updateSubMenu(___item);
        }, 180);
    }, function () {//ф-ция для hoverOut
        clearTimeout(timer);
        catalogParentItems.each(function () {//перебираем все пункты и для активного элемента навешиваем выделение пункта
            if ($(this).hasClass('active-item')) $(this).addClass('active');
        });
    });

    function _updateSubMenu(element) {
        element.addClass('active-item');
        $.post(catalog.data('route'), {
                room: element.data('id')
            },
            function (data) {
                common.error(data);
                catalogSubmenu.html('');
                if (data.length > 0) {
                    for (let i = 0; i < data.length; i++) {
                        let _item = data[i];
                        catalogSubmenu.append(_subFirst_a(_item));
                        if (_item.children.length > 0) catalogSubmenu.append(_subSecond_div(_item.children));
                    }
                    catalogSubmenu.parent().show();
                } else {
                    catalogSubmenu.parent().hide();
                }
            });
    }
*/
    //HTML построители
    function _subFirst_a(item, level = 1) {
        let _class, _count = '';
        if (level === 1) _class = 'submenu-first-level';
        if (level === 2) {
            _class = 'submenu-second-level';
            if (Number(item.products > 0)) _count = '<span> ' + item.products + '</span>';
        }
        return '<a href="' + item.url + '" class="' + _class + '">' + item.name + _count + '</a>'
    }

    function _subSecond_div(items) {
        let html = '', sub_html = '';
        let n = 0;

        let countItems = items.length;
        let col;

        for (let j = 1; j <= countColSubMenu; j++) {
            col = Math.ceil((countItems - n) / (countColSubMenu - j + 1))
            sub_html = '';
            for (let i = 0; i < col; i++) {
                if (items[n] !== undefined) sub_html = sub_html + _subFirst_a(items[n], 2) + ' <br>';
                n++;
            }
            html = html + '<div class="submenu-second-level-column">' + sub_html + '</div>';
        }
        return '<div class="submenu-second-level-div">' + html + '</div>';
    }

    /** BUY-CLICK POPUP **/
    let buyClickPopup = $('#buy-click');
    if (buyClickPopup.length) {
        let formBuyClick = $('form#buy-click-form');
        let buttonBuyClick = $('#button-buy-click');
        let inputBCEmail = buyClickPopup.find('input[name="email"]');
        let inputBCPhone = buyClickPopup.find('input[name="phone"]');
       // let selectBCPayment = buyClickPopup.find('select[name="payment"]');
        let selectBCDelivery = buyClickPopup.find('select[name="delivery"]');
        let inputBCAddress = buyClickPopup.find('input[name="address"]');
        let checkAgreement = buyClickPopup.find('input[name="agreement"][type="checkbox"]');
        buttonBuyClick.on('click', function (item) {
            let product_id = buyClickPopup.find('input[name=product_id]').val();
            let errorBlock = $('#buy-click-error');
            item.preventDefault();
            if (inputBCEmail.val() === '' || inputBCPhone.val() === ''
                || selectBCDelivery.val() === '') {
                errorBlock.html('Не заполнены поля');
                return false;
            }
            if ((selectBCDelivery.val() === 'local' || selectBCDelivery.val() === 'region') && inputBCAddress.val() === '') {
                errorBlock.html('Не заполнен адрес доставки');
                return false;
            }
            if (!checkAgreement.prop('checked')) {
                errorBlock.html('Подтвердите согласие на обработку персональных данных');
                return false;
            }
            formBuyClick.attr('method', 'post')
            formBuyClick.attr('action', '/order/create-click')
            formBuyClick.submit();
        });

    }


    /** КНОПКА В КОРЗИНУ **/
    //Оставлено для блоков без livewire
    $(document).on('click', '.to-cart', function (item) {
        let $btn = $(this);
        item.preventDefault();
        let _productId = $btn.data('product');
        let _productSizeId = $btn.attr('data-options');
        let _quantity = 1;
        let _is_parser = $btn.data('parser');

        $.post(
            '/cart_post/add', {
                id: _productId,
                quantity: _quantity,
                isParser: _is_parser,
                productSizeId: _productSizeId,
                tz: -(new Date().getTimezoneOffset()),
            }, function (data) {//Получаем кол-во товаров в корзине
                if (!common.error(data)) {
                    window.Livewire.dispatch('update-header-cart');//Меняем кол-во и сумму товаров в виджете корзины в хеадере
                    ym(window.METRIKA_ID,'reachGoal','to_cart')
                    console.log(window.METRIKA_ID, 'to_cart')
                    if (!$btn.hasClass('in-cart')) {
                        $btn.addClass('in-cart')
                        $btn.text('В Корзине')
                    }
                }
            }
        );
    });
    //Обновление виджета корзины
  /*  function widget_cart() {
        window.Livewire.dispatch('update-header-cart');
        return true;

/*
        let items = data.items;
        let common = data.common;
        let cartItemTemplate = $('#cart-item-template');
        let counterCart = $('.counter-cart');

        $('div[id^="cart-item-N"]').remove();
        if (items.length === 0) { //Элементов нет, показываем пустую заглушку
            $('#cart-empty').show();
            $('#cart-not-empty').hide();
            counterCart.hide();
        } else {
            $('#cart-empty').hide();
            $('#cart-not-empty').show();
            counterCart.show();
        }
        for (let i = 0; i < items.length; i++) {
            let _item = cartItemTemplate;

            _item.find($('.cart-item-img')).attr('src', items[i].img);
            _item.find($('.cart-item-url')).html(items[i].name);
            _item.find($('.cart-item-url')).attr('href', items[i].url);
            if (items[i].check === false) {
                _item.find($('.cart-item-quantity')).html('<s>' + items[i].quantity + ' шт</s>');
            } else {
                _item.find($('.cart-item-quantity')).html(items[i].quantity + ' шт');
            }
            _item.find($('.cart-item-cost')).each(function () {
                    $(this).html(price_format(items[i].cost));
                }
            );
            _item.find($('.cart-item-discount_cost')).html(price_format(items[i].discount_cost));
            _item.find($('.remove-item-cart')).attr('data-route', items[i].remove);
            _item.find($('.remove-item-cart')).attr('data-item', items[i].id);

            if (items[i].discount_cost !== null) { //Для данного товара есть скидка
                _item.find($('.cart-item-costonly')).hide();
                _item.find($('.cart-item-combined')).show();
            } else {
                _item.find($('.cart-item-costonly')).show();
                _item.find($('.cart-item-combined')).hide();
            }
            _item = _item.clone();
            _item.attr('id', 'cart-item-N' + (i + 1));
            _item.show();
            _item.appendTo('.cart-body');
        }
        if (common.discount > 0) { //общая сумма со скидкой
            $('.cart-all-amount').hide();
            $('.cart-all-combined').show()
            $('#widget-cart-all-discount').text(price_format(common.amount + common.full_cost_preorder));
            $('#widget-cart-all-amount-mini').text(price_format(common.full_cost + common.full_cost_preorder));
        } else {
            $('#widget-cart-all-amount').text(price_format(common.full_cost + common.full_cost_preorder));
        }
        counterCart.text(Number(common.count + common.count_preorder));
        $('#widget-cart-all-count').text(Number(common.count + common.count_preorder));

        $(document).on('click', '.remove-item-cart', function () {
            let route = $(this).data('route');
            $.post(route, {tz: -(new Date().getTimezoneOffset())}, function (data) {
                common.error(data);
                widget_cart(data);
            })
        });

    }*/

    /** СТРАНИЦА CART - КОРЗИНА **/
    if (main.hasClass('cart-page')) {
        $('#preorder-true').on('change', function () {
            if (this.checked) $('input[name=preorder]').val(true);
        });
        $('#preorder-false').on('change', function () {
            if (this.checked) $('input[name=preorder]').val(false);
        });
    }


    /*
    if (main.hasClass('cart-page')) {
        let cartItemSet = $('.cartitem-set');
        let buffer = {id: 0, value: ''};

        //ОПЕРАЦИИ НА СТРАНИЦЕ
        $('.cartitem-plus').on('click', function (item) {
            item.preventDefault();
            let _productId = $(this).data('product');
            let _input = $(this).prev();
            let _new_val = Number(_input.val()) + 1;
            _input.val(_new_val);
            set_count_item_cart(_productId, _new_val, $(this));
        });
        $('.cartitem-sub').on('click', function (item) {
            item.preventDefault();
            let _productId = $(this).data('product');
            let _input = $(this).next();
            let _new_val = Number(_input.val()) - 1;
            _input.val(_new_val);
            set_count_item_cart(_productId, _new_val, $(this))
        });

        cartItemSet.on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        cartItemSet.on('keydown', function () {
            buffer.id = $(this).data('product');
            buffer.value = $(this).val();
        });
        cartItemSet.on('keyup', function () {
            let _productId = $(this).data('product');
            let _quantity = $(this).val();
            if (_quantity === 0 || _quantity.length === 0) _quantity = 1;
            if (buffer.id === _productId && buffer.value !== _quantity) set_count_item_cart(_productId, _quantity);
        })

        function set_count_item_cart(_prod_id, _quantity, _obj = null) {
            if (_obj !== null) _obj.prop('disabled', true);
            $.post(
                '/cart_post/set/' + _prod_id, {
                    quantity: _quantity,
                    tz: -(new Date().getTimezoneOffset()),
                }, function (data) {
                    common.error(data);
                    widget_cart(data);
                    page_cart(data);
                    if (_obj !== null) setTimeout(function () {
                        _obj.prop('disabled', false);
                    }, 250);
                }
            );
        }

        $('.cartitem-trash').on('click', function (item) {
            let _productId = $(this).data('product');
            $(this).prop(':disabled', true);
            $.post(
                '/cart_post/remove/' + _productId, {
                    tz: -(new Date().getTimezoneOffset()),
                }, function (data) {
                    common.error(data);
                    widget_cart(data);
                    page_cart(data);
                    $('#full-cart-item-' + _productId).remove();
                }
            );
        });

        //Выделение и сброс всех элементов

        $('#checked-all').on('change', function () {
            if (this.checked) {
                $('.checked-item').each(function () {
                    $(this).prop('checked', true);
                });
                $('#cart-trash').show();
            } else {
                $('.checked-item').each(function () {
                    $(this).prop('checked', false);
                });
                $('#cart-trash').hide();
            }
            $.post('/cart_post/check-all', {
                json: JSON.stringify({
                    all: $(this).prop('checked'),
                    tz: -(new Date().getTimezoneOffset())
                })
            }, function (data) {
                common.error(data);
                page_cart(data);
            });
        });

        $('.checked-item').on('change', function () {
            let _all_check = true;
            let _show_trash = false;
            $('.checked-item').each(function () {
                if (!$(this).prop('checked')) _all_check = false;
                if ($(this).prop('checked')) _show_trash = true;
            });
            if (_all_check) {
                $('#checked-all').prop('checked', true);
            } else {
                $('#checked-all').prop('checked', false);
            }
            if (_show_trash) {
                $('#cart-trash').show();
            } else {
                $('#cart-trash').hide();
            }
            $.post('/cart_post/check/' + $(this).data('product'), {tz: -(new Date().getTimezoneOffset()),}, function (data) {
                common.error(data);
                page_cart(data);
            });
        });

        //Очистка корзины
        $('#cart-trash').on('click', function () {
        let products = new Array();
        $('.checked-item').each(function () {
            if ($(this).prop('checked')) products.push($(this).data('product'));
        });
        if (products.length >= 0) {
            $.post(
                '/cart_post/clear', {
                    product_ids: products,
                    tz: -(new Date().getTimezoneOffset()),
                },
                function (data) {

                    location.reload();
                    common.error(data);
                }
            );
        }
    });

        $('#preorder-true').on('change', function () {
            if (this.checked) $('input[name=preorder]').val(true);
        });
        $('#preorder-false').on('change', function () {
            if (this.checked) $('input[name=preorder]').val(false);
        });
        //Обновление страницы корзины
        function page_cart(data) {
            CartData = data;
            let items = data.items;
            let common = data.common;
            if (items.length === 0) console.log('Произошла непонятная херня');

            for (let i = 0; i < items.length; i++) {
                let _blockItem = $('#full-cart-item-' + items[i].product_id);
                if (items[i].discount_cost === null) {
                    _blockItem.find($('.discount')).hide();
                    _blockItem.find($('.cost')).show();
                    _blockItem.find($('.combinate')).hide();
                } else {
                    _blockItem.find($('.discount')).show();
                    _blockItem.find($('.cost')).hide();
                    _blockItem.find($('.combinate')).show();
                    _blockItem.find($('.discount-cost')).html(price_format(items[i].discount_cost));
                    _blockItem.find($('.discount')).find('span').html(items[i].discount_name);
                }
                _blockItem.find($('.current-price')).html(price_format(items[i].price) + '/шт.');
                _blockItem.find($('.current-cost')).html(price_format(items[i].cost));

                if (items[i].available !== null) {
                    _blockItem.find($('.available')).show();
                    _blockItem.find($('.available-count')).text(items[i].available);

                } else {
                    _blockItem.find($('.available')).hide();
                }

            }
            //Итоговые данные по корзине
            if (CartData.length === 0) return false;

            let new_data = {count: 0, full_cost: 0, discount: 0, amount: 0};
            for (let i = 0; i < CartData.items.length; i++) {
                let prod_id = CartData.items[i].product_id;

                if ($('#full-cart-item-' + prod_id).find($('.checked-item')).prop('checked')) {

                    new_data.count += CartData.items[i].quantity;
                    new_data.full_cost += CartData.items[i].cost;
                    if (CartData.items[i].discount_cost === null) {
                        new_data.amount += CartData.items[i].cost

                    } else {
                        new_data.amount += CartData.items[i].discount_cost
                    }
                }
            }
            new_data.discount = new_data.full_cost - new_data.amount;
            //
            $('#cart-count-products').html(new_data.count);
            $('#cart-full-amount').html(price_format(new_data.full_cost));
            $('#cart-full-discount').html(price_format(new_data.discount));
            $('#cart-amount-pay').html(price_format(new_data.amount));
            if (new_data.count === 0) {
                $('#button-to-order').prop('disabled', true);
            } else {
                $('#button-to-order').prop('disabled', false);
            }
            if (data.common.preorder) {
                $('#cart-preorder').show();
            } else {
                $('#cart-preorder').hide();
            }
        }
}
*/

    /** ДОБАВИТЬ В ИЗБРАННОЕ **/

    /*
    $('.product-wish-toggle').on('click', function (item) {
        item.preventDefault();
        let _productId = $(this).data('product');
        let thisButton = $(this);
        let iconButton = thisButton.find('i');
        if (_productId !== undefined) {
            $.post(
                '/cabinet/wish/toggle/' + _productId,
                {},
                function (data) {
                    if (data.state === true) {
                        thisButton.addClass('btn-warning is-wish');
                        thisButton.removeClass('btn-light to-wish');
                        iconButton.addClass('fa-solid');
                        iconButton.removeClass('fa-light');
                    } else  {
                        thisButton.removeClass('btn-warning is-wish');
                        thisButton.addClass('btn-light to-wish');
                        iconButton.addClass('fa-light');
                        iconButton.removeClass('fa-solid');
                    }
                    if ($('body').hasClass('wish')) {
                        location.reload();
                    } else {
                        widget_wish(data.items);
                    }
                    common.error(data);
                }
            );
        }
    });
    //Обновление виджета избранное

*/

    /*   function widget_wish(items) {
           window.Livewire.dispatch('update-header-wish');
           return true;

           let wishItemTemplate = $('#wish-item-template');
           let counterWish = $('#counter-wish');
           $('div[id^="wish-item-N"]').remove();
           if (items.length === 0) { //Элементов нет, показываем пустую заглушку
               $('#wish-block').addClass('hidden');
               counterWish.hide();
           } else {
               $('#wish-block').removeClass('hidden');
               $('#widget-wish-all-count').text(items.length);
               counterWish.text(items.length);
               counterWish.show();
           }

           for (let i = 0; i < items.length; i++) {
               let _item = wishItemTemplate;

               _item.find($('.wish-item-img')).attr('src', items[i].img);
               _item.find($('.wish-item-url')).html(items[i].name);
               _item.find($('.wish-item-url')).attr('href', items[i].url);

               _item.find($('.wish-item-cost')).each(function () {
                       $(this).html(price_format(items[i].cost));
                   }
               );

               _item.find($('.remove-item-wish')).attr('data-route', items[i].remove);
               _item.find($('.remove-item-wish')).attr('data-item', items[i].product_id);

               _item = _item.clone();
               _item.attr('id', 'wish-item-N' + (i + 1));
               _item.show();
               _item.appendTo('.wish-body');
           }

           $(document).on('click', '.remove-item-wish', function (e) {
               let route = $(this).data('route');
               let item = $(this).data('item');
               e.preventDefault();
               $.post(route, {}, function (data) {
                   common.error(data);
                   if (data.state === false) {
                       let buttonProduct = $('.product-wish-toggle[data-product=' + item + ']');
                       let iconButton = buttonProduct.find('i');
                       buttonProduct.addClass('btn-light to-wish');
                       buttonProduct.removeClass('btn-warning is-wish');
                       iconButton.addClass('fa-light');
                       iconButton.removeClass('fa-solid');
                   }
                   if ($('body').hasClass('wish')) {
                       location.reload();
                   } else {
                       widget_wish(data.items);
                   }

               })
           });

       }*/

    // === Вспомогательные функции для профиля клиента ===
    function _val(selector) {
        let el = $(selector);
        return el.length ? el.val() : null;
    }
    function _radioVal(name) {
        let checked = $('input[name="' + name + '"]:checked');
        return checked.length ? checked.val() : null;
    }

    /** Инициализация select регионов (единая для кабинета и оформления заказа) */
    function initRegionSelect(selectSelector, codeSelector) {
        if (!window.regions || !window.regions.length) return;
        let regionSelect = $(selectSelector);
        let regionCodeInput = $(codeSelector);
        if (!regionSelect.length || !regionCodeInput.length) return;

        // Заполняем только если ещё не заполнен
        if (regionSelect.find('option[data-code]').length === 0) {
            window.regions.forEach(function (r) {
                regionSelect.append($('<option>', {value: r.name, text: r.name, 'data-code': r.code}));
            });
        }
        let currentCode = regionCodeInput.val();
        if (currentCode) {
            let match = window.regions.find(function (r) { return r.code == currentCode; });
            if (match) regionSelect.val(match.name);
        }
        regionSelect.off('change.region').on('change.region', function () {
            let code = $(this).find('option:selected').data('code');
            regionCodeInput.val(code || '');
        });
    }

    /**
     * Единая функция сохранения профиля клиента.
     * Собирает поля по унифицированным ID, отсутствующие отправляет как null.
     * Поля соответствуют ClientUpdateData (кроме priceType и discount — не меняются клиентом).
     *
     * @param {object} options - { route: string, onSuccess: function(data, res) }
     */
    function saveClientProfile(options) {
        let data = {
            lastName: _val('#input-lastname'),
            firstName: _val('#input-firstname'),
            middleName: _val('#input-middlename'),
            phone: _val('#input-phone'),
            email: _val('#input-email-notify'),
            birthDate: null,
            gender: _radioVal('gender'),
            country: _val('#input-country'),
            region: _val('#input-region'),
            regionCode: _val('#input-region-code'),
            city: _val('#input-city'),
            street: _val('#input-street'),
            postalCode: _val('#input-postal-code'),
            isPickup: _val('#input-is-pickup')
        };

        let computed = {
            fullName: [data.lastName, data.firstName, data.middleName].filter(Boolean).join(' '),
            fullAddr: [data.country, data.region, data.city, data.street, data.postalCode].filter(Boolean).join(', '),
            genderText: data.gender === 'male' ? 'Мужской' : (data.gender === 'female' ? 'Женский' : 'Не указан')
        };

        $.ajax({
            url: options.route,
            type: 'PUT',
            data: data,
            success: function (res) {
                common.error(res);

                // === Общие обновления data-view (единые ID в обоих шаблонах) ===
                $('#data-view-fullname').text(computed.fullName);
                $('#data-view-email').text(data.email);
                $('#data-view-phone').text(data.phone);
                $('#data-view-address').text(computed.fullAddr || 'Не указан');
                $('#data-view-gender').text(computed.genderText);

                // === Специфичные для оформления заказа (невидимые в кабинете — нет эффекта) ===
                let isPickup = data.isPickup == 1;
                $('#data-view-is-pickup').text(isPickup ? 'Самовывоз' : 'Доставка');
                $('#delivery-address').toggle(!isPickup);
                $('#input-address-hidden').val(computed.fullAddr);
                $('#input-fullname-hidden').val(computed.fullName);
                $('#input-phone-hidden').val(data.phone);

                // === Возврат в режим просмотра ===
                $('.box-card .edit-group, #personal-data .edit-group').hide();
                $('.box-card .data-view, #personal-data .data-view').show();
                $('#change-personal').show();
                $('#save-personal').hide();
                $('#cancel-personal').hide();

                if (typeof options.onSuccess === 'function') {
                    options.onSuccess(data, computed);
                }
            }
        });
    }

    /**
     * Единая инициализация кнопок Изменить/Отмена/Сохранить для профиля.
     * Работает и в кабинете, и в оформлении заказа — селекторы пробуют оба варианта.
     *
     * @param {{ onSave: function|undefined }} options
     */
    function initClientProfileEdit(options) {
        options = options || {};
        let changeBtn = $('#change-personal');
        let saveBtn   = $('#save-personal');
        let cancelBtn = $('#cancel-personal');
        let container = $('.box-card, #personal-data').first();

        if (!changeBtn.length) return;

        changeBtn.on('click', function () {
            container.find('.data-view').hide();
            container.find('.edit-group').show();
            changeBtn.hide();
            saveBtn.show();
            cancelBtn.show();
        });

        cancelBtn.on('click', function () {
            container.find('.edit-group').hide();
            container.find('.data-view').show();
            changeBtn.show();
            saveBtn.hide();
            cancelBtn.hide();
        });

        saveBtn.on('click', function () {
            saveClientProfile({
                route: saveBtn.data('route'),
                onSuccess: options.onSave
            });
        });
    }
    // === Заполняем select регионов ===
    initRegionSelect('#input-region', '#input-region-code');

    /** ОФОРМЛЕНИЕ ЗАКАЗА  */
    if (main.hasClass('order-page-create') || main.hasClass('order-page-create-parser') ) {
        //Переключение способов доставки
        let deliveryStorageDIV = $('.block-delivery>.delivery-storage');
        let deliveryLocalDIV = $('#delivery-address');
        let inputStorage = $('input[name=storage]');

        function readElements() {
            //Считываем все поля для отправки
            let data = {};
            $('input').each(function () {
                let name = $(this).attr('name');
                if ($(this).attr('type') === 'radio') {
                    if ($(this).prop('checked')) data[name] = $(this).val();
                } else {
                    data[name] = $(this).val();
                }
            });
            if (main.hasClass('order-page-create')) {
                data['order'] = 'cart'; //Стандартная корзина
            }
            if (main.hasClass('order-page-create-parser')) {
                data['order'] = 'parser'; //Корзина Парсер
            }
            return data;
        }

        function writeElements(state) {
            //Записываем полученный результат в элементы
            //Данные по доставке
            let spanDelivery = $('#delivery-address .data-view');
            let deliveryText = state.delivery.delivery_local || state.delivery.delivery_address || '';
            spanDelivery.html(deliveryText);
            if (state.delivery.storage !== null) {
                inputStorage.each(function () {
                    $(this).prop('checked', ($(this).val() == state.delivery.storage));
                });
            }

            //По счетам
            let invoiceBlock = $('#invoice-data');
            if (state.payment.is_invoice) {
                invoiceBlock.find('.address-delivery--info').html(state.payment.invoice);
                invoiceBlock.show();
            } else {
                invoiceBlock.hide();
            }
            if (state.payment.invoice === '') {
                invoiceBlock.find('#input-inn').parent().show();
                invoiceBlock.find('#input-inn-hidden').parent().hide();
            } else {
                invoiceBlock.find('#input-inn').parent().hide();
                invoiceBlock.find('#input-inn-hidden').parent().show();
            }

            //Общие данные
            //Доступность, Оплатить/Оформить, Стоимость доставки, Купон
            let buttonOrder = $('#button-to-order');
            buttonOrder.prop('disabled', !state.amount.enabled);
            buttonOrder.html(state.amount.caption);
            let orderDelivery = $('#order-full-delivery');
            orderDelivery.html(common.price_format(state.amount.delivery.cost));
            //let orderAmount = $('#order-amount-pay');
            //orderAmount.html(price_format(Number(orderAmount.data('base-cost'))))
            let spanFullname = $('#personal-order .fullname-block .data-view');
            let spanPhone = $('#personal-order .phone-block .data-view');
            spanFullname.html(state.delivery.fullname);
            spanPhone.html(state.phone);
        }

        function sendToBackend() {
            let data = readElements();
         /*   $.post('/order/checkorder', {data}, function (res) {
                //console.log(res);
                common.error(res);
                writeElements(res);
            })*/
        }

        //Навешиваем событие при изменении элементов //
        $('input[data-state=change]').on('change', function () {
            sendToBackend();
        });
        $('.input-to-hidden').on('click', function () {
            let from = $('#' + $(this).attr('from'));
            let to = $('#' + $(this).attr('to'));
            to.val(from.val());
            from.val('');
            from.parent().hide();
            to.parent().show();
            sendToBackend();
        })


        // === Переключение способа получения: показывать/скрывать адрес ===
        $('#input-is-pickup').on('change', function () {
            let isPickup = $(this).val() == 1;
            if (isPickup) {
                $('#delivery-address').hide();
            } else {
                $('#delivery-address').show();
            }
            sendToBackend();
        });

        // === Кнопки Изменить/Отмена/Сохранить ===
        initClientProfileEdit({ onSave: function () { sendToBackend(); } });

        //Ввод купона
        let inputCoupon = $('input[name=coupon]');
        inputCoupon.on('input', function () {
            let code = inputCoupon.val();
            let couponInfo = $('.coupon-info');
            let couponAmount = $('.coupon-amount');

            if (code.length > 2) {
                $.post('/order/coupon', {
                        code: code,
                        tz: -(new Date().getTimezoneOffset()),
                    }, function (data) {
                        if (data != 0) {
                            couponInfo.show();
                            couponAmount.html(common.price_format(data));
                        } else {
                            couponInfo.hide();
                            couponAmount.html('');
                        }
                    });
            } else {
                couponInfo.hide();
                couponAmount.html('');
            }
        });

    }

    /** СПИСОК ТОВАРОВ **/
    if (main.hasClass('products-page')) {
        const urlParams = new URLSearchParams(window.location.search);
        $('.tag-filter-products').on('click', function (e) {
            e.preventDefault();
            urlParams.set('tag_id', $(this).data('tag-id'));
            window.location.search = urlParams;
        });

        let filterOpen = $('.filter-open');
        let filterClose = $('.mobile-close');
        filterOpen.on('click', function () {
            $('.products-page-content>.filters').toggleClass('active');
        });
        filterClose.on('click', function () {
            $('.products-page-content>.filters').toggleClass('active');
        });

        let orderList = $('.order li');
        orderList.on('click', function () {
            urlParams.set('order', $(this).data('order'));
            window.location.search = urlParams;
        });
    }

    /** КАБИНЕТ **/
    if (main.hasClass('cabinet')) {
        // === Кнопки Изменить/Отмена/Сохранить ===
        initClientProfileEdit();

        // --- Email для входа ---
        let emailButton = $('#change-email');
        let emailGroup = $('#group-email');
        let emailData = $('#data-email');
        let emailInput = $('#input-email');
        let emailSave = $('#save-email');
        emailButton.on('click', function () {
            emailButton.hide();
            emailData.hide();
            emailGroup.show();
            emailInput.val(emailData.text());
        });
        emailSave.on('click', function () {
            emailButton.show();
            emailData.show();
            emailGroup.hide();
            let new_value = emailInput.val();
            emailData.text(new_value);
            $.post(emailSave.data('route'), {email: new_value}, function (data) {
                if (data === true) {
                    location.reload()
                }
            })
        });

        // --- Пароль ---
        let passwordButton = $('#change-password');
        let passwordGroup = $('#group-password');
        let passwordInput = $('#input-password');
        let passwordSave = $('#save-password');
        passwordButton.on('click', function () {
            passwordButton.hide();
            passwordGroup.show();
            passwordInput.val('');
        });
        passwordSave.on('click', function () {
            passwordButton.show();
            passwordGroup.hide();
            let new_value = passwordInput.val();
            $.post(passwordSave.data('route'), {password: new_value}, function (data) {
                if (data === true) {
                    $('#new-password').show();
                }
            })
        });

        //Подписки
        let subscriptionCheck = $('.subscription-check');
        subscriptionCheck.on('change', function(element) {
            $.post(element.target.dataset.route, {}, function (data) {
                common.error(data);
            })
        });

    }


    /** СТРАНИЦА ГЛАВНАЯ **/
    if (main.hasClass('home')) {
        let accordionItem = $('.accordion-heading');
        accordionItem.on('click', function () {
            $(this).parent().find('.accordion-text').toggleClass('active');
        });
    }

//tabs
    var tabNavs = document.querySelectorAll(".cert-nav-tab");
    var tabPanes = document.querySelectorAll(".cert-tab-item");

    for (var i = 0; i < tabNavs.length; i++) {

        tabNavs[i].addEventListener("click", function(e){
            e.preventDefault();
            var activeTabAttr = e.target.getAttribute("data-tab");

            for (var j = 0; j < tabNavs.length; j++) {
                var contentAttr = tabPanes[j].getAttribute("data-tab-content");

                if (activeTabAttr === contentAttr) {
                    tabNavs[j].classList.add("active");
                    tabPanes[j].classList.add("active");
                } else {
                    tabNavs[j].classList.remove("active");
                    tabPanes[j].classList.remove("active");
                }
            };
        });
    }
//tabs end


})();

