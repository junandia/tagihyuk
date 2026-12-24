<?php
namespace App\Policies;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
class PaymentPolicy {
    public function view(User $user, Payment $payment): bool { return $user->id === $payment->user_id; }
    public function create(User $user, Invoice $invoice): bool { return $user->id === $invoice->user_id; }
}
