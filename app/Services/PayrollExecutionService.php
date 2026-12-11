<?php

namespace App\Services;

class PayrollExecutionService
{
    public function prepareTransferBatch($periodeId)
    {
        return [];
    }

    public function validateAllAccounts($batch)
    {
        return true;
    }

    public function executeTransfer($batch)
    {
        return true;
    }

    public function uploadTransferProof($file)
    {
        return true;
    }

    public function markPayrollPaid($periodeId)
    {
        return true;
    }
}

