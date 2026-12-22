<?php

namespace App\Repositories;

use App\interfaces\ProductReviewRepositoryInterface;
use App\Models\ProductReview;
use Exception;
use Illuminate\Support\Facades\DB;

class ProductReviewRepository implements ProductReviewRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?string $productId,
        ?int $limit,
        bool $execute
    ) {
        $query = ProductReview::where(function ($query) use ($search, $productId) {
            if ($search) {
                $query->search($search);
            }

            if ($productId) {
                $query->where('product_id', $productId);
            }
        })->with(['transaction.buyer.user', 'product']);

        if ($limit) {
            $query->take($limit);
        }

        if ($execute) {
            return $query->get();
        }

        return $query;
    }

    public function getById(string $id)
    {
        return ProductReview::with(['transaction.buyer.user', 'product'])->where('id', $id)->first();
    }

    public function create(array $data)
    {
        DB::beginTransaction();

        try {
            $alreadyReviewed = ProductReview::where('transaction_id', $data['transaction_id'])
                ->where('product_id', $data['product_id'])
                ->exists();

            if ($alreadyReviewed) {
                throw new Exception('Produk pada transaksi ini sudah pernah direview');
            }

            $productReview = new ProductReview();
            $productReview->transaction_id = $data['transaction_id'];
            $productReview->product_id = $data['product_id'];
            $productReview->rating = $data['rating'];
            $productReview->riview = $data['review'];
            $productReview->save();

            DB::commit();

            return $productReview->load(['transaction.buyer.user', 'product']);
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }
}
