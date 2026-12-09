<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        $this->authorize('view', $client);

        $client->load(['alamat', 'user']);

        return view('client.profile', compact('client'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated()['password'],
        ]);

        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diubah.');
    }
}
