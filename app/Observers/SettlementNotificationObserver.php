<?php

namespace App\Observers;

use App\Models\Settlement;
use App\Services\NotificationService;

class SettlementNotificationObserver
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function updated(Settlement $settlement): void
    {
        if ($settlement->wasChanged('status') && $settlement->status === 'paid') {
            $this->notifications->notify(
                $settlement->vendor->owner,
                'settlement_paid',
                'Đã chi trả đối soát',
                "Kỳ đối soát #{$settlement->id} đã được đánh dấu chi trả.",
                ['settlement_id' => $settlement->id],
            );
        }
    }
}
