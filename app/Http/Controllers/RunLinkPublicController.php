<?php

namespace App\Http\Controllers;

use App\Enums\PacerStatus;
use App\Models\AppSettings;
use App\Models\Marketplace\MarketplaceProduct;
use App\Models\Pacer;
use App\Models\Program;
use App\Models\RunLinkDigitalOrder;
use App\Models\RunLinkDigitalProduct;
use App\Models\RunLinkLink;
use App\Models\RunLinkPage;
use App\Models\RunLinkReport;
use App\Models\RunLinkService;
use App\Models\RunLinkServiceOrder;
use App\Models\RunLinkServicePackage;
use App\Models\User;
use App\Services\RunLinkOrderService;
use App\Services\RunLinkServiceOrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class RunLinkPublicController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.is_production')
            ? config('midtrans.server_key')
            : (config('midtrans.server_key_sandbox') ?: config('midtrans.server_key'));
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    protected function resolveUser(string $username): User
    {
        $clean = ltrim(trim($username), '@');
        $user = User::with('city')->where('username', $clean)->first();
        if (! $user) {
            $user = User::with('city')->whereRaw('LOWER(username) = ?', [strtolower($clean)])->first();
        }
        abort_unless($user, 404, 'Halaman RunLink tidak ditemukan.');

        return $user;
    }

    public const PUBLIC_CACHE_TTL_SECONDS = 300;

    public static function cacheKeyFor(string $username): string
    {
        return 'runlink:page:v1:'.strtolower(ltrim(trim($username), '@'));
    }

    public static function forgetPublicCache(?string $username): void
    {
        if ($username) {
            Cache::forget(self::cacheKeyFor($username));
        }
    }

    public function show(Request $request, string $username)
    {
        $clean = ltrim(trim($username), '@');
        $cacheKey = self::cacheKeyFor($clean);

        $globalEnabled = Cache::remember('runlink:global_enabled', 300, function () {
            return (bool) AppSettings::get('runlink_global_enabled', true);
        });

        $payload = Cache::remember($cacheKey, self::PUBLIC_CACHE_TTL_SECONDS, function () use ($clean) {
            $user = $this->resolveUser($clean);
            $page = RunLinkPage::getOrCreateForUser($user);

            $links = RunLinkLink::where('user_id', $user->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $digitalProducts = RunLinkDigitalProduct::where('user_id', $user->id)
                ->where('is_active', true)
                ->where('moderation_status', 'approved')
                ->orderByDesc('is_featured')
                ->latest('id')
                ->limit(12)
                ->get();

            $services = RunLinkService::with('activePackages')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->where('moderation_status', 'approved')
                ->orderByDesc('is_featured')
                ->latest('id')
                ->limit(12)
                ->get();

            $marketplaceProducts = MarketplaceProduct::with('primaryImage')
                ->publicListing()
                ->where('user_id', $user->id)
                ->where(function ($q) {
                    $q->whereNull('is_sold')->orWhere('is_sold', false);
                })
                ->latest('id')
                ->limit(8)
                ->get();

            $coachPrograms = Program::where('coach_id', $user->id)
                ->where('is_published', true)
                ->where('is_active', true)
                ->latest('id')
                ->limit(6)
                ->get();

            $pacer = $user->is_pacer
                ? Pacer::with('activeRates')
                    ->where('user_id', $user->id)
                    ->where('status', PacerStatus::ACTIVE->value)
                    ->where('verified', true)
                    ->first()
                : null;

            return [
                'user' => $user,
                'page' => $page,
                'theme' => $page->resolvedTheme(),
                'sections' => $page->orderedSections(),
                'links' => $links,
                'services' => $services,
                'digitalProducts' => $digitalProducts,
                'marketplaceProducts' => $marketplaceProducts,
                'coachPrograms' => $coachPrograms,
                'pacer' => $pacer,
            ];
        });

        /** @var User $user */
        $user = $payload['user'];
        /** @var RunLinkPage $page */
        $page = $payload['page'];

        if ($user->username && $username !== $user->username) {
            return redirect()->route('runlink.show', $user->username, 301);
        }

        if (! $globalEnabled || ! $page->is_enabled || $page->admin_disabled) {
            return response()->view('runlink.unavailable', compact('user', 'page'), 404);
        }

        // Session-deduped view counter (cuts DB write contention & refresh spam)
        $viewSessionKey = 'rl_viewed_'.$page->id;
        $lastViewedAt = (int) $request->session()->get($viewSessionKey, 0);
        if (time() - $lastViewedAt >= 600) {
            RunLinkPage::whereKey($page->id)->increment('view_count');
            $request->session()->put($viewSessionKey, time());
        }

        // Re-apply time window filter in memory so scheduled links flip accurately
        $links = collect($payload['links'])->filter(fn (RunLinkLink $l) => $l->isLiveNow())->values();

        $response = response()->view('runlink.show', [
            'user' => $user,
            'page' => $page,
            'theme' => $payload['theme'],
            'sections' => $payload['sections'],
            'links' => $links,
            'services' => $payload['services'],
            'digitalProducts' => $payload['digitalProducts'],
            'marketplaceProducts' => $payload['marketplaceProducts'],
            'coachPrograms' => $payload['coachPrograms'],
            'pacer' => $payload['pacer'],
            'isPreview' => false,
        ]);

        if (! Auth::check()) {
            $response->headers->set('Cache-Control', 'public, max-age=60, stale-while-revalidate=300');
        } else {
            $response->headers->set('Cache-Control', 'private, no-cache');
        }

        return $response;
    }

    public function go(string $username, RunLinkLink $link)
    {
        $user = $this->resolveUser($username);
        if ((int) $link->user_id !== (int) $user->id || ! $link->isLiveNow()) {
            abort(404);
        }

        $page = RunLinkPage::getOrCreateForUser($user);
        if (! $page->isPubliclyVisible()) {
            abort(404);
        }

        $url = trim((string) $link->url);
        if (! preg_match('#^https?://#i', $url)) {
            abort(400, 'Tautan tidak valid.');
        }

        $link->increment('click_count');

        return redirect()->away($url);
    }

    public function product(string $username, string $slug)
    {
        $user = $this->resolveUser($username);
        $page = RunLinkPage::getOrCreateForUser($user);
        abort_unless($page->isPubliclyVisible(), 404);

        $product = RunLinkDigitalProduct::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $isOwner = Auth::check() && (int) Auth::id() === (int) $user->id;
        abort_unless($product->isPubliclyVisible() || $isOwner, 404);

        $existingOrder = Auth::check()
            ? RunLinkDigitalOrder::where('buyer_id', Auth::id())
                ->where('product_id', $product->id)
                ->whereIn('status', ['paid', 'completed'])
                ->latest('id')
                ->first()
            : null;

        $theme = $page->resolvedTheme();

        return view('runlink.product', compact('user', 'page', 'product', 'theme', 'existingOrder', 'isOwner'));
    }

    public function purchase(Request $request, string $username, string $slug, RunLinkOrderService $orderService)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('info', 'Silakan login untuk membeli atau mengunduh produk digital.');
        }

        $user = $this->resolveUser($username);
        $page = RunLinkPage::getOrCreateForUser($user);
        abort_unless($page->isPubliclyVisible(), 404);

        $product = RunLinkDigitalProduct::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        try {
            $order = $orderService->createOrder(Auth::user(), $product);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($order->canDownload()) {
            if ($product->isFree()) {
                return redirect()->route('runlink.orders.download', $order->id);
            }

            return redirect()->route('runlink.purchases')->with('success', 'Kamu sudah memiliki produk ini dan dapat langsung mengunduhnya.');
        }

        return redirect()->route('runlink.orders.pay', $order->id);
    }

    public function payOrder(RunLinkDigitalOrder $order)
    {
        if (! Auth::check() || (int) $order->buyer_id !== (int) Auth::id()) {
            abort(403);
        }

        $order->load(['product', 'seller', 'buyer']);
        if ($order->status !== 'pending') {
            return redirect()->route('runlink.purchases')->with('info', 'Status pesanan: '.$order->statusLabel());
        }

        if (! $order->snap_token) {
            try {
                $orderId = $order->invoice_number.'-'.time();
                $params = [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => (int) round((float) $order->amount),
                    ],
                    'customer_details' => [
                        'first_name' => $order->buyer->name ?? 'Runner',
                        'email' => $order->buyer->email ?? 'runner@ruanglari.com',
                        'phone' => $order->buyer->phone ?? null,
                    ],
                    'item_details' => [
                        [
                            'id' => 'rl_digital_'.$order->product_id,
                            'price' => (int) round((float) $order->amount),
                            'quantity' => 1,
                            'name' => Str::limit((string) ($order->product?->title ?? 'Produk Digital RunLink'), 50, ''),
                        ],
                    ],
                ];
                $snapToken = Snap::getSnapToken($params);
                $order->update([
                    'snap_token' => $snapToken,
                    'midtrans_order_id' => $orderId,
                ]);
            } catch (\Throwable $e) {
                session()->flash('error', 'Gagal terhubung ke gateway pembayaran: '.$e->getMessage());
            }
        }

        return view('runlink.pay', compact('order'));
    }

    public function webhook(Request $request, RunLinkOrderService $orderService, RunLinkServiceOrderService $serviceOrderService)
    {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return response()->json(['message' => 'Missing required fields'], 422);
        }

        $serverKey = config('midtrans.is_production')
            ? (string) config('midtrans.server_key')
            : (string) (config('midtrans.server_key_sandbox') ?: config('midtrans.server_key'));

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expected, $signatureKey)) {
            Log::warning('RunLink Webhook: Invalid signature', ['order_id' => $orderId]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $order = RunLinkDigitalOrder::where('midtrans_order_id', $orderId)->first();
        if (! $order) {
            $svcOrder = RunLinkServiceOrder::where('midtrans_order_id', $orderId)->first();
            if (! $svcOrder) {
                return response()->json(['message' => 'Order not found'], 404);
            }
            if (abs((float) $grossAmount - (float) $svcOrder->amount) > 1.0) {
                return response()->json(['message' => 'Amount mismatch'], 422);
            }
            if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
                if ($fraudStatus === 'challenge') {
                    return response()->json(['status' => 'challenge']);
                }
                $serviceOrderService->markPaidAndLockEscrow($svcOrder, [
                    'payment_type' => $payload['payment_type'] ?? null,
                    'transaction_id' => $payload['transaction_id'] ?? null,
                    'order_id' => $orderId,
                ]);
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
                if ($svcOrder->status === 'pending') {
                    $svcOrder->update(['status' => 'cancelled']);
                }
            }

            return response()->json(['status' => 'ok']);
        }

        if (abs((float) $grossAmount - (float) $order->amount) > 1.0) {
            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($fraudStatus === 'challenge') {
                return response()->json(['status' => 'challenge']);
            }
            $orderService->markPaidAndLockEscrow($order, [
                'payment_type' => $payload['payment_type'] ?? null,
                'transaction_id' => $payload['transaction_id'] ?? null,
                'order_id' => $orderId,
            ]);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
            if ($order->status === 'pending') {
                $order->update(['status' => 'cancelled']);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    public function download(RunLinkDigitalOrder $order)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $isAdmin = Auth::user()->isAdmin();
        if ((int) $order->buyer_id !== (int) Auth::id() && ! $isAdmin) {
            abort(403);
        }

        $order->load('product');
        $product = $order->product;
        abort_unless($product && $product->file_path, 404, 'File produk tidak ditemukan.');

        if (! $isAdmin && ! $order->canDownload()) {
            return redirect()->route('runlink.purchases')->with('error', 'Order belum lunas atau batas unduhan sudah tercapai. Hubungi admin bila perlu reset limit.');
        }

        if (! Storage::disk('local')->exists($product->file_path)) {
            return redirect()->route('runlink.purchases')->with('error', 'File belum tersedia di penyimpanan. Hubungi kreator atau admin.');
        }

        if (! $isAdmin) {
            $order->increment('download_count');
            $order->update(['last_downloaded_at' => now()]);
            $product->increment('download_count');
        }

        return Storage::disk('local')->download(
            $product->file_path,
            $product->file_original_name ?: basename($product->file_path),
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, no-cache',
            ]
        );
    }

    public function report(Request $request, string $username)
    {
        $user = $this->resolveUser($username);
        $page = RunLinkPage::getOrCreateForUser($user);

        $data = $request->validate([
            'reason' => ['required', 'in:'.implode(',', array_keys(RunLinkReport::REASONS))],
            'product_id' => ['nullable', 'integer', 'exists:runlink_digital_products,id'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        RunLinkReport::create([
            'runlink_page_id' => $page->id,
            'product_id' => $data['product_id'] ?? null,
            'reporter_id' => Auth::id(),
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'open',
        ]);

        return back()->with('success', 'Laporan berhasil dikirim ke tim moderasi RuangLari. Terima kasih sudah menjaga ekosistem lari tetap aman.');
    }

    public function service(string $username, string $slug)
    {
        $user = $this->resolveUser($username);
        $page = RunLinkPage::getOrCreateForUser($user);
        abort_unless($page->isPubliclyVisible(), 404);

        $service = RunLinkService::with('activePackages')
            ->where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $isOwner = Auth::check() && (int) Auth::id() === (int) $user->id;
        abort_unless($service->isPubliclyVisible() || $isOwner, 404);

        $theme = $page->resolvedTheme();

        return view('runlink.service', compact('user', 'page', 'service', 'theme', 'isOwner'));
    }

    public function orderService(Request $request, string $username, string $slug, RunLinkServiceOrderService $serviceOrderService)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('info', 'Silakan login untuk memesan layanan.');
        }

        $user = $this->resolveUser($username);
        $page = RunLinkPage::getOrCreateForUser($user);
        abort_unless($page->isPubliclyVisible(), 404);

        $service = RunLinkService::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:runlink_service_packages,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
            'fulfillment_mode' => ['nullable', 'in:drop_off,pickup_delivery,home_service,online'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $package = RunLinkServicePackage::findOrFail((int) $data['package_id']);

        try {
            $order = $serviceOrderService->createOrder(Auth::user(), $service, $package, $data);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($order->status === 'requested') {
            return redirect()->route('runlink.purchases')->with('success', 'Pengajuan jasa '.$order->invoice_number.' terkirim. Penyedia akan mengonfirmasi jadwal & harga sebelum kamu membayar.');
        }

        return redirect()->route('runlink.service-orders.pay', $order->id);
    }

    public function payServiceOrder(RunLinkServiceOrder $order)
    {
        if (! Auth::check() || (int) $order->buyer_id !== (int) Auth::id()) {
            abort(403);
        }

        $order->load(['service', 'seller', 'buyer']);
        if ($order->status !== 'pending') {
            return redirect()->route('runlink.purchases')->with('info', 'Status pesanan jasa: '.$order->statusLabel());
        }

        if (! $order->snap_token) {
            try {
                $orderId = $order->invoice_number.'-'.time();
                $params = [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => (int) round((float) $order->amount),
                    ],
                    'customer_details' => [
                        'first_name' => $order->buyer->name ?? 'Runner',
                        'email' => $order->buyer->email ?? 'runner@ruanglari.com',
                        'phone' => $order->buyer->phone ?? null,
                    ],
                    'item_details' => [
                        [
                            'id' => 'rl_svc_'.$order->service_id.'_'.($order->package_id ?: 0),
                            'price' => (int) round((float) $order->unit_price),
                            'quantity' => (int) $order->qty,
                            'name' => Str::limit($order->package_name_snapshot.' - '.$order->service_title_snapshot, 50, ''),
                        ],
                    ],
                ];
                $snapToken = Snap::getSnapToken($params);
                $order->update([
                    'snap_token' => $snapToken,
                    'midtrans_order_id' => $orderId,
                ]);
            } catch (\Throwable $e) {
                session()->flash('error', 'Gagal terhubung ke gateway pembayaran: '.$e->getMessage());
            }
        }

        return view('runlink.service-pay', compact('order'));
    }

    /**
     * @return array{type:string,identifier:string}
     */
    protected function resolveSubdomainTarget(string $subdomain): array
    {
        $clean = strtolower(trim($subdomain));
        abort_if(in_array($clean, RunLinkPage::DEFAULT_RESERVED_SUBDOMAINS, true), 404);

        $map = RunLinkPage::approvedSubdomainMap();
        abort_unless(isset($map[$clean]), 404, 'Subdomain belum aktif atau tidak ditemukan.');

        $target = $map[$clean];
        if (is_string($target)) {
            return ['type' => 'runlink', 'identifier' => $target];
        }

        return $target;
    }

    protected function resolveUsernameBySubdomain(string $subdomain): string
    {
        $target = $this->resolveSubdomainTarget($subdomain);
        abort_unless($target['type'] === 'runlink', 404);

        return $target['identifier'];
    }

    public function showSubdomain(Request $request, string $subdomain)
    {
        $target = $this->resolveSubdomainTarget($subdomain);
        if ($target['type'] === 'community') {
            return app(CommunityProfileController::class)->show($target['identifier']);
        }
        if ($target['type'] === 'event') {
            return app(PublicEventController::class)->show($target['identifier']);
        }

        return $this->show($request, $target['identifier']);
    }

    public function subdomainEventRegister(string $subdomain)
    {
        $target = $this->resolveSubdomainTarget($subdomain);
        abort_unless($target['type'] === 'event', 404);

        return app(EventRegistrationController::class)->show($target['identifier']);
    }

    public function subdomainEventAction(Request $request)
    {
        $subdomain = (string) $request->route('subdomain');
        $action = (string) ($request->route()?->defaults['action'] ?? '');
        $target = $this->resolveSubdomainTarget($subdomain);
        abort_unless($target['type'] === 'event', 404);
        $slug = $target['identifier'];

        return match ($action) {
            'register.show' => app(EventRegistrationController::class)->show($slug),
            'register.store' => app(EventRegistrationController::class)->store($request, $slug),
            'register.coupon' => app(EventRegistrationController::class)->applyCoupon($request),
            'register.quota' => app(EventRegistrationController::class)->checkQuota($request, $slug),
            'register.check-unique' => app(EventRegistrationController::class)->checkUnique($request, $slug),
            'payment.show' => app(EventRegistrationController::class)->payment(
                $slug,
                \App\Models\Transaction::findOrFail($request->route('transaction'))
            ),
            'payment.proof' => app(EventRegistrationController::class)->uploadProof(
                $request,
                $slug,
                \App\Models\Transaction::findOrFail($request->route('transaction'))
            ),
            'payment.continue' => app(EventPaymentRecoveryController::class)->show($slug),
            'participants' => app(PublicEventController::class)->getParticipants($request, $slug),
            'bib.show' => app(EventBibCheckController::class)->show($request, $slug, $request->route('bib')),
            'bib.lookup' => app(EventBibCheckController::class)->lookup($request, $slug),
            'waiting-room' => app(PublicEventController::class)->waitingRoomStatus($request, $slug),
            'support' => app(PublicEventController::class)->storeSupport($request, $slug),
            default => abort(404),
        };
    }

    public function subdomainCommunityJoin(Request $request, string $subdomain, string $slug)
    {
        $target = $this->resolveSubdomainTarget($subdomain);
        abort_unless($target['type'] === 'community', 404);

        return app(CommunityProfileController::class)->join($request, $target['identifier']);
    }

    public function subdomainGo(string $subdomain, RunLinkLink $link)
    {
        $username = $this->resolveUsernameBySubdomain($subdomain);

        return $this->go($username, $link);
    }

    public function subdomainProduct(string $subdomain, string $slug)
    {
        $username = $this->resolveUsernameBySubdomain($subdomain);

        return $this->product($username, $slug);
    }

    public function subdomainPurchase(Request $request, string $subdomain, string $slug, RunLinkOrderService $orderService)
    {
        $username = $this->resolveUsernameBySubdomain($subdomain);

        return $this->purchase($request, $username, $slug, $orderService);
    }

    public function subdomainService(string $subdomain, string $slug)
    {
        $username = $this->resolveUsernameBySubdomain($subdomain);

        return $this->service($username, $slug);
    }

    public function subdomainOrderService(Request $request, string $subdomain, string $slug, RunLinkServiceOrderService $serviceOrderService)
    {
        $username = $this->resolveUsernameBySubdomain($subdomain);

        return $this->orderService($request, $username, $slug, $serviceOrderService);
    }

    public function subdomainReport(Request $request, string $subdomain)
    {
        $username = $this->resolveUsernameBySubdomain($subdomain);

        return $this->report($request, $username);
    }
}
