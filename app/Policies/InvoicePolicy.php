<?php
namespace App\Policies;
use App\Models\Invoice;
use App\Models\User;
class InvoicePolicy {
    public function view(User $user, Invoice $model): bool { return $user->id === $model->user_id; }
    public function update(User $user, Invoice $model): bool { return $user->id === $model->user_id; }
    public function delete(User $user, Invoice $model): bool { return $user->id === $model->user_id; }
}
