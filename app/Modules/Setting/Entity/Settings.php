<?php
declare(strict_types=1);

namespace App\Modules\Setting\Entity;

use App\Modules\Setting\Repository\SettingRepository;

/**
 * Единая точка доступа ко всем настройкам приложения.
 *
 * Все настройки загружаются одним запросом через SettingRepository::all()
 * и кешируются. Магический доступ и методы вида getCommon() упразднены —
 * используйте публичные readonly-поля (например, $settings->image->thumbs).
 */
class Settings
{
    public readonly Common $common;
    public readonly Coupon $coupon;
    public readonly Parser $parser;
    public readonly Web $web;
    public readonly Mail $mail;
    public readonly Notification $notification;
    public readonly Image $image;

    public function __construct(?SettingRepository $repository = null)
    {
        $repository ??= new SettingRepository();

        $data = $repository->all();

        $this->common = $data['common'];
        $this->coupon = $data['coupon'];
        $this->parser = $data['parser'];
        $this->web = $data['web'];
        $this->mail = $data['mail'];
        $this->notification = $data['notification'];
        $this->image = $data['image'];
    }
}
