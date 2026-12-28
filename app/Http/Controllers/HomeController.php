<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    /**
     * Show the corporate NxtPerson landing page across all three business verticals.
     */
    public function index()
    {
        return view('home', [
            'currentLocale' => app()->getLocale(),
        ]);
    }
}
