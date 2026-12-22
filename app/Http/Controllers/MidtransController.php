<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\MidtransCallbackRequest;
use App\Http\Resources\TransactionResource;
use App\interfaces\TransactionRepositoryInterface;
use Exception;

class MidtransController extends Controller
{
    private TransactionRepositoryInterface $transactionRepository;

    public function __construct(TransactionRepositoryInterface $transactionRepository)
    {
        $this->transactionRepository = $transactionRepository;
    }

    public function callback(MidtransCallbackRequest $request)
    {
        try {
            $transaction = $this->transactionRepository->handleMidtransCallback($request->validated());

            return ResponseHelper::jsonResponse(
                true,
                'Midtrans callback berhasil diproses',
                new TransactionResource($transaction),
                200
            );
        } catch (Exception $e) {
            $statusCode = in_array((int) $e->getCode(), [403, 404, 422], true) ? (int) $e->getCode() : 500;

            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, $statusCode);
        }
    }
}
