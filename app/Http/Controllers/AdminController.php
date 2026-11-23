<?php

namespace App\Http\Controllers;

use App\Services\Console\ConsoleClient;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(private readonly ConsoleClient $console) {}

    public function index(Request $request)
    {
        $cursor = $request->query('cursor');
        $accounts = $this->console->adminAccounts(is_string($cursor) && $cursor !== '' ? $cursor : null);

        return view('admin.index', [
            'stats' => $this->console->adminStats(),
            'accounts' => $accounts['accounts'] ?? [],
            'next' => $accounts['next_cursor'] ?? null,
            'projects' => $this->console->adminProjects(),
        ]);
    }

    public function disableAccount(Request $request, string $id)
    {
        $this->console->adminSetAccountDisabled($id, $request->boolean('disabled'));

        return back()->with('status', 'Done.');
    }

    public function disableProject(Request $request, string $id)
    {
        $this->console->adminSetProjectDisabled($id, $request->boolean('disabled'));

        return back()->with('status', 'Done.');
    }
}
