<?php
declare(strict_types=1);

namespace App\Modules\Setting\Repository;

use App\Modules\Setting\Entity\Common;
use App\Modules\Setting\Entity\Coupon;
use App\Modules\Setting\Entity\Image;
use App\Modules\Setting\Entity\Mail;
use App\Modules\Setting\Entity\Notification;
use App\Modules\Setting\Entity\Parser;
use App\Modules\Setting\Entity\Setting;
use App\Modules\Setting\Entity\Web;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingRepository
{
    /**
     * Сопоставление slug -> класс сущности и метод создания записи, если её еще нет в БД.
     */
    private const array MAP = [
        'common' => [Common::class, 'createCommon'],
        'coupon' => [Coupon::class, 'createCoupon'],
        'parser' => [Parser::class, 'createParser'],
        'web' => [Web::class, 'createWeb'],
        'mail' => [Mail::class, 'createMail'],
        'notification' => [Notification::class, 'createNotification'],
        'image' => [Image::class, 'createImage'],
    ];

    public function getIndex(Request $request): Arrayable
    {
        return Setting::orderBy('name')
            ->paginate($request->input('size', 20))
            ->withQueryString()
            ->through(fn(Setting $setting) => [
                'id' => $setting->id,
                'name' => $setting->name,
                'slug' => $setting->slug,
                'class' => $setting->class,
                'description' => $setting->description,
            ]);
    }

    /**
     * Загружает все настройки одним запросом и кеширует их.
     * Кеш инвалидируется моделью Setting при любом сохранении/удалении.
     *
     * @return array<string, Common|Coupon|Parser|Web|Mail|Notification|Image>
     */
    public function all(): array
    {
        return Cache::rememberForever(Setting::CACHE_KEY, function (): array {
            $existing = Setting::query()->get()->keyBy('slug');

            $result = [];
            foreach (self::MAP as $slug => [$class, $createMethod]) {
                $setting = $existing->get($slug);
                if ($setting === null) {
                    $setting = $this->{$createMethod}();
                }
                $result[$slug] = $class::create($setting->getData());
            }

            return $result;
        });
    }

    private function createCommon(): Setting
    {
        $setting = Setting::register(
            'Общие настройки',
            'common',
            'Общие настройки торговой компании, товарный учет, время резерва товара и т.п.');

        $setting->data = new Common([]);
        $setting->save();
        return $setting;
    }

    private function createCoupon(): Setting
    {
        $setting = Setting::register(
            'Скидочные купоны',
            'coupon',
            'Настройка скидочных купонов - время действия, минимальная сумма, подарочные супоны и др.',
        );
        $setting->data = new Coupon([]);
        $setting->save();
        return $setting;
    }

    private function createParser(): Setting
    {
        $setting = Setting::register(
            'Настройки парсера',
            'parser',
            'Стоимость доставки, прокси данные для парсера, коэффициент доставки и др.',
        );
        $setting->data = new Parser([]);
        $setting->save();
        return $setting;
    }

    private function createWeb(): Setting
    {
        $setting = Setting::register(
            'Настройки сайта',
            'web',
            'Общие настройки главных цветов, подвала и шапки сайта, логотип, отображения товаров и др.',
        );
        $setting->data = new Web([]);
        $setting->save();
        return $setting;
    }

    private function createMail(): Setting
    {
        $setting = Setting::register(
            'Настройки почты',
            'mail',
            'Настройка входящей почты - почтовые ящики (+пароли), с которых необходимо собирать почту, Настройки исходящей и системной почты',
        );
        $setting->data = new Mail([]);
        $setting->save();
        return $setting;
    }

    private function createNotification(): Setting
    {
        $setting = Setting::register(
            'Настройки уведомлений',
            'notification',
            'API доступы и ключи к мессенджерам, настройки уведомлений'
        );
        $setting->data = new Notification([]);
        $setting->save();
        return $setting;
    }

    private function createImage(): Setting
    {
        $setting = Setting::register(
            'Изображения на сайте',
            'image',
            'Водяной знак, обрезка и масштабирование изображений товара'
        );
        $setting->data = new Image([]);
        $setting->save();
        $setting->refresh();
        return $setting;
    }
}
