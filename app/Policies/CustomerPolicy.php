<?php
namespace App\Policies;
use App\Models\Customer;
use App\Models\User;
class CustomerPolicy {
    public function view(User $user, Customer $model): bool { return $user->id === $model->user_id; }
    public function update(User $user, Customer $model): bool { return $user->id === $model->user_id; }
    public function delete(User $user, Customer $model): bool { return $user->id === $model->user_id; }
}
