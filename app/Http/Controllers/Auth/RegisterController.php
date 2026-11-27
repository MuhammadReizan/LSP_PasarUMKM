<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, NotificationService $notifier): RedirectResponse
    {
        $user = User::create([
            ...$request->safe()->only(['name', 'email', 'phone', 'address', 'password']),
            'role' => UserRole::Buyer,
            'status' => AccountStatus::Pending,
        ]);

        $notifier->toAdmins(
            'Pendaftaran akun baru',
            "{$user->name} ({$user->email}) mendaftar dan menunggu verifikasi.",
            route('admin.registrations.index', ['status' => 'pending']),
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.status')
            ->with('success', 'Pendaftaran berhasil! Akun Anda sedang diverifikasi oleh admin.');
    }
}
