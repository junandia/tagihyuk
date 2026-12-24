<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Services\InvoiceCalculator;
use App\Services\InvoiceNumberGenerator;
use App\Services\N8nWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
class InvoiceController extends Controller {
    public function index(Request $request) {
        $invoices=$request->user()->invoices()->with('customer')
            ->when($request->filled('q'), fn($q)=>$q->where(fn($w)=>$w
                ->where('number','like','%'.$request->q.'%')
                ->orWhereHas('customer',fn($c)=>$c->where('name','like','%'.$request->q.'%'))))
            ->when($request->filled('status'), function($q) use ($request) {
                if ($request->status==='overdue') {
                    $q->whereIn('status',['sent','partial'])->whereDate('due_date','<',now()->toDateString());
                } else { $q->where('status',$request->status); }
            })
            ->latest('issue_date')->latest('id')->paginate(15)->withQueryString();
        return view('invoices.index',compact('invoices'));
    }
    public function create(Request $request) {
        return view('invoices.form',['invoice'=>new Invoice(['issue_date'=>now(),'due_date'=>now()->addDays(14),'discount_type'=>'none','tax_percent'=>0]),
            'customers'=>$request->user()->customers()->orderBy('name')->get()]);
    }
    public function store(Request $request) {
        $data=$this->validated($request);
        $invoice=DB::transaction(function() use ($request,$data) {
            $calc=InvoiceCalculator::calculate($data['items'],$data['discount_type'],$data['discount_value'],$data['tax_percent']);
            $invoice=$request->user()->invoices()->create([
                'customer_id'=>$data['customer_id'],
                'number'=>InvoiceNumberGenerator::next($request->user()->id),
                'issue_date'=>$data['issue_date'],'due_date'=>$data['due_date'],'status'=>Invoice::STATUS_DRAFT,
                'discount_type'=>$data['discount_type'],'discount_value'=>$data['discount_value'],'tax_percent'=>$data['tax_percent'],
                'subtotal'=>$calc['subtotal'],'discount_amount'=>$calc['discount_amount'],
                'tax_amount'=>$calc['tax_amount'],'total'=>$calc['total'],'notes'=>$data['notes'] ?? null,
            ]);
            $this->syncItems($invoice,$data['items'],$calc['item_amounts']);
            AuditLog::record($invoice,'created','Invoice dibuat: '.$invoice->number,['total'=>$invoice->total]);
            return $invoice;
        });
        N8nWebhook::dispatch($invoice, N8nWebhook::EVENT_DIBUAT);
        return redirect()->route('invoices.show',$invoice)->with('success','Invoice draft tersimpan.');
    }
    public function show(Invoice $invoice) {
        Gate::authorize('view',$invoice);
        $invoice->load(['customer','items','payments','auditLogs.user','webhookDeliveries']);
        return view('invoices.show',compact('invoice'));
    }
    public function edit(Request $request, Invoice $invoice) {
        Gate::authorize('update',$invoice);
        abort_unless($invoice->status===Invoice::STATUS_DRAFT,403,'Hanya invoice draft yang bisa diedit.');
        $invoice->load('items');
        return view('invoices.form',['invoice'=>$invoice,'customers'=>$request->user()->customers()->orderBy('name')->get()]);
    }
    public function update(Request $request, Invoice $invoice) {
        Gate::authorize('update',$invoice);
        abort_unless($invoice->status===Invoice::STATUS_DRAFT,403,'Hanya invoice draft yang bisa diedit.');
        $data=$this->validated($request);
        DB::transaction(function() use ($invoice,$data) {
            $calc=InvoiceCalculator::calculate($data['items'],$data['discount_type'],$data['discount_value'],$data['tax_percent']);
            $invoice->update([
                'customer_id'=>$data['customer_id'],'issue_date'=>$data['issue_date'],'due_date'=>$data['due_date'],
                'discount_type'=>$data['discount_type'],'discount_value'=>$data['discount_value'],'tax_percent'=>$data['tax_percent'],
                'subtotal'=>$calc['subtotal'],'discount_amount'=>$calc['discount_amount'],
                'tax_amount'=>$calc['tax_amount'],'total'=>$calc['total'],'notes'=>$data['notes'] ?? null,
            ]);
            $invoice->items()->delete();
            $this->syncItems($invoice,$data['items'],$calc['item_amounts']);
            AuditLog::record($invoice,'updated','Invoice diubah: '.$invoice->number,['total'=>$invoice->total]);
        });
        return redirect()->route('invoices.show',$invoice)->with('success','Invoice diperbarui.');
    }
    public function destroy(Invoice $invoice) {
        Gate::authorize('delete',$invoice);
        abort_unless($invoice->status===Invoice::STATUS_DRAFT,403,'Hanya invoice draft yang bisa dihapus.');
        AuditLog::record($invoice,'deleted','Invoice draft dihapus: '.$invoice->number);
        $invoice->delete();
        return redirect()->route('invoices.index')->with('success','Invoice dihapus.');
    }
    public function markSent(Invoice $invoice) {
        Gate::authorize('update',$invoice);
        abort_unless($invoice->status===Invoice::STATUS_DRAFT,403,'Hanya draft yang bisa ditandai terkirim.');
        $invoice->update(['status'=>Invoice::STATUS_SENT,'sent_at'=>now()]);
        AuditLog::record($invoice,'sent','Invoice ditandai terkirim: '.$invoice->number);
        N8nWebhook::dispatch($invoice, N8nWebhook::EVENT_TERKIRIM);
        return back()->with('success','Invoice ditandai terkirim.');
    }
    public function print(Invoice $invoice) {
        Gate::authorize('view',$invoice);
        $invoice->load(['customer','items','payments','user']);
        return view('invoices.print',compact('invoice'));
    }
    private function syncItems(Invoice $invoice, array $items, array $amounts): void {
        foreach ($items as $i=>$item) {
            $invoice->items()->create(['description'=>$item['description'],'quantity'=>$item['quantity'],
                'unit_price'=>$item['unit_price'],'amount'=>$amounts[$i],'sort'=>$i]);
        }
    }
    private function validated(Request $request): array {
        $data=$request->validate([
            'customer_id'=>['required',Rule::exists('customers','id')->where('user_id',$request->user()->id)->whereNull('deleted_at')],
            'issue_date'=>['required','date'],
            'due_date'=>['required','date','after_or_equal:issue_date'],
            'discount_type'=>['required','in:none,percent,fixed'],
            'discount_value'=>['required','integer','min:0'],
            'tax_percent'=>['required','integer','min:0','max:100'],
            'notes'=>['nullable','string','max:1000'],
            'items'=>['required','array','min:1'],
            'items.*.description'=>['required','string','max:255'],
            'items.*.quantity'=>['required','integer','min:1','max:1000000'],
            'items.*.unit_price'=>['required','integer','min:0'],
        ]);
        if ($data['discount_type']==='percent' && $data['discount_value']>100) {
            abort(422,'Diskon persen maksimal 100.');
        }
        return $data;
    }
}
