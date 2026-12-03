<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Use case admin: Memverifikasi pendaftaran akun (menerima / menolak).
 */
class RegistrationController extends Controller
{
    public function __construct(private NotificationService $notifier) {}

    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending');

        $users = User::buyers()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->search($request->q)
            ->withCount('orders')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = User::buyers()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.registrations.index', compact('users', 'counts', 'status'));
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isBuyer(), 404);

        $user->update([
            'status' => AccountStatus::Approved,
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);

        $this->notifier->toUser($user, 'Pendaftaran diterima', 'Akun Anda telah aktif. Selamat berbelanja produk UMKM!', route('products.index'), 'success');

        return back()->with('success', "Pendaftaran {$user->name} diterima.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isBuyer(), 404);

        if ($user->status !== AccountStatus::Pending) {
            return back()->with('error', "Pendaftaran {$user->name} sudah diverifikasi sebelumnya.");
        }

        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'alasan penolakan']);

        $user->update([
            'status' => AccountStatus::Rejected,
            'rejection_reason' => $data['reason'],
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);

        $this->notifier->toUser($user, 'Pendaftaran ditolak', "Alasan: {$data['reason']}", route('account.status'), 'danger');

        return back()->with('success', "Pendaftaran {$user->name} ditolak.");
    }

    /** Verifikasi beberapa pendaftaran sekaligus. */
    public function bulkApprove(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        $users = User::buyers()->whereIn('id', $ids)->where('status', '!=', AccountStatus::Approved)->get();

        foreach ($users as $user) {
            $user->update(['status' => AccountStatus::Approved, 'rejection_reason' => null, 'verified_at' => now(), 'verified_by' => $request->user()->id]);
            $this->notifier->toUser($user, 'Pendaftaran diterima', 'Akun Anda telah aktif. Selamat berbelanja produk UMKM!', route('products.index'), 'success');
        }

        return back()->with('success', "{$users->count()} pendaftaran berhasil diterima.");
    }
}
