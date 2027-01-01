<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts', [
            'accounts' => User::select('id', 'name', 'email', 'role', 'active')->orderBy('name')->orderBy('id')->paginate(18),
        ]);
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $adminId = $request->user()->id;
        abort_if($adminId === $account->id, 403);

        $data = $request->validate(['active' => ['required', 'boolean']]);
        DB::transaction(function () use ($adminId, $account, $data): void {
            $accounts = User::whereKey([$adminId, $account->id])->orderBy('id')->lockForUpdate()->get();
            $admin = $accounts->find($adminId);
            abort_unless($admin?->active && $admin->isAdmin(), 403);
            $accounts->findOrFail($account->id)->forceFill($data)->save();
        }, 3);

        return back()->with('notice', 'Status akun diperbarui.');
    }
}
