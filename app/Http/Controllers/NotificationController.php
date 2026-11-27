<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SystemAlert;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    /** Tandai dibaca lalu arahkan ke tautan notifikasi. */
    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /**
     * Endpoint polling "real-time" (dipanggil frontend tiap 15 detik):
     * jumlah notifikasi belum dibaca, notifikasi terbaru, dan badge counter admin.
     */
    public function poll(Request $request, CartService $cart): JsonResponse
    {
        $user = $request->user();

        $payload = [
            'unread' => $user->unreadNotifications()->count(),
            'latest' => $user->notifications()->take(6)->get()->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? '',
                'message' => $n->data['message'] ?? '',
                'type' => $n->data['type'] ?? 'info',
                'url' => route('notifications.read', $n->id),
                'read' => $n->read_at !== null,
                'time' => $n->created_at->diffForHumans(),
            ]),
        ];

        if ($user->isAdmin()) {
            $payload['badges'] = [
                'registrations' => User::buyers()->where('status', AccountStatus::Pending)->count(),
                'orders' => Order::where('status', OrderStatus::Pending)->count(),
                'payments' => Payment::where('status', PaymentStatus::Pending)->count(),
                'alerts' => SystemAlert::unresolved()->count(),
            ];
        } else {
            $payload['cart'] = $cart->count();
        }

        return response()->json($payload);
    }
}
