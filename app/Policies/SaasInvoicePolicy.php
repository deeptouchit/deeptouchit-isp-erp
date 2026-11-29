<?php

namespace App\Policies;

use App\Models\SaasInvoice;
use App\Models\User;

class SaasInvoicePolicy
{
    public function view(User $user, SaasInvoice $invoice): bool
    {
        return (int) $user->tenant_id === (int) $invoice->tenant_id;
    }

    public function pay(User $user, SaasInvoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }
}
