<?php
declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use App\Modules\Accounting\Entity\Currency;
use App\Modules\Base\Traits\ImageField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $currency_id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string $url
 * @property array $meta
 * @property string $country
 * @property string $color
 * @property string $tag_line
 * @property int $sort
 * @property int $discount
 * @property Product[] $products
 * @property string $parser_class ... класс Парсер товаров
 * @property Currency $currency
 */
class Brand extends Model
{
    use ImageField;

    private array $sameAs = [];
    protected $fillable = [
        'name',
        'slug',
        'description',
        'url',
        'meta',
        'country',
        'tag_line',
        'sort',
        'color',
        'discount',
    ];


    protected $casts = [
        'meta' => 'array',
        'discount' => 'integer',
    ];

    public $timestamps = false;

    public static function register($name, $description = '', $url = ''): self
    {
        return static::create([
            'name' => $name,
            'description' => $description,
            'url' => $url,
        ]);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id', 'id');
    }

    public function products(): HasMany
    {
       return $this->hasMany(Product::class, 'brand_id', 'id');
    }

}
