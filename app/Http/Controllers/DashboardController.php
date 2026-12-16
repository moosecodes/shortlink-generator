<?php

namespace App\Http\Controllers;

use App\Models\Shortlink;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $shortlinks = Shortlink::ownedBy($request->user())->latest()->get();

        return Inertia::render('DashboardPage', [
            'title' => 'Dashboard',
            'shortlinks' => $shortlinks,
        ]);
    }
}
