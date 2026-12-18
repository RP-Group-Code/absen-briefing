<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UndianCategoryMode extends Model
{
    protected $primaryKey = 'kategori';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    public const LABELS = [
        'category' => 'Seluruh kategori sekaligus',
        'item' => 'Seluruh stok hadiah yang dipilih',
        'single' => 'Satu hadiah per undian',
    ];

    public static function key(?string $category): string
    {
        return Str::lower(Str::squish((string) $category));
    }

    public static function available(): bool
    {
        return Schema::hasTable((new self)->getTable());
    }

    public static function modeFor(?string $category, Collection $settings): string
    {
        $key = self::key($category);

        return $settings->get($key) ?? match ($key) {
            'doorprize', 'door prize', 'hadiah kecil', 'hadiah sedang' => 'category',
            'hadiah besar' => 'item',
            default => 'single',
        };
    }

    public static function categories(Collection $prizes): Collection
    {
        $settings = self::available() ? self::pluck('mode', 'kategori') : collect();

        return $prizes->groupBy(fn ($prize) => self::key($prize->kategori))
            ->forget('')
            ->sortKeys()
            ->map(function ($items, $key) use ($settings) {
                return [
                    'name' => Str::squish($items->sortBy('id')->first()->kategori),
                    'mode' => self::modeFor($key, $settings),
                    'stock' => $items->where('status', true)->sum('stock_sisa'),
                ];
            });
    }
}
