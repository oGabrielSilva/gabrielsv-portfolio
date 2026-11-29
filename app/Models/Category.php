<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use FlushesPageCache;
    use HasFactory;

    protected $fillable = ['slug', 'name', 'description'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    protected static function booted(): void
    {
        $invalidate = function (): void {
            Cache::forget('site.stats.top_categories.5');
        };
        static::saved($invalidate);
        static::deleted($invalidate);
    }
}
