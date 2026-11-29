<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use Illuminate\Database\Eloquent\Model;

class LegalPage extends Model
{
    use FlushesPageCache;

    protected $fillable = ['slug', 'title', 'body_html', 'meta_description'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
