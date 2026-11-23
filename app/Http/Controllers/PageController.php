<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function landing()
    {
        return view('pages.landing');
    }

    public function terms()
    {
        return view('pages.terms');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function docs()
    {
        return view('pages.docs', ['apiUrl' => rtrim((string) config('services.marpokat.api_url'), '/')]);
    }
}
