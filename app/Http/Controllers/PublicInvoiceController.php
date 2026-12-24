<?php
namespace App\Http\Controllers;
use App\Models\InvoiceAccessToken;

class PublicInvoiceController extends Controller {
    /** Halaman invoice publik read-only via token acak; tanpa login. */
    public function show(string $token) {
        $access = InvoiceAccessToken::findValid($token);
        abort_if(!$access, 404);
        $invoice = $access->invoice()->with(['customer','items','payments','user'])->firstOrFail();
        return response()
            ->view('invoices.print', compact('invoice'))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
