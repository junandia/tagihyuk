<?php
namespace Database\Seeders;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
/** Data demo sintetis. Akun demo: demo@tagihyuk.local / password-demo-tagihyuk */
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $user=User::updateOrCreate(['email'=>'demo@tagihyuk.local'],[
            'name'=>'Demo TagihYuk','business_name'=>'Usaha Demo Sejahtera',
            'business_address'=>'Jl. Contoh No. 1, Sukabumi','business_phone'=>'081200000000',
            'password'=>Hash::make('password-demo-tagihyuk')]);
        $user->invoices()->forceDelete();
        $user->customers()->forceDelete();
        $customers=collect([
            ['name'=>'PT Pelanggan Contoh','email'=>'finance@contoh.local','phone'=>'081211111111','address'=>'Jl. Merdeka No. 10'],
            ['name'=>'Toko Berkah Contoh','email'=>'toko@contoh.local','phone'=>'081222222222','address'=>'Jl. Pasar No. 5'],
        ])->map(fn($c)=>$user->customers()->create($c));
        $specs=[
            [0,'sent',now()->subDays(20),now()->subDays(6),[['Jasa konsultasi',1,1500000]],'none',0,11,[]],
            [1,'partial',now()->subDays(5),now()->addDays(9),[['Produk A',10,75000],['Ongkos kirim',1,50000]],'percent',10,0,[300000]],
            [0,'paid',now()->subDays(15),now()->subDays(1),[['Lisensi tahunan',1,2400000]],'fixed',400000,11,[2220000]],
            [1,'draft',now(),now()->addDays(14),[['Desain logo',1,500000]],'none',0,0,[]],
        ];
        foreach ($specs as $i=>[$ci,$status,$issue,$due,$items,$dtype,$dval,$tax,$payments]) {
            $rows=array_map(fn($r)=>['description'=>$r[0],'quantity'=>$r[1],'unit_price'=>$r[2]],$items);
            $calc=InvoiceCalculator::calculate($rows,$dtype,$dval,$tax);
            $paid=array_sum($payments);
            $invoice=$user->invoices()->create([
                'customer_id'=>$customers[$ci]->id,'number'=>sprintf('INV/%s/%04d',now()->format('Y/m'),$i+1),
                'issue_date'=>$issue,'due_date'=>$due,'status'=>$status,
                'discount_type'=>$dtype,'discount_value'=>$dval,'tax_percent'=>$tax,
                'subtotal'=>$calc['subtotal'],'discount_amount'=>$calc['discount_amount'],
                'tax_amount'=>$calc['tax_amount'],'total'=>$calc['total'],'amount_paid'=>$paid,
                'sent_at'=>$status==='draft'?null:$issue,'paid_at'=>$status==='paid'?now():null,
                'notes'=>'Invoice contoh data demo.']);
            foreach ($rows as $j=>$row) $invoice->items()->create($row+['amount'=>$calc['item_amounts'][$j],'sort'=>$j]);
            foreach ($payments as $amount) $invoice->payments()->create([
                'user_id'=>$user->id,'amount'=>$amount,'paid_at'=>now()->subDays(2),'method'=>'transfer',
                'note'=>'Pembayaran contoh','idempotency_key'=>(string)Str::uuid()]);
        }
        \DB::table('invoice_counters')->updateOrInsert(['user_id'=>$user->id],
            ['last_number'=>count($specs),'created_at'=>now(),'updated_at'=>now()]);
    }
}
