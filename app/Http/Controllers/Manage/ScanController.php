<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Services\PaymentReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(Kost $kost): View
    {
        return view('manage.scan.index', ['kost' => $kost]);
    }

    public function store(
        Request $request,
        Kost $kost,
        PaymentReceiptService $receipts,
    ): View|RedirectResponse {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:2048'],
        ]);

        [$publicCode, $signature] = $this->parse($data['code']) ?? [null, null];

        $receipt = ($publicCode && $signature)
            ? $receipts->resolve($publicCode, $signature)
            : null;

        if (! $receipt) {
            return back()->withErrors([
                'code' => 'Kode bukti tidak sah.',
            ]);
        }

        $receipt->load([
            'payment.invoice.items',
            'payment.invoice.kost',
            'payment.invoice.resident',
            'payment.resident',
            'payment.reviewer',
        ]);

        if ($receipt->payment->kost_id !== $kost->id) {
            return back()->withErrors([
                'code' => 'Bukti ini bukan milik kos ini.',
            ]);
        }

        return view('manage.scan.result', [
            'kost' => $kost,
            'payment' => $receipt->payment,
            'receipt' => $receipt,
        ]);
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function parse(string $input): ?array
    {
        $input = trim($input);

        if (! filter_var($input, FILTER_VALIDATE_URL)) {
            return null;
        }

        $path = parse_url($input, PHP_URL_PATH) ?: '';
        $query = parse_url($input, PHP_URL_QUERY) ?: '';
        parse_str($query, $params);

        if (! preg_match('#/bukti/([A-Za-z0-9]+)/?$#', $path, $matches)) {
            return null;
        }

        if (empty($params['sig']) || ! is_string($params['sig'])) {
            return null;
        }

        return [$matches[1], $params['sig']];
    }
}
