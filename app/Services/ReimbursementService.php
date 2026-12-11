<?php

namespace App\Services;

class ReimbursementService
{
    public function validateLimit($category, $amount)
    {
        return true;
    }

    public function validateReceipt($file)
    {
        return true;
    }

    public function calculateTotal($requestId)
    {
        return 0;
    }

    public function markAsPaid($requestId)
    {
        return true;
    }
}

