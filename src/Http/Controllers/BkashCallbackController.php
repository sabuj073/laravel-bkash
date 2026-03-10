<?php

namespace Sabuj073\Bkash\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Sabuj073\Bkash\BkashGateway;

class BkashCallbackController extends Controller
{
    public function __invoke(Request $request, BkashGateway $bkash)
    {
        $paymentId = $request->input('paymentID');
        $status = $request->input('status');

        if ($status !== 'success' || !$paymentId) {
            return redirect(config('bkash.fail_url'));
        }

        $result = $bkash->executePayment($paymentId);

        if (($result['statusCode'] ?? '') === '0000' && ($result['transactionStatus'] ?? '') === 'Completed') {
            return redirect(config('bkash.success_url'))->with([
                'bkash_trx_id' => $result['trxID'] ?? null,
                'bkash_payment_id' => $paymentId,
                'bkash_amount' => $result['amount'] ?? null,
            ]);
        }

        return redirect(config('bkash.fail_url'));
    }
}
