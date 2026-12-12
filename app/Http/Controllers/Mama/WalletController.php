<?php

namespace App\Http\Controllers\Mama;

use App\Enums\AdminPayStatus;
use App\Enums\AdminPayType;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\AdminPay;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    public function index()
    {
        $mama = auth()->user();
        abort_unless($mama->hasRole('mama'), 403);

        $wallet = Wallet::query()->firstOrCreate(['user_id' => $mama->id]);
        return view('panel.mama.wallet.index', compact('wallet'));
    }

    public function payments()
    {
        $mama = auth()->user();
        abort_unless($mama->hasRole('mama'), 403);
        Wallet::query()->firstOrCreate(['user_id' => $mama->id]);
        return view('panel.mama.wallet.payments');
    }

    public function requestPayment(Request $request)
    {
        $mama = auth()->user();
        abort_unless($mama->hasRole('mama'), 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:100000', 'max:999999999999999'],
            'bank_name' => ['required', 'string', 'max:100'],
            'iban_number' => ['required', 'regex:/^(?:IR)?[0-9]{24}$/'],
            'card_number' => ['required', 'regex:/^[0-9]{16}$/'],
        ], [
            'amount.min' => 'حداقل مبلغ درخواست 100,000 تومان است.',
            'iban_number.regex' => 'شماره شبا را با IR و ۲۴ رقم، یا فقط با ۲۴ رقم وارد کنید.',
            'card_number.regex' => 'شماره کارت باید ۱۶ رقم باشد.',
        ]);

        try {
            DB::transaction(function () use ($mama, $validated) {
                $wallet = Wallet::query()->where('user_id', $mama->id)->lockForUpdate()->firstOrFail();
                $amount = (int) $validated['amount'];
                $wallet->blockFunds($amount);
                $wallet->refresh();

                do {
                    $trackNumber = strtoupper(Str::random(10));
                } while (AdminPay::query()->where('track_number', $trackNumber)->exists());

                $payment = AdminPay::create([
                    'user_id' => $mama->id,
                    'track_number' => $trackNumber,
                    'amount' => $amount,
                    'type' => AdminPayType::MamaShare,
                    'status' => AdminPayStatus::Waiting,
                    'bank_name' => $validated['bank_name'],
                    'iban_number' => preg_replace('/^IR/i', '', preg_replace('/\s+/', '', $validated['iban_number'])),
                    'card_number' => $validated['card_number'],
                ]);

                Transaction::create([
                    'wallet_id' => $wallet->id,
                    'track_number' => $this->uniqueTransactionTrackNumber(),
                    'amount' => $amount,
                    'direction' => TransactionDirection::Debit,
                    'type' => TransactionType::Block,
                    'total_balance_after' => $wallet->total_balance,
                    'available_balance_after' => $wallet->available_balance,
                    'blocked_balance_after' => $wallet->blocked_balance,
                    'referenceable_type' => AdminPay::class,
                    'referenceable_id' => $payment->id,
                    'description' => 'بلوکه مبلغ درخواست تسویه با کد پیگیری '.$payment->track_number,
                ]);
            });
        } catch (QueryException $exception) {
            report($exception);
            throw ValidationException::withMessages(['amount' => 'ثبت درخواست انجام نشد. لطفاً دوباره تلاش کنید.']);
        } catch (\Exception $exception) {
            throw ValidationException::withMessages(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('mama.wallet.payments')->with('success', 'درخواست تسویه ثبت شد و مبلغ تا تعیین وضعیت در موجودی بلوکه قرار گرفت.');
    }

    private function uniqueTransactionTrackNumber(): string
    {
        do {
            $trackNumber = strtoupper(Str::random(10));
        } while (Transaction::query()->where('track_number', $trackNumber)->exists());

        return $trackNumber;
    }
}
