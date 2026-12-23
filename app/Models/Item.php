<?php

namespace App\Models;

use App\Enums\FruitType;
use App\Enums\ItemCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An item definition. What players own is in InventoryItem. */
#[Fillable(['key', 'category', 'sort_order'])]
class Item extends Model
{
    protected function casts(): array
    {
        return ['category' => ItemCategory::class];
    }

    public static function forKey(string $key): self
    {
        return self::query()->where('key', $key)->firstOrFail();
    }

    public static function forFruit(FruitType $fruit): self
    {
        return self::forKey($fruit->itemKey());
    }

    public function name(): string
    {
        return __("items.{$this->key}.name");
    }

    public function description(): string
    {
        return __("items.{$this->key}.description");
    }

    /** Placeholder color until there are item images. */
    public function color(): string
    {
        if ($this->category === ItemCategory::Fruit) {
            return FruitType::from(substr($this->key, strlen('fruit_')))->color();
        }

        return '#adb5bd';
    }
}
