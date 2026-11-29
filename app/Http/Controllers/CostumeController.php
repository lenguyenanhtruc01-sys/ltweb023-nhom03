<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class CostumeController extends Controller
{
    public function index(): View
    {
        return view('costumes.index', ['costumes' => config('costumes')]);
    }

    public function show(string $slug): View
    {
        $costumes = config('costumes');
        $costume = $costumes[$slug] ?? null;

        abort_if($costume === null, 404);

        unset($costumes[$slug]);
        $related = array_filter($costumes, fn (array $item) => $item['category'] === $costume['category']);

        return view('costumes.show', compact('costume', 'related'));
    }
}
