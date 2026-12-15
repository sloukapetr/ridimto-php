<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class PendingApproval
{
    public function __construct(public Invoice $invoice) {}
}
