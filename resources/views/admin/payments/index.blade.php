<x-layouts.admin title="Pembayaran">
    <x-page-header title="Verifikasi Pembayaran" description="Cocokkan bukti transfer dengan mutasi rekening sebelum menerima pembayaran." />

    <x-status-tabs route="admin.payments.index" :counts="$counts" :current="$status"
        :tabs="['pending' => 'Menunggu', 'approved' => 'Diterima', 'rejected' => 'Ditolak', 'all' => 'Semua']" />

    <form method="GET" class="relative mb-5 max-w-xs" data-no-loading>
        <input type="hidden" name="status" value="{{ $status }}">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode pesanan / nama…" class="input py-2 pl-9">
    </form>

    <div x-data="{ preview: null, pdf: false }">
        @if ($payments->isEmpty())
            <div class="card"><x-empty-state icon="wallet" title="Tidak ada pembayaran" description="{{ $status === 'pending' ? 'Semua pembayaran sudah diverifikasi.' : 'Belum ada data dengan status ini.' }}" /></div>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($payments as $payment)
                    @php $mismatch = $payment->amount !== $payment->order->total; @endphp
                    <article class="card flex flex-col overflow-hidden">
                        <button type="button" class="group relative block aspect-[4/3] overflow-hidden bg-stone-100"
                            @click="preview = '{{ $payment->proofUrl() }}'; pdf = {{ $payment->isProofPdf() ? 'true' : 'false' }}">
                            @if ($payment->isProofPdf())
                                <span class="flex size-full flex-col items-center justify-center gap-2 text-stone-400"><x-icon name="file" class="size-12" /> Dokumen PDF</span>
                            @else
                                <img src="{{ $payment->proofUrl() }}" alt="Bukti transfer" class="size-full object-cover object-top transition group-hover:scale-105">
                            @endif
                            <span class="absolute inset-0 flex items-center justify-center bg-ink/0 text-white opacity-0 transition group-hover:bg-ink/40 group-hover:opacity-100">
                                <span class="flex items-center gap-2 rounded-full bg-black/50 px-4 py-2 text-sm font-semibold backdrop-blur"><x-icon name="eye" class="size-4" /> Perbesar</span>
                            </span>
                            <x-status-badge :status="$payment->status" class="absolute top-3 left-3 bg-white! shadow" />
                        </button>

                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-bold hover:text-brand-700">{{ $payment->order->code }}</a>
                                    <p class="text-xs text-stone-500">{{ $payment->user->name }} · {{ $payment->created_at->diffForHumans() }}</p>
                                </div>
                            </div>

                            <dl class="mt-4 space-y-1.5 rounded-xl bg-stone-50 p-3 text-sm">
                                <div class="flex justify-between"><dt class="text-stone-500">Jumlah transfer</dt><dd class="font-bold {{ $mismatch ? 'text-amber-600' : '' }}">{{ rupiah($payment->amount) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-stone-500">Tagihan</dt><dd class="font-semibold">{{ rupiah($payment->order->total) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-stone-500">Bank tujuan</dt><dd>{{ $payment->bank_name }}</dd></div>
                                <div class="flex justify-between"><dt class="text-stone-500">Pengirim</dt><dd class="truncate pl-4">{{ $payment->account_name }}</dd></div>
                                <div class="flex justify-between"><dt class="text-stone-500">Tgl transfer</dt><dd>{{ $payment->transfer_date->translatedFormat('d M Y') }}</dd></div>
                            </dl>

                            @if ($mismatch)
                                <p class="mt-3 flex items-center gap-1.5 text-xs font-semibold text-amber-700"><x-icon name="alert" class="size-4" /> Nominal tidak sama dengan tagihan</p>
                            @endif
                            @if ($payment->rejection_reason)
                                <p class="mt-3 text-xs text-rose-600">Alasan ditolak: {{ $payment->rejection_reason }}</p>
                            @endif
                            @if ($payment->verifier)
                                <p class="mt-3 text-xs text-stone-400">Diverifikasi oleh {{ $payment->verifier->name }}, {{ $payment->verified_at?->diffForHumans() }}</p>
                            @endif

                            @if ($payment->status === \App\Enums\PaymentStatus::Pending)
                                <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
                                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" data-reject data-reject-title="Tolak bukti pembayaran {{ $payment->order->code }}?">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-danger-soft w-full"><x-icon name="x" class="size-4" /> Tolak</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" data-confirm="Pastikan dana {{ rupiah($payment->amount) }} sudah masuk ke rekening {{ $payment->bank_name }}." data-confirm-title="Terima pembayaran?" data-confirm-button="Terima">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-success w-full"><x-icon name="check" class="size-4" /> Terima</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $payments->links() }}</div>
        @endif

        {{-- Modal pratinjau bukti --}}
        <div x-show="preview" x-cloak x-transition.opacity @keydown.escape.window="preview = null" class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/80 p-4 backdrop-blur-sm" @click.self="preview = null">
            <button @click="preview = null" class="absolute top-4 right-4 flex size-10 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Tutup"><x-icon name="x" /></button>
            <template x-if="preview && !pdf"><img :src="preview" class="max-h-[90vh] max-w-full rounded-2xl shadow-2xl" alt="Bukti transfer"></template>
            <template x-if="preview && pdf"><iframe :src="preview" class="h-[90vh] w-full max-w-3xl rounded-2xl bg-white"></iframe></template>
        </div>
    </div>
</x-layouts.admin>
