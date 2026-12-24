<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
class CustomerController extends Controller {
    public function index(Request $request) {
        $customers=$request->user()->customers()
            ->when($request->filled('q'), fn($q)=>$q->where(fn($w)=>$w
                ->where('name','like','%'.$request->q.'%')
                ->orWhere('email','like','%'.$request->q.'%')
                ->orWhere('phone','like','%'.$request->q.'%')))
            ->orderBy('name')->paginate(15)->withQueryString();
        return view('customers.index',compact('customers'));
    }
    public function create() { return view('customers.form',['customer'=>new Customer]); }
    public function store(Request $request) {
        $customer=$request->user()->customers()->create($this->validated($request));
        AuditLog::record($customer,'created','Pelanggan dibuat: '.$customer->name);
        return redirect()->route('customers.show',$customer)->with('success','Pelanggan tersimpan.');
    }
    public function show(Customer $customer) {
        Gate::authorize('view',$customer);
        $customer->load(['invoices'=>fn($q)=>$q->latest()]);
        return view('customers.show',compact('customer'));
    }
    public function edit(Customer $customer) { Gate::authorize('update',$customer); return view('customers.form',compact('customer')); }
    public function update(Request $request, Customer $customer) {
        Gate::authorize('update',$customer);
        $customer->update($this->validated($request));
        AuditLog::record($customer,'updated','Pelanggan diubah: '.$customer->name);
        return redirect()->route('customers.show',$customer)->with('success','Pelanggan diperbarui.');
    }
    public function destroy(Customer $customer) {
        Gate::authorize('delete',$customer);
        AuditLog::record($customer,'deleted','Pelanggan dihapus: '.$customer->name);
        $customer->delete();
        return redirect()->route('customers.index')->with('success','Pelanggan dihapus.');
    }
    private function validated(Request $request): array {
        return $request->validate([
            'name'=>['required','string','max:150'],
            'email'=>['nullable','email','max:150'],
            'phone'=>['nullable','string','max:30'],
            'address'=>['nullable','string','max:500'],
            'notes'=>['nullable','string','max:1000'],
        ]);
    }
}
