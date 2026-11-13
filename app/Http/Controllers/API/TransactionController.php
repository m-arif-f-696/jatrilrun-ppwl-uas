<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\IndexTransactionRequest;
use App\Http\Requests\Transaction\ProcessPaymentRequest;
use App\Http\Requests\Transaction\ReviewPaymentRequest;
use App\Http\Resources\TransactionListResource;
use App\Http\Resources\TransactionResource;
use App\Services\Transaction\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $transactionService
    ) {}

    public function index(IndexTransactionRequest $request): JsonResponse
    {
        $result = $this->transactionService->getTransactionList(
            $request->user(),
            (int) $request->validated('page', 1),
            (int) $request->validated('per_page', 10),
            $request->validated('payment_status'),
            $request->validated('search'),
            $request->validated('payment_method')
        );

        return TransactionListResource::collection($result['transactions'])->additional([
            'message' => 'List transaksi berhasil diambil',
            'counts' => $result['counts'],
        ])->response();
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return (new TransactionResource($this->transactionService->getTransaction($id, $request->user())))
            ->additional([
                'message' => 'Detail transaksi berhasil diambil',
            ])->response();
    }

    public function process(ProcessPaymentRequest $request, string $id): JsonResponse
    {
        $transaction = $this->transactionService->processTransaction(
            $id,
            $request->user(),
            $request->validated('payment_method'),
            $request->validated('proof_path')
        );

        return (new TransactionResource($transaction))->additional([
            'message' => 'Bukti pembayaran berhasil dikirim',
        ])->response();
    }

    public function approve(ReviewPaymentRequest $request, string $id): JsonResponse
    {
        $transaction = $this->transactionService->approvePayment(
            $id,
            $request->user(),
            $request->validated('notes')
        );

        return (new TransactionResource($transaction))->additional([
            'message' => 'Pembayaran berhasil disetujui',
        ])->response();
    }

    public function reject(ReviewPaymentRequest $request, string $id): JsonResponse
    {
        $transaction = $this->transactionService->rejectPayment(
            $id,
            $request->user(),
            $request->validated('notes')
        );

        return (new TransactionResource($transaction))->additional([
            'message' => 'Pembayaran berhasil ditolak',
        ])->response();
    }
}
