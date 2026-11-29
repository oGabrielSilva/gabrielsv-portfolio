<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use FlushesPageCache;
    use HasFactory;

    /** Tag com menos posts que isto é página fina: noindex e fora do sitemap. */
    public const MIN_POSTS_TO_INDEX = 2;

    protected $fillable = ['slug', 'name'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }
}
