<?php

namespace App\Http\Controllers;

use App\Models\BalanceMutation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function dashboard(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $transactions = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['game', 'product'])
            ->latest('id')
            ->paginate(10);

        $stats = [
            'total_orders' => Transaction::query()->where('user_id', $user->id)->count(),
            'success_orders' => Transaction::query()->where('user_id', $user->id)->where('status', Transaction::STATUS_SUKSES)->count(),
            'total_spent' => Transaction::query()->where('user_id', $user->id)->where('status', Transaction::STATUS_SUKSES)->sum('total'),
        ];

        $mutations = BalanceMutation::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('member.dashboard', compact('user', 'transactions', 'stats', 'mutations'));
    }

    public function showDeposit(Request $request): View
    {
        $user = $request->user();
        $mutations = BalanceMutation::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(15)
            ->get();

        return view('member.deposit', compact('user', 'mutations'));
    }

    public function storeDeposit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'method' => ['required', 'string', 'in:QRIS,BCAVA,DANA,OVO,GOPAY'],
        ], [
            'amount.min' => 'Minimal deposit saldo adalah Rp 10.000.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $amount = (int) $validated['amount'];
        $ref = 'DEP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

        DB::transaction(function () use ($user, $amount, $validated, $ref) {
            /** @var User $locked */
            $locked = User::query()->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $before = $locked->balance;
            $after = $before + $amount;

            $locked->update(['balance' => $after]);

            BalanceMutation::query()->create([
                'user_id' => $locked->id,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference' => $ref,
                'description' => "Deposit saldo via {$validated['method']}",
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('member.deposit')
            ->with('success', 'Deposit Rp ' . number_format($amount, 0, ',', '.') . " berhasil masuk ke saldo akun ({$ref}).");
    }
}
