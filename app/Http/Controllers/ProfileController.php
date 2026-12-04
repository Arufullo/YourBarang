<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile', [
            'user' => $user,
            'stats' => [
                'total_reports' => $user->reports()->count(),
                'lost_open' => $user->reports()->where('kind', Report::LOST)->whereIn('status', Report::OPEN)->count(),
                'found_open' => $user->reports()->where('kind', Report::FOUND)->whereIn('status', Report::OPEN)->count(),
                'completed_reports' => $user->reports()->where('status', Report::COMPLETED)->count(),
                'claims_submitted' => Claim::where('claimant_id', $user->id)->count(),
                'claims_received' => Claim::whereHas('foundReport', fn ($query) => $query->where('user_id', $user->id))->count(),
            ],
            'recentReports' => $user->reports()->with('area', 'category')->latest('id')->limit(5)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
        ]);

        $request->user()->update(['name' => $data['name']]);

        return to_route('profile.show')->with('notice', 'Nama profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Kata sandi maksimal 72 byte.']);
        }

        $request->user()->update(['password' => $data['password']]);

        return to_route('profile.show')->with('notice', 'Kata sandi berhasil diperbarui.');
    }
}
