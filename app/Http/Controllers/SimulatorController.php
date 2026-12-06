<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\PaymentCallback;
use App\Models\SupplierLog;
use App\Models\Transaction;
use App\Models\WhatsappLog;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SimulatorController extends Controller
{
    public function index(Request $request): View
    {
        $selectedInvoice = (string) $request->query('invoice', '');

        $transactions = Transaction::query()
            ->with(['game', 'product'])
            ->latest('id')
            ->limit(20)
            ->get();

        $callbacks = PaymentCallback::query()
            ->with('transaction')
            ->latest('id')
            ->limit(15)
            ->get();

        $supplierLogs = SupplierLog::query()
            ->with('transaction')
            ->latest('id')
            ->limit(15)
            ->get();

        $whatsappLogs = WhatsappLog::query()
            ->with('transaction')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('simulator.index', compact(
            'selectedInvoice',
            'transactions',
            'callbacks',
            'supplierLogs',
            'whatsappLogs'
        ));
    }

    public function trigger(
        Request $request,
        PaymentGatewayInterface $paymentGateway,
        TransactionService $transactionService
    ): RedirectResponse {
        $validated = $request->validate([
            'invoice_no' => ['required', 'string', 'exists:transactions,invoice_no'],
            'scenario' => ['required', 'string', 'in:payment_success,payment_pending_supplier,payment_failed_supplier,payment_expired,duplicate_callback,invalid_signature,supplier_complete_pending'],
        ]);

        /** @var Transaction $transaction */
        $transaction = Transaction::query()->where('invoice_no', $validated['invoice_no'])->firstOrFail();
        $scenario = $validated['scenario'];

        if ($scenario === 'invalid_signature') {
            $eventKey = 'EVT-' . strtoupper(Str::random(10));
            $result = $transactionService->handlePaymentCallback(
                ['invoice_no' => $transaction->invoice_no, 'event_key' => $eventKey, 'status' => 'PAID'],
                'invalid-signature-xyz',
                $request->ip()
            );

            return back()->with('sim_result', "Skenario Invalid Signature: HTTP {$result['http_status']} ({$result['message']})");
        }

        if ($scenario === 'duplicate_callback') {
            $eventKey = 'EVT-DUP-' . $transaction->invoice_no;
            $signature = $paymentGateway->signCallback($transaction->invoice_no, $eventKey, 'PAID');
            $payload = ['invoice_no' => $transaction->invoice_no, 'event_key' => $eventKey, 'status' => 'PAID'];

            $first = $transactionService->handlePaymentCallback($payload, $signature, $request->ip(), 'success');
            Artisan::call('queue:work', ['--stop-when-empty' => true]);
            $second = $transactionService->handlePaymentCallback($payload, $signature, $request->ip(), 'success');
            Artisan::call('queue:work', ['--stop-when-empty' => true]);

            return back()->with('sim_result', "Skenario Callback Ganda: Panggilan #1 = {$first['status']} | Panggilan #2 = {$second['status']} (0 pengiriman ganda)");
        }

        if ($scenario === 'supplier_complete_pending') {
            if ($transaction->status !== Transaction::STATUS_DIPROSES) {
                return back()->with('sim_result', 'Transaksi harus berstatus Diproses untuk menyelesaikan pending supplier.');
            }
            $res = $transactionService->processSupplierOrder($transaction, 1, 'success');

            return back()->with('sim_result', "Polling Supplier Pending: {$res['status']} — {$res['message']}");
        }

        $statusMap = [
            'payment_success' => ['PAID', 'success'],
            'payment_pending_supplier' => ['PAID', 'pending'],
            'payment_failed_supplier' => ['PAID', 'failed'],
            'payment_expired' => ['EXPIRED', 'auto'],
        ];

        [$payStatus, $supplierOutcome] = $statusMap[$scenario];
        $eventKey = 'EVT-' . strtoupper(Str::random(10));
        $signature = $paymentGateway->signCallback($transaction->invoice_no, $eventKey, $payStatus);

        $result = $transactionService->handlePaymentCallback(
            ['invoice_no' => $transaction->invoice_no, 'event_key' => $eventKey, 'status' => $payStatus],
            $signature,
            $request->ip(),
            $supplierOutcome
        );

        Artisan::call('queue:work', ['--stop-when-empty' => true]);

        return back()->with('sim_result', "Skenario {$scenario}: HTTP {$result['http_status']} ({$result['status']}) — {$result['message']}");
    }
}
