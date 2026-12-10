<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Review $review): bool
    {
        if ($review->status === 'approved' || $review->status === 'visible') {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $user->isAdmin() || $review->customer_id === $user->id;
    }

    public function create(User $user, OrderItem $item): bool
    {
        $vendorOrder = $item->vendorOrder;

        return $user->isCustomer()
            && $vendorOrder->order->customer_id === $user->id
            && in_array($vendorOrder->status, [OrderStatus::DELIVERED->value, OrderStatus::COMPLETED->value], true);
    }

    public function update(User $user, Review $review): bool
    {
        return $user->isAdmin() || $review->customer_id === $user->id;
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->update($user, $review);
    }

    public function moderate(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }
}
