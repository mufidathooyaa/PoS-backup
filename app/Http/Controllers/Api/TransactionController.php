<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\StockMovement;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\TaxRule;
use App\Models\DiscountRule;
use App\Models\Shift;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TransactionController extends Controller
{
    #[OA\Post(
        path: "/transactions",
        summary: "store endpoint",
        tags: ["Transaction"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["idempotency_key", "items", "items.*.product_id", "items.*.jumlah", "payment_method_id", "jumlah_dibayar"], properties: [

                        new OA\Property(property: "idempotency_key", type: "string"),

                        new OA\Property(property: "items", type: "string"),

                        new OA\Property(property: "items.*.product_id", type: "string"),

                        new OA\Property(property: "items.*.jumlah", type: "number"),

                        new OA\Property(property: "items.*.price_override_token", type: "string"),

                        new OA\Property(property: "items.*.discount_rule_id", type: "number"),

                        new OA\Property(property: "tax_rule_id", type: "number"),

                        new OA\Property(property: "discount_rule_id", type: "number"),

                        new OA\Property(property: "payment_method_id", type: "number"),

                        new OA\Property(property: "jumlah_dibayar", type: "number")

                    ]

                )

            ),

            responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'idempotency_key'              => 'required|string',
            'items'                        => 'required|array|min:1',
            'items.*.product_id'           => 'required|uuid|exists:products,id',
            'items.*.jumlah'              => 'required|integer|min:1',
            'items.*.price_override_token' => 'nullable|string',
            'items.*.discount_rule_id'     => 'nullable|integer|exists:discount_rules,id', // POSFR-04: diskon per item
            'tax_rule_id'                  => 'nullable|integer|exists:tax_rules,id',
            'discount_rule_id'             => 'nullable|integer|exists:discount_rules,id',
            'payment_method_id'            => 'required|integer|exists:payment_methods,id',
            'jumlah_dibayar'              => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        // 1. Idempotency check — kalau key ini sudah pernah diproses, kembalikan hasil lama, jangan insert lagi
        $existing = Transaction::where('idempotency_key', $request->idempotency_key)->first();
        if ($existing) {
            return response()->json([
                'message' => 'Transaksi ini sudah pernah diproses sebelumnya',
                'transaction' => $existing->load('items', 'payments.paymentMethod', 'cashier', 'outlet'),
            ], 200);
        }

        // 2. Pastikan kasir punya shift OPEN
        $shift = Shift::where('user_id', $user->id)->where('status', 'OPEN')->first();
        if (! $shift) {
            return response()->json(['message' => 'Anda harus membuka shift terlebih dahulu sebelum bertransaksi'], 422);
        }

        try {
            $transaction = DB::transaction(function () use ($request, $user, $shift) {

                // 3. Ambil aturan pajak/diskon (kalau ada) dan snapshot nilainya SEKARANG
                $taxRule = $request->tax_rule_id ? TaxRule::find($request->tax_rule_id) : null;
                $discountRule = $request->discount_rule_id ? DiscountRule::find($request->discount_rule_id) : null;

                // 4. Hitung subtotal dari item, sambil kunci baris produk (lockForUpdate mencegah race condition)
                $subtotal = 0;
                $itemsData = [];

                foreach ($request->items as $item) {
                    $product = Product::lockForUpdate()->find($item['product_id']);

                    if (! $product || ! $product->is_active) {
                        throw new \Exception("Produk dengan ID {$item['product_id']} tidak ditemukan atau tidak aktif.");
                    }

                    // Validasi stok cukup — hanya untuk produk yang memang dilacak stoknya
                    if ($product->track_stock) {
                        $inventory = Inventory::where('product_id', $product->id)
                            ->where('outlet_id', $user->outlet_id)
                            ->lockForUpdate()
                            ->first();

                        if (! $inventory) {
                            throw new \Exception("Stok untuk produk '{$product->nama}' belum terdaftar di outlet ini");
                        }

                        if ($inventory->stok_saat_ini < $item['jumlah']) {
                            throw new \Exception("Stok untuk produk '{$product->nama}' tidak mencukupi. Tersedia: {$inventory->stok_saat_ini}, Dibutuhkan: {$item['jumlah']}");
                        }
                    }

                    $hargaSatuan = $product->harga;
                    $overrideInfo = null;

                    if (! empty($item['price_override_token'])) {
                        $cacheKey = "price_override:{$item['price_override_token']}";
                        $override = \Illuminate\Support\Facades\Cache::get($cacheKey);

                        if (! $override) {
                            throw new \Exception("Otorisasi perubahan harga untuk '{$product->nama}' sudah kedaluwarsa, ulangi otorisasi");
                        }
                        if ($override['product_id'] !== $product->id) {
                            throw new \Exception("Otorisasi harga tidak cocok dengan produk '{$product->nama}'");
                        }

                        $hargaSatuan = $override['harga_baru'];
                        $overrideInfo = [
                            'alasan'              => $override['alasan'],
                            'approved_by_user_id' => $override['user_id'],
                        ];

                        \Illuminate\Support\Facades\Cache::forget($cacheKey); // token sekali pakai
                    }

                    // POSFR-04: Hitung diskon per item dari discount_rule yang dipilih
                    $itemDiscountRule = ! empty($item['discount_rule_id'])
                        ? DiscountRule::find($item['discount_rule_id'])
                        : null;
                        
                    // Jika tidak ada diskon manual, cari diskon otomatis berdasarkan produk dan qty (tiering/bogo)
                    if (! $itemDiscountRule) {
                        $itemDiscountRule = DiscountRule::where('is_active', true)
                            ->where('product_id', $product->id)
                            ->whereIn('kategori', ['tiering', 'bogo'])
                            ->where('min_qty', '<=', $item['jumlah'])
                            ->where(function ($q) use ($item) {
                                $q->whereNull('max_qty')
                                  ->orWhere('max_qty', '>=', $item['jumlah']);
                            })
                            ->orderByDesc('min_qty')
                            ->first();
                            
                        // Jika tidak ada tiering, cari diskon item biasa
                        if (! $itemDiscountRule) {
                            $itemDiscountRule = DiscountRule::where('is_active', true)
                                ->where('product_id', $product->id)
                                ->where('kategori', 'item')
                                ->first();
                        }
                    }

                    $diskonItem = 0;
                    if ($itemDiscountRule && $itemDiscountRule->is_active) {
                        $qty = $item['jumlah'];
                        
                        if ($itemDiscountRule->kategori === 'item') {
                            $qtyDiskon = $itemDiscountRule->max_qty ? min($qty, $itemDiscountRule->max_qty) : $qty;
                            if ($itemDiscountRule->tipe === 'persentase') {
                                $diskonItem = ($hargaSatuan * $qtyDiskon) * ($itemDiscountRule->nilai / 100);
                            } else {
                                $diskonItem = $itemDiscountRule->nilai * $qtyDiskon;
                            }
                        } elseif ($itemDiscountRule->kategori === 'tiering') {
                            if ($itemDiscountRule->tipe === 'harga_baru') {
                                $diskonPerItem = max(0, $hargaSatuan - $itemDiscountRule->nilai);
                                $diskonItem = $diskonPerItem * $qty;
                            } elseif ($itemDiscountRule->tipe === 'persentase') {
                                $diskonItem = ($hargaSatuan * $qty) * ($itemDiscountRule->nilai / 100);
                            } else {
                                $diskonItem = $itemDiscountRule->nilai * $qty; 
                            }
                        } elseif ($itemDiscountRule->kategori === 'bogo') {
                            $bundleSize = $itemDiscountRule->min_qty + $itemDiscountRule->get_qty;
                            if ($bundleSize > 0) {
                                $jumlahBundle = floor($qty / $bundleSize);
                                $qtyDapatDiskon = $jumlahBundle * $itemDiscountRule->get_qty;
                                if ($itemDiscountRule->tipe === 'persentase') {
                                    $diskonItem = ($hargaSatuan * $qtyDapatDiskon) * ($itemDiscountRule->nilai / 100);
                                } else {
                                    $diskonItem = $itemDiscountRule->nilai * $qtyDapatDiskon;
                                }
                            }
                        } else {
                            $hargaKotor = $hargaSatuan * $qty;
                            $diskonItem = $itemDiscountRule->tipe === 'persentase'
                                ? $hargaKotor * ($itemDiscountRule->nilai / 100)
                                : min($itemDiscountRule->nilai, $hargaKotor);
                        }
                        
                        $diskonItem = min($diskonItem, $hargaSatuan * $qty);
                    }

                    $lineTotal = ($hargaSatuan * $item['jumlah']) - $diskonItem;
                    $subtotal += $lineTotal;

                    $itemsData[] = [
                        'product'          => $product,
                        'jumlah'          => $item['jumlah'],
                        'harga_satuan'     => $hargaSatuan,
                        'diskon_item'      => $diskonItem,
                        'item_discount_rule' => $itemDiscountRule,
                        'total_baris'      => $lineTotal,
                        'override_info'    => $overrideInfo,
                    ];
                }

                // 5. Hitung diskon & pajak di level transaksi
                $totalDiskon = 0;
                if ($discountRule) {
                    $totalDiskon = $discountRule->tipe === 'persentase'
                        ? $subtotal * ($discountRule->nilai / 100)
                        : $discountRule->nilai;
                }

                $dasarPajak = $subtotal - $totalDiskon;
                $totalPajak = $taxRule ? $dasarPajak * ($taxRule->persentase / 100) : 0;
                $totalSebelumBulat = $dasarPajak + $totalPajak;

                // Pembulatan HANYA berlaku untuk pembayaran Tunai (keterbatasan uang fisik di laci kasir).
                // Metode digital seperti QRIS memakai angka pas, tanpa pembulatan.
                $paymentMethod = PaymentMethod::find($request->payment_method_id);
                $isTunai = $paymentMethod && $paymentMethod->nama === 'Tunai';

                if ($isTunai) {
                    $grandTotal = round($totalSebelumBulat / 500) * 500;
                } else {
                    $grandTotal = round($totalSebelumBulat, 2); // tetap dibulatkan ke 2 desimal saja, hindari sisa recehan pecahan sen
                }
                $pembulatan = $grandTotal - $totalSebelumBulat;
                
                // 6. Validasi pembayaran cukup
                if ($request->jumlah_dibayar < $grandTotal) {
                    throw new \Exception('Jumlah pembayaran tidak mencukupi');
                }
                $kembalian = $request->jumlah_dibayar - $grandTotal;

                // 7. Generate nomor transaksi: TRX-{kode_outlet}-{tanggal}-{counter_harian}
                $outlet = $user->outlet;
                $tanggal = now()->format('Ymd');
                $countHariIni = Transaction::where('outlet_id', $outlet->id)
                    ->whereDate('timestamp', now()->toDateString())
                    ->lockForUpdate()
                    ->count();
                $nomorTransaksi = sprintf('TRX-%s-%s-%04d', $outlet->kode, $tanggal, $countHariIni + 1);

                // 8. Buat transaksi
                $transaction = Transaction::create([
                    'nomor_transaksi' => $nomorTransaksi,
                    'outlet_id' => $outlet->id,
                    'shift_id' => $shift->id,
                    'cashier_id' => $user->id,
                    'tax_rule_id' => $taxRule?->id,
                    'discount_rule_id' => $discountRule?->id,
                    'snapshot_persentase_pajak' => $taxRule?->persentase,
                    'snapshot_nilai_diskon' => $discountRule?->nilai,
                    'status' => 'completed',
                    'subtotal' => $subtotal,
                    'total_diskon' => $totalDiskon,
                    'total_pajak' => $totalPajak,
                    'pembulatan' => $pembulatan,
                    'grand_total' => $grandTotal,
                    'idempotency_key' => $request->idempotency_key,
                    'sync_status' => 'synced',
                    'timestamp' => now(),
                ]);

                // 9. Buat transaction_items + stock_movements + update inventory cache
                foreach ($itemsData as $data) {
                    $product = $data['product'];

                    $transactionItem = TransactionItem::create([
                        'transaction_id'              => $transaction->id,
                        'product_id'                  => $product->id,
                        'discount_rule_id'            => $data['item_discount_rule']?->id,
                        'snapshot_nama_produk'        => $product->nama,
                        'snapshot_nilai_diskon'       => $data['item_discount_rule']?->nilai,
                        'jumlah'                     => $data['jumlah'],
                        'harga_satuan'                => $data['harga_satuan'],
                        'diskon'                      => $data['diskon_item'],   // POSFR-04: diskon per item
                        'pajak'                       => 0,
                        'total_baris'                 => $data['total_baris'],   // sudah bersih dari diskon item
                        'alasan_override'             => $data['override_info']['alasan'] ?? null,
                        'override_approved_by_user_id' => $data['override_info']['approved_by_user_id'] ?? null,
                    ]);

                    if ($data['override_info']) {
                        AuditLogger::log(
                            $request,
                            'apply_price_override',
                            'transactions',
                            $transaction->id,
                            'success',
                            ['harga_normal' => $product->harga],
                            ['harga_dipakai' => $data['harga_satuan'], 'alasan' => $data['override_info']['alasan'], 'product_id' => $product->id, 'product_nama' => $product->nama, 'kasir_id' => $user->id],
                            $data['override_info']['approved_by_user_id'],
                        );
                    }

                    if ($product->track_stock) {
                        StockMovement::create([
                            'product_id' => $product->id,
                            'outlet_id' => $transaction->outlet_id,
                            'user_id' => $user->id,
                            'jenis_pergerakan' => 'penjualan',
                            'jumlah' => -$data['jumlah'], // negatif karena stok berkurang
                            'source_type' => 'transaction_items',
                            'source_id' => $transactionItem->id,
                            'timestamp' => now(),
                        ]);

                        // Update cache stok, kunci baris dulu supaya aman dari race condition
                        $inventory = Inventory::where('product_id', $product->id)
                            ->where('outlet_id', $transaction->outlet_id)
                            ->lockForUpdate()
                            ->first();

                        if ($inventory) {
                            $inventory->decrement('stok_saat_ini', $data['jumlah']);
                        }
                    }
                }

                // 10. Buat payment
                Payment::create([
                    'transaction_id' => $transaction->id,
                    'payment_method_id' => $request->payment_method_id,
                    'jumlah_dibayar' => $request->jumlah_dibayar,
                    'kembalian' => $kembalian,
                    'status' => 'completed',
                ]);

                return $transaction;
            });

            return response()->json([
                'message' => 'Transaksi berhasil',
                'transaction' => $transaction->load('items', 'payments.paymentMethod', 'cashier', 'outlet'),
            ], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[OA\Get(
        path: "/transactions",
        summary: "index endpoint",
        tags: ["Transaction"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Transaction::with('cashier')->orderByDesc('timestamp');

        if ($user->isManagerial()) {
            $query->where('outlet_id', \App\Services\OutletContext::resolve($request));
        } else {
            $query->where('cashier_id', $user->id);
        }

        if ($request->filled('search')) {
            $query->where('nomor_transaksi', 'like', "%{$request->search}%");
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('timestamp', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('timestamp', '<=', $request->tanggal_selesai);
        } elseif (! $request->filled('tanggal_mulai')) {
            $query->whereDate('timestamp', now()->toDateString()); // default: hari ini
        }

        return response()->json(['transactions' => $query->paginate(50)]);
    }

    #[OA\Get(
        path: "/transactions/{id}",
        summary: "show endpoint",
        tags: ["Transaction"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function show(string $id)
    {
        $transaction = Transaction::with(['items.overrideApprovedBy', 'payments.paymentMethod', 'cashier', 'outlet'])->find($id);

        if (! $transaction) {
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        // Untuk transaksi completed, hitung sisa yang masih bisa direfund per item
        if ($transaction->status === 'completed') {
            $transaction->items->each(function ($item) {
                $sudahDirefund = TransactionItem::where('original_item_id', $item->id)->sum('jumlah');
                $item->sudah_direfund = $sudahDirefund;
                $item->sisa_bisa_refund = $item->jumlah - $sudahDirefund;
            });
        }

        return response()->json(['transaction' => $transaction]);
    }

    #[OA\Post(
        path: "/transactions/hold",
        summary: "hold endpoint",
        tags: ["Transaction"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["items", "items.*.product_id", "items.*.jumlah"], properties: [

                        new OA\Property(property: "items", type: "string"),

                        new OA\Property(property: "items.*.product_id", type: "string"),

                        new OA\Property(property: "items.*.jumlah", type: "number")

                    ]

                )

            ),

            responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function hold(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $shift = Shift::where('user_id', $user->id)->where('status', 'OPEN')->first();
        if (! $shift) {
            return response()->json(['message' => 'Anda harus membuka shift terlebih dahulu'], 422);
        }

        $outlet = $user->outlet;
        $subtotal = 0;
        $itemsData = [];

        foreach ($request->items as $item) {
            $product = Product::where('outlet_id', $user->outlet_id)->find($item['product_id']);
            if (! $product || ! $product->is_active) {
                return response()->json(['message' => "Produk tidak ditemukan atau tidak aktif"], 422);
            }

            $lineTotal = $product->harga * $item['jumlah'];
            $subtotal += $lineTotal;

            $itemsData[] = [
                'product' => $product,
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $product->harga,
                'total_baris' => $lineTotal,
            ];
        }

        $tanggal = now()->format('Ymd');
        $countHariIni = Transaction::where('outlet_id', $outlet->id)
            ->whereDate('timestamp', now()->toDateString())
            ->count();
        $nomorTransaksi = sprintf('TRX-%s-%s-%04d', $outlet->kode, $tanggal, $countHariIni + 1);

        $transaction = Transaction::create([
            'nomor_transaksi' => $nomorTransaksi,
            'outlet_id' => $outlet->id,
            'shift_id' => $shift->id,
            'cashier_id' => $user->id,
            'status' => 'hold',
            'subtotal' => $subtotal,
            'total_diskon' => 0,
            'total_pajak' => 0,
            'grand_total' => $subtotal,
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'sync_status' => 'synced',
            'timestamp' => now(),
        ]);

        foreach ($itemsData as $data) {
            TransactionItem::create([
                'transaction_id' => $transaction->id,
                'product_id' => $data['product']->id,
                'snapshot_nama_produk' => $data['product']->nama,
                'jumlah' => $data['jumlah'],
                'harga_satuan' => $data['harga_satuan'],
                'diskon' => 0,
                'pajak' => 0,
                'total_baris' => $data['total_baris'],
            ]);
        }

        return response()->json([
            'message' => 'Keranjang berhasil ditahan',
            'transaction' => $transaction->load('items'),
        ], 201);
    }

    #[OA\Get(
        path: "/transactions/held",
        summary: "held endpoint",
        tags: ["Transaction"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function held(Request $request)
    {
        $user = $request->user();

        $held = Transaction::with('items')
            ->where('status', 'hold')
            ->where('cashier_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['held_transactions' => $held]);
    }

    public function cancelHold(Request $request, string $id)
    {
        $user = $request->user();

        $transaction = Transaction::with('items')->find($id);
        if (! $transaction) {
            return response()->json(['message' => 'Keranjang tidak ditemukan'], 404);
        }
        if ($transaction->status !== 'hold') {
            return response()->json(['message' => "Hanya keranjang berstatus 'hold' yang bisa dibatalkan lewat sini"], 422);
        }
        if ($transaction->cashier_id !== $user->id) {
            return response()->json(['message' => 'Anda tidak berwenang membatalkan keranjang ini'], 403);
        }

        // Aman langsung hard-delete: belum ada stok/uang yang bergerak sama sekali saat status masih hold
        $transaction->items()->delete();
        $transaction->delete();

        return response()->json(['message' => 'Keranjang tertahan berhasil dibatalkan']);
    }

    #[OA\Get(
        path: "/transactions/summary",
        summary: "summary endpoint",
        tags: ["Transaction"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function summary(Request $request)
    {
        $user = $request->user();

        $baseQuery = Transaction::query();
        if ($user->isManagerial()) {
            $baseQuery->where('outlet_id', \App\Services\OutletContext::resolve($request));
        } else {
            $baseQuery->where('cashier_id', $user->id);
        }
        $baseQuery->whereDate('timestamp', now()->toDateString());

        $completed = (clone $baseQuery)->where('status', 'completed');
        $refunded = (clone $baseQuery)->where('status', 'refunded');

        $totalTransaksiKotor = (float) (clone $completed)->sum('grand_total');
        $totalRefund = (float) (clone $refunded)->sum('grand_total');

        return response()->json([
            'total_transaksi' => (clone $completed)->count(),
            'nilai_transaksi' => $totalTransaksiKotor - $totalRefund, // <-- sekarang net setelah refund
            'jumlah_refund' => (clone $refunded)->count(),
            'total_refund' => $totalRefund,
        ]);
    }
}