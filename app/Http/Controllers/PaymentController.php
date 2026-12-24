<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\N8nWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
class PaymentController extends Controller {
    public function store(Request $request, Invoice $invoice) {
        Gate::authorize('create',[Payment::class,$invoice]);
        $data=$request->validate([
            'amount'=>['required','integer','min:1'],
            'paid_at'=>['required','date'],
            'method'=>['required','in:cash,transfer,qris,other'],
            'note'=>['nullable','string','max:255'],
            'idempotency_key'=>['required','string','max:80'],
        ]);
        $existing=Payment::where('user_id',$request->user()->id)
            ->where('idempotency_key',$data['idempotency_key'])->first();
        if ($existing) {
            return redirect()->route('invoices.show',$existing->invoice_id)
                ->with('success','Pembayaran ini sudah tercatat sebelumnya.');
        }
        $becamePaid=false;
        DB::transaction(function() use ($request,$invoice,$data,&$becamePaid) {
            $invoice=Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (!in_array($invoice->status,[Invoice::STATUS_SENT,Invoice::STATUS_PARTIAL],true)) {
                throw ValidationException::withMessages(['amount'=>'Pembayaran hanya bisa dicatat untuk invoice terkirim/sebagian.']);
            }
            if ($data['amount']>$invoice->balance) {
                throw ValidationException::withMessages(['amount'=>'Jumlah melebihi sisa tagihan Rp'.number_format($invoice->balance,0,',','.').'.']);
            }
            $payment=$invoice->payments()->create([
                'user_id'=>$request->user()->id,'amount'=>$data['amount'],'paid_at'=>$data['paid_at'],
                'method'=>$data['method'],'note'=>$data['note'] ?? null,'idempotency_key'=>$data['idempotency_key'],
            ]);
            $paid=$invoice->amount_paid+$data['amount'];
            $invoice->update([
                'amount_paid'=>$paid,
                'status'=>$paid>=$invoice->total ? Invoice::STATUS_PAID : Invoice::STATUS_PARTIAL,
                'paid_at'=>$paid>=$invoice->total ? now() : null,
            ]);
            $becamePaid = $paid >= $invoice->total;
            AuditLog::record($invoice,'payment','Pembayaran dicatat Rp'.number_format($data['amount'],0,',','.'),
                ['payment_id'=>$payment->id,'method'=>$data['method']]);
        });
        if ($becamePaid) {
            // dedupe_key menjamin event lunas hanya terkirim sekali.
            N8nWebhook::dispatch($invoice->refresh(), N8nWebhook::EVENT_LUNAS, 'invoice.lunas:'.$invoice->id);
        }
        return redirect()->route('invoices.show',$invoice)->with('success','Pembayaran tercatat.');
    }
}
