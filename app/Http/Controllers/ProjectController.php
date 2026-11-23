<?php

namespace App\Http\Controllers;

use App\Services\Console\ConsoleClient;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(private readonly ConsoleClient $console) {}

    public function index()
    {
        return view('app.projects', ['projects' => $this->console->projects()]);
    }

    public function create()
    {
        return view('app.project-new');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:63'],
        ]);
        $project = $this->console->createProject($data['name'], $data['slug'] ?? null);

        // the secret is shown once, on the next page, and is not kept anywhere after it
        return redirect()->route('projects.show', $project['id'])
            ->with('status', 'Project created. Copy the API secret below now: it is shown only once.')
            ->with('secret', ['value' => $project['api_secret'], 'created' => true]);
    }

    public function show(string $id)
    {
        $project = $this->console->project($id);
        $push = $this->console->push($id);

        return view('app.project', [
            'project' => $project,
            'push' => $push,
            'apiUrl' => rtrim((string) config('services.marpokat.api_url'), '/'),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $this->console->updateProject($id, [
            'name' => $data['name'],
            'client_can_create_dm' => $request->boolean('client_can_create_dm'),
            'client_can_create_group' => $request->boolean('client_can_create_group'),
        ]);

        return back()->with('status', 'Saved.');
    }

    public function rotate(Request $request, string $id)
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:1024']]);
        $secret = $this->console->rotateSecret($id, $data['password']);

        return redirect()->route('projects.show', $id)
            ->with('status', 'A new secret was made. Copy it below now: it is shown only once.')
            ->with('secret', ['value' => $secret, 'created' => false]);
    }

    public function setPush(Request $request, string $id)
    {
        $data = $request->validate([
            'service_account' => ['required', 'string', 'max:16384'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        $this->console->setPush($id, $data['service_account'], $data['password']);

        return back()->with('status', 'Push notifications are set up.');
    }

    public function removePush(Request $request, string $id)
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:1024']]);
        $this->console->removePush($id, $data['password']);

        return back()->with('status', 'Push credentials removed.');
    }

    public function disable(Request $request, string $id)
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:1024']]);
        $disabled = $request->boolean('disabled');
        $this->console->setProjectDisabled($id, $disabled, $data['password']);

        return back()->with('status', $disabled ? 'The project is switched off. Its apps stop working within 30 seconds.' : 'The project is switched on again.');
    }
}
