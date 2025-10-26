<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\WalletType;
use App\Models\WalletTransaction;
use App\Models\PayoutRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalletController extends Controller
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
        $this->middleware('auth:api');
    }

    /**
     * Display a listing of wallets.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $wallets = $user->wallets()->with('walletType', 'business')->get();
        return response()->json(['wallets' => $wallets]);
    }

    /**
     * Store a newly created wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'business_id' => 'nullable|exists:businesses,id',
            'type' => ['required', Rule::in(['business', 'universal', 'referral', 'club', 'payout', 'company'])],
            'currency' => 'required|string|size:3',
        ]);

        try {
            DB::beginTransaction();

            $wallet = Wallet::create([
                'uuid' => Str::uuid(),
                'user_id' => $request->user_id,
                'business_id' => $request->business_id,
                'type' => $request->type,
                'balance' => 0,
                'currency' => $request->currency,
                'status' => 'active',
            ]);

            DB::commit();

            return response()->json(['wallet' => $wallet, 'message' => 'Wallet created successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error creating wallet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified wallet.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $wallet = Wallet::with(['user', 'business', 'transactions'])
            ->findOrFail($id);

        return response()->json(['wallet' => $wallet]);
    }

    /**
     * Update the specified wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $wallet = Wallet::findOrFail($id);

        $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['active', 'frozen', 'closed'])],
            'currency' => 'sometimes|required|string|size:3',
        ]);

        try {
            DB::beginTransaction();

            $wallet->update($request->only(['status', 'currency']));

            DB::commit();

            return response()->json(['wallet' => $wallet, 'message' => 'Wallet updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error updating wallet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified wallet.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $wallet = Wallet::findOrFail($id);

        try {
            DB::beginTransaction();

            // Check if wallet has balance
            if ($wallet->balance > 0) {
                return response()->json(['error' => 'Cannot delete wallet with balance'], 400);
            }

            // Check if wallet has transactions
            if ($wallet->transactions()->exists()) {
                return response()->json(['error' => 'Cannot delete wallet with transaction history'], 400);
            }

            $wallet->delete();

            DB::commit();

            return response()->json(null, 204);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error deleting wallet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Credit the wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function credit(Request $request, $id)
    {
        $wallet = Wallet::findOrFail($id);

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
        ]);

        try {
            DB::beginTransaction();

            $transaction = $wallet->credit(
                $request->amount,
                $request->description,
                $request->reference_type,
                $request->reference_id
            );

            DB::commit();

            return response()->json(['transaction' => $transaction, 'message' => 'Wallet credited successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error crediting wallet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Debit the wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function debit(Request $request, $id)
    {
        $wallet = Wallet::findOrFail($id);

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
        ]);

        try {
            DB::beginTransaction();

            $transaction = $wallet->debit(
                $request->amount,
                $request->description,
                $request->reference_type,
                $request->reference_id
            );

            DB::commit();

            return response()->json(['transaction' => $transaction, 'message' => 'Wallet debited successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error debiting wallet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get wallet transactions.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function transactions(Request $request, $type)
    {
        $user = Auth::user();
        $walletType = WalletType::where('code', $type)->firstOrFail();
        $wallet = $user->wallets()->where('wallet_type_id', $walletType->id)->firstOrFail();
        $transactions = $wallet->transactions()->latest()->paginate(20);
        return response()->json(['transactions' => $transactions]);
    }

    public function getBalance($id)
    {
        $balance = $this->walletService->getBalance($id);
        return response()->json(['balance' => $balance]);
    }

    /**
     * Earn from a wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function earn(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'wallet_type' => 'required|exists:wallet_types,code',
            'amount' => 'required|numeric|min:0.01',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'metadata' => 'nullable|array',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $walletType = WalletType::where('code', $request->wallet_type)->firstOrFail();
        $wallet = $user->wallets()->firstOrCreate([
            'wallet_type_id' => $walletType->id,
            'business_id' => $request->business_id ?? null,
        ], [
            'currency' => $request->currency ?? 'USD',
            'status' => 'active',
        ]);
        $transaction = $this->walletService->earn($wallet, $request->amount, 'earn', [
            'type' => $request->reference_type,
            'id' => $request->reference_id,
        ], $request->metadata ?? []);
        return response()->json(['transaction' => $transaction]);
    }

    /**
     * Redeem from a wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function redeem(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'wallet_type' => 'required|exists:wallet_types,code',
            'amount' => 'required|numeric|min:0.01',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'metadata' => 'nullable|array',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $walletType = WalletType::where('code', $request->wallet_type)->firstOrFail();
        $wallet = $user->wallets()->where('wallet_type_id', $walletType->id)->firstOrFail();
        $transaction = $this->walletService->redeem($wallet, $request->amount, 'redeem', [
            'type' => $request->reference_type,
            'id' => $request->reference_id,
        ], $request->metadata ?? []);
        return response()->json(['transaction' => $transaction]);
    }

    /**
     * Transfer between wallets.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function transfer(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'from_wallet_type' => 'required|exists:wallet_types,code',
            'to_wallet_type' => 'required|exists:wallet_types,code',
            'amount' => 'required|numeric|min:0.01',
            'to_user_id' => 'nullable|exists:users,id',
            'metadata' => 'nullable|array',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $fromType = WalletType::where('code', $request->from_wallet_type)->firstOrFail();
        $toType = WalletType::where('code', $request->to_wallet_type)->firstOrFail();
        $fromWallet = $user->wallets()->where('wallet_type_id', $fromType->id)->firstOrFail();
        $toUser = $request->to_user_id ? \App\Models\User::findOrFail($request->to_user_id) : $user;
        $toWallet = $toUser->wallets()->firstOrCreate([
            'wallet_type_id' => $toType->id,
            'business_id' => $request->business_id ?? null,
        ], [
            'currency' => $fromWallet->currency,
            'status' => 'active',
        ]);
        $this->walletService->transfer($fromWallet, $toWallet, $request->amount, $request->metadata ?? []);
        return response()->json(['success' => true]);
    }

    /**
     * Top up a wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function topUp(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'wallet_type' => 'required|exists:wallet_types,code',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string',
            'metadata' => 'nullable|array',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $walletType = WalletType::where('code', $request->wallet_type)->firstOrFail();
        $wallet = $user->wallets()->firstOrCreate([
            'wallet_type_id' => $walletType->id,
            'business_id' => $request->business_id ?? null,
        ], [
            'currency' => $request->currency ?? 'USD',
            'status' => 'active',
        ]);
        $transaction = $this->walletService->topUp($wallet, $request->amount, $request->method, $request->metadata ?? []);
        return response()->json(['transaction' => $transaction]);
    }

    /**
     * Request payout from a wallet.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function payout(Request $request)
    {
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'wallet_type' => 'required|exists:wallet_types,code',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string',
            'details' => 'nullable|array',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $walletType = WalletType::where('code', $request->wallet_type)->firstOrFail();
        $wallet = $user->wallets()->where('wallet_type_id', $walletType->id)->firstOrFail();
        $payout = $this->walletService->requestPayout($user, $wallet, $request->amount, $request->method, $request->details ?? []);
        return response()->json(['payout' => $payout]);
    }

    /**
     * Export wallets to CSV.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $wallets = $user->wallets()->with('walletType', 'business')->get();
        $filename = 'wallets_export_' . now()->format('Ymd_His') . '.csv';
        $response = new StreamedResponse(function () use ($wallets) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Wallet Type', 'Business', 'Balance', 'Currency', 'Status']);
            foreach ($wallets as $wallet) {
                fputcsv($handle, [
                    $wallet->walletType->name,
                    $wallet->business ? $wallet->business->name : '',
                    $wallet->balance,
                    $wallet->currency,
                    $wallet->status,
                ]);
            }
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        return $response;
    }

    /**
     * Submit a dispute for a wallet transaction.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function dispute(Request $request)
    {
        // For simplicity, just log the dispute for now
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'wallet_transaction_id' => 'required|exists:wallet_transactions,id',
            'reason' => 'required|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        // In a real system, create a WalletDispute model and notify admin
        \Log::warning('Wallet dispute', [
            'user_id' => $user->id,
            'wallet_transaction_id' => $request->wallet_transaction_id,
            'reason' => $request->reason,
        ]);
        return response()->json(['success' => true, 'message' => 'Dispute submitted. Our team will review it.']);
    }
} 