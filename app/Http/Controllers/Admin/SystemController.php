<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemAlert;
use App\Services\SystemHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Monitoring resource aplikasi & daftar alert error sistem.
 */
class SystemController extends Controller
{
    public function index(Request $request, SystemHealthService $health): View
    {
        $checks = $health->checks();

        $alerts = SystemAlert::with('user')
            ->when($request->input('tampil', 'aktif') === 'aktif', fn ($q) => $q->unresolved())
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.system.index', [
            'checks' => $checks,
            'overall' => $health->overall($checks),
            'environment' => $health->environment(),
            'alerts' => $alerts,
        ]);
    }

    /** Data monitoring dalam JSON untuk auto-refresh widget tiap beberapa detik. */
    public function metrics(SystemHealthService $health): JsonResponse
    {
        $checks = $health->checks();

        return response()->json(['overall' => $health->overall($checks), 'checks' => $checks, 'time' => now()->format('H:i:s')]);
    }

    public function resolve(SystemAlert $alert): RedirectResponse
    {
        $alert->update(['resolved_at' => now()]);

        return back()->with('success', 'Alert ditandai sudah ditangani.');
    }

    public function resolveAll(): RedirectResponse
    {
        $count = SystemAlert::unresolved()->update(['resolved_at' => now()]);

        return back()->with('success', "{$count} alert ditandai sudah ditangani.");
    }

    /**
     * Untuk demonstrasi: memicu exception sungguhan agar asesor dapat melihat
     * alur alert notification (error dicatat → muncul di dashboard → halaman error ramah).
     */
    public function simulate(): never
    {
        throw new RuntimeException('Simulasi error: koneksi ke layanan ekspedisi gagal (demo alert notification).');
    }
}
