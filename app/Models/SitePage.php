<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use Illuminate\Database\Eloquent\Model;

class SitePage extends Model
{
    use FlushesPageCache;

    protected $fillable = ['slug', 'title', 'subtitle', 'address', 'body_html', 'meta_description'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
