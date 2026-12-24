<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class InvoiceNumberGenerator {
    /** Harus dipanggil di dalam transaksi; counter dikunci per pemilik. */
    public static function next(int $userId): string {
        DB::table('invoice_counters')->insertOrIgnore(['user_id'=>$userId,'last_number'=>0,'created_at'=>now(),'updated_at'=>now()]);
        $counter=DB::table('invoice_counters')->where('user_id',$userId)->lockForUpdate()->first();
        $next=((int)$counter->last_number)+1;
        DB::table('invoice_counters')->where('user_id',$userId)->update(['last_number'=>$next,'updated_at'=>now()]);
        return sprintf('INV/%s/%04d', now()->format('Y/m'), $next);
    }
}
