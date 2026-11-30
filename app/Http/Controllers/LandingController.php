<?php

namespace App\Http\Controllers;

use App\Models\FieldPost;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $fieldPosts = FieldPost::published()
            ->with('project')
            ->latest('activity_date')
            ->latest('id')
            ->take(3)
            ->get();

        return view('landing', compact('fieldPosts'));
    }
}
