<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Nomanur\FilamentSeoPro\Traits\HasSeo;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasSeo;
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name', 'slug'];

    protected $fillable = ['name', 'slug', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
