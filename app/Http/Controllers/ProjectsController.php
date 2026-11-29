<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Projects;
use Illuminate\View\View;

class ProjectsController extends Controller
{
    public function index(): View
    {
        return view('projects.index', ['projects' => Projects::all()]);
    }

    public function show(string $slug): View
    {
        $project = Projects::find($slug);
        abort_if($project === null, 404);

        $relatedPosts = empty($project['related_posts'])
            ? collect()
            : Post::published()->whereIn('slug', $project['related_posts'])->orderByDesc('published_at')->get(['slug', 'title', 'excerpt', 'published_at']);

        return view('projects.show', [
            'project' => $project,
            'links' => Projects::links($project),
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
