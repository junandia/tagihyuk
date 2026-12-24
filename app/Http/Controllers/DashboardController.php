<?php
namespace App\Http\Controllers;
use App\Models\Invoice;
use Illuminate\Http\Request;
class DashboardController extends Controller {
    public function __invoke(Request $request) {
        $user=$request->user();
        $open=[Invoice::STATUS_SENT,Invoice::STATUS_PARTIAL];
        $piutang=$user->invoices()->whereIn('status',$open)->get()->sum(fn($i)=>$i->balance);
        $jatuhTempo=$user->invoices()->whereIn('status',$open)->whereDate('due_date','<',now()->toDateString())->count();
        $lunasBulanIni=$user->payments()->whereBetween('paid_at',[now()->startOfMonth(),now()->endOfMonth()])->sum('amount');
        $terbaru=$user->invoices()->with('customer')->latest()->limit(8)->get();
        return view('dashboard',compact('piutang','jatuhTempo','lunasBulanIni','terbaru'));
    }
}
