<?php

namespace App\View\Components;

use App\Models\Post;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class BlogPostCard extends Component
{
    /**
     * @param  int  $headingLevel  2 numa lista que vem logo após o <h1>, 3 sob um <h2>.
     */
    public function __construct(public Post $post, public int $headingLevel = 3) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.blog-post-card');
    }
}
