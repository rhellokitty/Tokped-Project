<?php

namespace App\Repositories;

use App\interfaces\ShippingRepositoryInterface;
use App\Interfaces\TransactionDetailRepositoryInterface;
use App\interfaces\TransactionRepositoryInterface;
use App\Models\Buyer;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreBalance;
use App\Models\StoreBalanceHistory;
use App\Models\Transaction;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionRepository implements TransactionRepositoryInterface
{
    private ShippingRepositoryInterface $shippingRepository;

    private TransactionDetailRepositoryInterface $transactionDetailRepository;

    public function __construct(
        ShippingRepositoryInterface $shippingRepository,
        TransactionDetailRepositoryInterface $transactionDetailRepository
    ) {
        $this->shippingRepository = $shippingRepository;
        $this->transactionDetailRepository = $transactionDetailRepository;
    }

    private function transactionRelations(): array
    {
        return [
            'buyer.user.roles',
            'store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user.roles'),
            'transactionDetails.product.productImages',
            'transactionDetails.product.productCategory' => fn ($q) => $q->withCount(['products', 'childerns']),
            'productReviews.transaction.buyer.user.roles',
        ];
    }

    public function getAll(
        ?string $search,
        ?int $limit,
        bool $execute
    ) {
        $query = Transaction::where(function ($query) use ($search) {
            if ($search) {
                $query->search($search);
            }
        })->with($this->transactionRelations())->latest();

        $authUser = auth('sanctum')->user();
        if ($authUser?->hasRole('store')) {
            $query->where('store_id', $authUser->store?->id ?? '00000000-0000-0000-0000-000000000000');
        } elseif ($authUser?->hasRole('buyer')) {
            $query->where('buyer_id', $authUser->buyers?->id ?? '00000000-0000-0000-0000-000000000000');
        }

        if ($limit) {
            $query->take($limit);
        }

        if ($execute) {
            return $query->get();
        }

        return $query;
    }

    public function getAllPaginated(
        ?string $search,
        ?int $rowPerPage
    ) {
        $query = $this->getAll(
            $search,
            null,
            false
        );

        return $query->paginate($rowPerPage);
    }

    public function getById(string $id)
    {
        return Transaction::where('id', $id)->with($this->transactionRelations())->first();
    }

    public function getByCode(string $code)
    {
        return Transaction::where('code', $code)->with($this->transactionRelations())->first();
    }

    public function create(array $data)
    {
        DB::beginTransaction();
        try {
            $buyer = Buyer::with('user')->find($data['buyer_id']);
            if (!$buyer || !$buyer->user) {
                throw new Exception('Data pembeli atau akun user tidak ditemukan');
            }

            $store = Store::find($data['store_id']);
            if (!$store || empty($store->address_id)) {
                throw new Exception('Toko atau alamat asal toko tidak ditemukan');
            }

            $transaction = new Transaction();
            $transaction->code = 'BLUE-' . strtoupper(Str::random(8));
            $transaction->buyer_id = $data['buyer_id'];
            $transaction->store_id = $data['store_id'];
            $transaction->address = $data['address'];
            $transaction->address_id = (string) $data['address_id'];
            $transaction->city = $data['city'];
            $transaction->postal_code = $data['postal_code'];
            $transaction->shipping = $data['shipping'];
            $transaction->shipping_type = $data['shipping_type'];
            $transaction->shipping_cost = 0;
            $transaction->tax = 0;
            $transaction->grand_total = 0;
            $transaction->payment_status = 'unpaid';
            $transaction->delivery_status = 'pending';
            $transaction->save();

            $transactionDetails = [];

            foreach ($data['products'] as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);
                if (!$product) {
                    throw new Exception('Produk tidak ditemukan');
                }

                if ($product->store_id !== $store->id) {
                    throw new Exception("Produk {$product->name} bukan milik toko yang dipilih");
                }

                if ($product->stock < $item['qty']) {
                    throw new Exception("Stok produk {$product->name} tidak mencukupi");
                }

                $product->decrement('stock', $item['qty']);

                $transactionDetails[] = $this->transactionDetailRepository->create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                ]);
            }

            $subtotal = array_reduce($transactionDetails, function ($carry, $item) {
                return $carry + (float) $item->subtotal;
            }, 0.0);

            $weight = $this->getTotalWeight($transactionDetails);

            $calculation = $this->calculateShippingAndTax($store, $data, $subtotal, $weight);

            $transaction->shipping_cost = $calculation['shipping_cost'];
            $transaction->tax = $calculation['tax'];
            $transaction->grand_total = $calculation['grand_total'];

            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production');
            \Midtrans\Config::$isSanitized = (bool) config('midtrans.is_sanitized');
            \Midtrans\Config::$is3ds = (bool) config('midtrans.is_3ds');

            $params = [
                'transaction_details' => [
                    'order_id' => $transaction->code,
                    'gross_amount' => (int) round($transaction->grand_total),
                ],
                'customer_details' => [
                    'first_name' => $buyer->user->name,
                    'email' => $buyer->user->email,
                ],
            ];

            $snapToken = \Midtrans\Snap::getSnapToken($params);

            $transaction->snap_token = $snapToken;
            $transaction->save();

            DB::commit();

            return $transaction->load($this->transactionRelations());
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function updateStatus(string $id, array $data)
    {
        DB::beginTransaction();

        try {
            $transaction = Transaction::find($id);

            if (!$transaction) {
                throw new Exception('Data transaksi tidak ditemukan');
            }

            if (isset($data['tracking_number'])) {
                $transaction->tracking_number = $data['tracking_number'];
            }

            if (isset($data['delivery_proof'])) {
                $transaction->delivery_proof = $data['delivery_proof']->store('assets/transaction', 'public');
            }

            $transaction->delivery_status = $data['delivery_status'];
            $transaction->save();

            DB::commit();

            return $transaction->load($this->transactionRelations());
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function handleMidtransCallback(array $data)
    {
        $serverKey = config('midtrans.server_key');
        $expectedSignature = hash(
            'sha512',
            ($data['order_id'] ?? '') .
            ($data['status_code'] ?? '') .
            ($data['gross_amount'] ?? '') .
            $serverKey
        );

        if (empty($data['signature_key']) || !hash_equals($expectedSignature, (string) $data['signature_key'])) {
            throw new Exception('Invalid Midtrans signature', 403);
        }

        DB::beginTransaction();

        try {
            $transaction = Transaction::where('code', $data['order_id'])
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new Exception('Data transaksi tidak ditemukan', 404);
            }

            $transactionStatus = $data['transaction_status'];
            $fraudStatus = $data['fraud_status'] ?? null;

            $isSettled = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');

            if ($isSettled && $transaction->payment_status !== 'paid') {
                $transaction->payment_status = 'paid';
                $transaction->save();

                $storeBalance = StoreBalance::where('store_id', $transaction->store_id)
                    ->lockForUpdate()
                    ->first();

                if (!$storeBalance) {
                    $storeBalance = StoreBalance::create([
                        'store_id' => $transaction->store_id,
                        'balance' => 0,
                    ]);
                }

                $incomeAmount = bcsub(
                    (string) $transaction->grand_total,
                    (string) $transaction->shipping_cost,
                    2
                );

                if (bccomp($incomeAmount, '0.00', 2) > 0) {
                    $storeBalance->balance = bcadd((string) $storeBalance->balance, $incomeAmount, 2);
                    $storeBalance->save();

                    StoreBalanceHistory::create([
                        'store_balance_id' => $storeBalance->id,
                        'type' => 'income',
                        'reference_id' => $transaction->id,
                        'reference_type' => Transaction::class,
                        'amount' => $incomeAmount,
                        'remarks' => "Pendapatan pesanan {$transaction->code}",
                    ]);
                }
            }

            DB::commit();

            return $transaction->fresh($this->transactionRelations());
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage(), (int) $e->getCode());
        }
    }

    public function delete(string $id)
    {
        DB::beginTransaction();

        try {
            $transaction = Transaction::with(['buyer.user', 'store', 'transactionDetails.product'])->find($id);

            if (!$transaction) {
                throw new Exception('Data transaksi tidak ditemukan');
            }

            $transaction->delete();

            DB::commit();

            return $transaction;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    private function getTotalWeight(array $transactionDetails): int
    {
        $productIds = collect($transactionDetails)->pluck('product_id')->toArray();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $totalWeightInGrams = 0;

        foreach ($transactionDetails as $item) {
            $product = $products[$item['product_id']] ?? null;

            if ($product) {
                // Product weight is stored in kg, RajaOngkir requires integer grams (>= 1)
                $totalWeightInGrams += (int) round((float) $product->weight * 1000 * $item['qty']);
            }
        }

        return max(1, $totalWeightInGrams);
    }

    private function calculateShippingAndTax(Store $store, array $data, float $subtotal, int $weight): array
    {
        $couriers = $this->shippingRepository->calculateDomesticCost(
            $store->address_id,
            $data['address_id'],
            $weight,
            $data['shipping']
        );

        $shippingCost = null;

        foreach ($couriers as $courier) {
            if (
                strtolower((string) ($courier['code'] ?? '')) === strtolower($data['shipping']) &&
                (
                    strtolower((string) ($courier['service'] ?? '')) === strtolower($data['shipping_type']) ||
                    strtolower((string) ($courier['description'] ?? '')) === strtolower($data['shipping_type'])
                )
            ) {
                $shippingCost = (float) $courier['cost'];
                break;
            }
        }

        if ($shippingCost === null) {
            throw new Exception("Layanan pengiriman {$data['shipping']} ({$data['shipping_type']}) tidak tersedia untuk rute ini");
        }

        $tax = round($subtotal * 0.11, 2);
        $grandTotal = (int) round($subtotal + $tax + $shippingCost);

        return [
            'shipping_cost' => $shippingCost,
            'tax' => $tax,
            'grand_total' => $grandTotal,
        ];
    }
}
