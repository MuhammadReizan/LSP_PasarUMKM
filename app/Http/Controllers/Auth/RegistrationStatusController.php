<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Use case "Melihat status pendaftaran akun".
 * - Tamu dapat mengecek dengan email + nomor HP (tanpa login).
 * - Pembeli yang sudah login melihat halaman status akunnya.
 */
class RegistrationStatusController extends Controller
{
    public function check(Request $request): View
    {
        $result = null;

        if ($request->filled(['email', 'phone'])) {
            $request->validate([
                'email' => ['required', 'email'],
                'phone' => ['required', 'string'],
            ]);

            $phone = preg_replace('/\D/', '', $request->phone);
            $result = User::buyers()
                ->where('email', $request->email)
                ->get()
                ->first(fn (User $u) => preg_replace('/\D/', '', (string) $u->phone) === $phone);

            $result ??= false; // false = tidak ditemukan
        }

        return view('auth.check-status', compact('result'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('account.status', [
            'user' => $user,
            'steps' => [
                ['label' => 'Pendaftaran dikirim', 'done' => true, 'time' => $user->created_at],
                ['label' => 'Verifikasi admin', 'done' => $user->status !== AccountStatus::Pending, 'time' => $user->verified_at],
                ['label' => $user->status === AccountStatus::Rejected ? 'Pendaftaran ditolak' : 'Akun aktif', 'done' => $user->status !== AccountStatus::Pending, 'time' => $user->verified_at],
            ],
        ]);
    }

    /** Pembeli yang ditolak dapat memperbaiki data lalu mengajukan ulang. */
    public function resubmit(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->status === AccountStatus::Rejected, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'address' => ['required', 'string', 'max:500'],
        ], ['phone.regex' => 'Format nomor HP tidak valid.']);

        $user->update([...$data, 'status' => AccountStatus::Pending, 'rejection_reason' => null, 'verified_at' => null, 'verified_by' => null]);

        app(NotificationService::class)->toAdmins(
            'Pengajuan ulang pendaftaran',
            "{$user->name} memperbaiki data dan mengajukan ulang pendaftaran.",
            route('admin.registrations.index', ['status' => 'pending']),
        );

        return back()->with('success', 'Data diperbarui. Pendaftaran Anda diajukan ulang untuk diverifikasi.');
    }
}
