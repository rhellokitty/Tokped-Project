<?php

namespace App\Repositories;

use App\interfaces\TransactionRepositoryInterface;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?int $limit,
        bool $execute
    ) {
        $query = Transaction::where(function ($query) use ($search) {
            if ($search) {
                $query->search($search);
            }
        });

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
        $query = Transaction::where('id', $id);
        return $query->first();
    }

    public function getByCode(string $code)
    {
        $query = Transaction::where('code', $code);
        return $query->first();
    }

    public function create(array $data)
    {
        DB::beginTransaction();
        try {
            $transaction = new  Transaction;
            $transaction->code = 'BLUE' . str_pad(mt_rand(1, 9999), 5, '0', STR_PAD_LEFT);
            $transaction->buyer_id = $data['buyer_id'];
            $transaction->store_id = $data['store_id'];
            $transaction->address = $data['address'];
            $transaction->address_id = $data['address_id'];
            $transaction->city = $data['city'];
            $transaction->postal_code = $data['postal_code'];
            $transaction->shipping = $data['shipping'];
            $transaction->shipping_type = $data['shipping_type'];
            $transaction->shipping_cost = 0;
            $transaction->tax = 0;
            $transaction->grand_total = 0;
            $transaction->save();

            $transactionDetailRepository = new TransactionDetailRepository();

            $transactionDetails = [];

            foreach ($data['products'] as $transactionDetail) {
                $transactionDetail = $transactionDetailRepository->create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $transactionDetail['product_id'],
                    'qty' => $transactionDetail['qty'],
                ]);

                $transactionDetails[] = $transactionDetail;
            }

            $subtotal = array_reduce($transactionDetails, function ($carry, $item) {
                return $carry + $item->subtotal;
            }, 0);

            $weight = $this->getTotalWeight($transactionDetails);

            $calculation = $this->calculateShippingAndTax($data, $subtotal, $weight);

            $transaction->shipping_cost = $calculation['shipping_cost'];
            $transaction->tax = $calculation['tax'];
            $transaction->grand_total = $calculation['grand_total'];
            $transaction->save();

            DB::commit();

            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.isProduction');
            \Midtrans\Config::$isSanitized = config('midtrans.isSanitized');
            \Midtrans\Config::$is3ds = config('midtrans.is3ds');

            $params = array(
                'transaction_details' => array(
                    'order_id' => $transaction->code,
                    'gross_amount' => $transaction->grand_total,
                ),
                'customer_details' => array(
                    'first_name' => $data['buyer_name'],
                    'email' => $data['buyer_email'],
                ),
            );

            $snapToken = \Midtrans\Snap::getSnapToken($params);

            $transaction->snap_token = $snapToken;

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

        $totalWeight = 0;

        foreach ($transactionDetails as $item) {
            $product = $products[$item['product_id']] ?? null;

            if ($product) {
                $totalWeight += $product->weight * $item['qty'];
            }
        }
        return $totalWeight;
    }

    private function calculateShippingAndTax(array $data, int $subtotal, int $weight): array
    {
        $origin = Store::find($data['store_id'])->address_id;
        $destination = $data['address_id'];

        $response = Http::withHeaders([
            'key' => config('rajaongkir.api_key'),
        ])->asForm()->post('https://rajaongkir.komerce.id/api/v1/calculate/district/domestic-cost', [
            'origin' => $origin,
            'destination' => $destination,
            'weight' => $weight,
            'courier' => 'jne:sicepat:ide:sap:jnt:ninja:tiki:lion:anteraja:pos:ncs:rex:rpx:sentral:star:wahana:dse',
            'price' => 'lowest'
        ]);

        // TAMBAHKAN INI UNTUK DEBUG
        Log::info('RajaOngkir Request', [
            'origin' => $origin,
            'destination' => $destination,
            'weight' => $weight,
        ]);

        Log::info('RajaOngkir Response', [
            'status' => $response->status(),
            'body' => $response->body(),
            'successful' => $response->successful()
        ]);


        if (!$response->successful()) {
            Log::error('RajaOngkir Error Details', [
                'status' => $response->status(),
                'body' => $response->body(),
                'request_data' => [
                    'origin' => $origin,
                    'destination' => $destination,
                    'weight' => $weight,
                ]
            ]);

            throw new Exception("Failed to get shipping cost from RajaOngkir. Status: " . $response->status() . ". Error: " . $response->body());
        }



        $result = $response->json();

        $shippingCost = 0;

        foreach ($result['data'] as $courier) {
            if (
                strtolower($courier['code']) === strtolower($data['shipping']) &&
                (strtolower($courier['service']) === strtolower($data['shipping_type']) ||
                    strtolower($courier['description']) === strtolower($data['shipping_type']))
            ) {
                $shippingCost = $courier['cost'];
                break;
            }
        }

        return [
            'shipping_cost' => $shippingCost,
            'tax' => $subtotal * 0.11,
            'grand_total' => $subtotal * 1.11 + $shippingCost
        ];
    }
}
