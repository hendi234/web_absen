<?php

namespace App\Services;

class KasbonService
{
    public function calculateMaxLoan($user)
    {
        return 0;
    }

    public function calculateInstallment($amount, $tenor)
    {
        return 0;
    }

    public function getRemainingBalance($loanId)
    {
        return 0;
    }

    public function registerLoan($userId, $amount)
    {
        return true;
    }

    public function markInstallmentPaid($loanId)
    {
        return true;
    }
}

