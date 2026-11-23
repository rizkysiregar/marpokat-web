<?php

namespace App\Http\Controllers;

use App\Services\Console\ConsoleClient;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(private readonly ConsoleClient $console) {}

    public function show()
    {
        return view('app.account', ['sessions' => $this->console->sessions(), 'events' => $this->console->audit(30)]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $this->console->updateName($data['name']);

        return back()->with('status', 'Saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:1024'],
            'new_password' => ['required', 'string', 'max:128'],
        ]);
        $this->console->changePassword($data['current_password'], $data['new_password']);

        return back()->with('status', 'Your password is changed. Your other sessions were signed out.');
    }
}
