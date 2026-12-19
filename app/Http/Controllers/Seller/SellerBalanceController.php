<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\WithdrawBalanceRequest;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\SellerBalanceTransaction;
use App\Models\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SellerBalanceController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->sellerProfile;
        $this->authorize('view', $seller);

        $query = $seller->balanceTransactions()
            ->with('order')
            ->where('bucket', SellerBalanceTransaction::BUCKET_RECEIVABLE);

        return view('seller.balance', [
            'seller' => $seller,
            'transactions' => $query->paginate(12)->withQueryString(),
            'idempotencyKey' => Str::uuid()->toString(),
        ]);
    }

    public function withdraw(WithdrawBalanceRequest $request): RedirectResponse
    {
        $user = $request->user();
        $seller = $user->sellerProfile;
        $this->authorize('withdraw', $seller);

        $amount = (int) $request->input('amount');
        $bankName = strtoupper(trim((string) $request->input('bank_name')));
        $accountNumber = trim((string) $request->input('bank_account_number'));
        $accountHolder = trim((string) $request->input('bank_account_holder'));
        $idempotency = preg_replace('/[^A-Za-z0-9]/', '', trim((string) $request->input('idempotency_key', '')));

        $referenceCode = $idempotency !== ''
            ? 'WD-' . strtoupper(substr($idempotency, 0, 24))
            : 'WD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));

        $transaction = DB::transaction(function () use (
            $seller,
            $user,
            $amount,
            $bankName,
            $accountNumber,
            $accountHolder,
            $referenceCode,
            $request
        ): SellerBalanceTransaction {
            $lockedSeller = SellerProfile::query()
                ->whereKey($seller->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (SellerBalanceTransaction::query()->where('reference_code', $referenceCode)->exists()) {
                throw ValidationException::withMessages([
                    'amount' => __('seller.withdraw_duplicate'),
                ]);
            }

            if ($lockedSeller->receivable_balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => __('seller.withdraw_insufficient'),
                ]);
            }

            $balanceBefore = (int) $lockedSeller->receivable_balance;
            $balanceAfter = $balanceBefore - $amount;

            $lockedSeller->update([
                'receivable_balance' => $balanceAfter,
                'total_withdrawn' => (int) $lockedSeller->total_withdrawn + $amount,
            ]);

            $maskedAccount = '****' . substr(preg_replace('/\s+/', '', $accountNumber), -4);

            $trx = SellerBalanceTransaction::query()->create([
                'seller_profile_id' => $lockedSeller->id,
                'order_id' => null,
                'reference_code' => $referenceCode,
                'type' => SellerBalanceTransaction::TYPE_WITHDRAWAL,
                'direction' => SellerBalanceTransaction::DIRECTION_DEBIT,
                'bucket' => SellerBalanceTransaction::BUCKET_RECEIVABLE,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => SellerBalanceTransaction::STATUS_PROCESSING,
                'bank_name' => $bankName,
                'bank_account_number' => $accountNumber,
                'bank_account_holder' => $accountHolder,
                'description' => "Pencairan saldo terima ke {$bankName} {$maskedAccount}",
                'notes' => $request->filled('notes') ? trim((string) $request->input('notes')) : null,
                'processed_at' => now(),
            ]);

            Notification::query()->create([
                'user_id' => $user->id,
                'type' => Notification::TYPE_WITHDRAWAL_STATUS,
                'title' => 'Pencairan Dana Diproses (' . $referenceCode . ')',
                'message' => 'Permintaan pencairan Rp' . number_format($amount, 0, ',', '.') . " ke {$bankName} {$maskedAccount} sedang diproses.",
                'action_url' => route('seller.balance.index'),
                'data' => ['reference_code' => $referenceCode, 'amount' => $amount],
            ]);

            ActivityLog::record('seller.withdrawal_requested', $user, $trx, 'Seller requested receivable balance withdrawal.', [
                'reference_code' => $referenceCode,
                'amount' => $amount,
                'bank_name' => $bankName,
                'bank_account_number' => $accountNumber,
            ], $request);

            return $trx;
        });

        return redirect()->route('seller.balance.index')->with(
            'status',
            __('seller.withdraw_success', [
                'amount' => 'Rp' . number_format($amount, 0, ',', '.'),
                'ref' => $transaction->reference_code,
            ])
        );
    }
}
