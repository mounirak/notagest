<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Client::class);
        $q = $request->string('q')->toString();
        $type = $request->input('type');
        $status = $request->input('status');
        $clients = Client::query()->withCount('dossiers')
            ->when($q, fn ($query) => $query->where(fn ($query) => $query->where('nom', 'like', "%$q%")->orWhere('prenom', 'like', "%$q%")->orWhere('raison_sociale', 'like', "%$q%")->orWhere('cin', 'like', "%$q%")->orWhere('ice', 'like', "%$q%")))
            ->when(in_array($type, ['physique', 'morale'], true), fn ($query) => $query->where('type', $type))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('id')->paginate(25)->withQueryString();
        $selectedClient = $clients->firstWhere('id', (int) $request->input('selected')) ?? $clients->first();
        $selectedClient?->load('dossiers');

        return view('clients.index', compact('clients', 'selectedClient'));
    }

    public function create()
    {
        Gate::authorize('create', Client::class);

        return view('clients.form', ['client' => new Client]);
    }

    public function store(ClientRequest $request)
    {
        $data = $this->clean($request->validated());

        $client = DB::transaction(function () use ($data) {

            // 1. إنشاء User إلا كان email موجود
            $user = null;
            if (!empty($data['email'])) {
                $displayName = $data['type'] === 'morale'
                    ? $data['raison_sociale']
                    : trim(($data['prenom'] ?? '') . ' ' . ($data['nom'] ?? ''));

                $user = User::create([
                    'name'      => $displayName ?: 'Client',
                    'email'     => $data['email'],
                    'password'  => Hash::make(Str::random(16)), // كلمة سر مؤقتة
                    'locale'    => 'fr',
                    'is_active' => true,
                ]);
                $user->assignRole('client');
            }

            // 2. إنشاء Client مرتبط بـ User
            return Client::create(array_merge($data, [
                'user_id' => $user?->id,
            ]));
        });

        return redirect()
            ->route('clients.show', $client)
            ->with('success', __('clients_ui.saved'));
    }

    public function show(Client $client)
    {
        Gate::authorize('view', $client);
        $client->load('dossiers');

        return view('clients.show', compact('client'));
    }

    public function edit(Client $client)
    {
        Gate::authorize('update', $client);

        return view('clients.form', compact('client'));
    }

    public function update(ClientRequest $request, Client $client)
    {
        $client->update($this->clean($request->validated()));

        return redirect()->route('clients.show', $client)->with('success', __('clients_ui.saved'));
    }

    public function deactivate(Client $client)
    {
        Gate::authorize('update', $client);
        $client->update(['is_active' => false]);

        return back()->with('success', __('clients_ui.deactivated'));
    }

    public function destroy(Client $client)
    {
        Gate::authorize('delete', $client);
        DB::transaction(function () use ($client) {
            $client = Client::whereKey($client->id)->lockForUpdate()->firstOrFail();
            if ($client->dossiers()->exists()) {
                throw ValidationException::withMessages(['client' => __('clients_ui.client_has_dossiers')]);
            }

            $client->delete();
        });

        return redirect()->route('clients.index')->with('success', __('clients_ui.deleted'));
    }

    private function clean(array $data): array
    {
        foreach ($data['type'] === 'physique' ? ['raison_sociale', 'ice', 'representant'] : ['nom', 'prenom', 'cin'] as $field) {
            $data[$field] = null;
        }

        return $data;
    }
}
