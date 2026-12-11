<?php

namespace App\Services;

use Carbon\Carbon;

class PayrollCalculationService
{
    public function calculateGross($user, $periode)
    {
        return 0;
    }

    public function calculateAllowance($user)
    {
        return 0;
    }

    public function calculateDeduction($user)
    {
        return 0;
    }

    public function calculateOvertime($user, $periode)
    {
        $employe = $user instanceof \App\Models\Employe ? $user : ($user->employe ?? null);
        if (!$employe) {
            return 0;
        }

        // Ambil rentang periode lembur (jika $periode berupa string Y-m atau array/objek)
        $startDate = is_string($periode) ? Carbon::parse($periode)->startOfMonth()->toDateString() : now()->startOfMonth()->toDateString();
        $endDate = is_string($periode) ? Carbon::parse($periode)->endOfMonth()->toDateString() : now()->endOfMonth()->toDateString();

        // Hanya hitung lembur yang disetujui (status = 'approved') dan kompensasinya dibayar uang ('paid')
        $totalHours = (float) \App\Models\OvertimeRequest::where('employes_id', $employe->id)
            ->where('status', 'approved')
            ->where('compensation_type', 'paid')
            ->whereBetween('overtime_date', [$startDate, $endDate])
            ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(NULLIF(calculated_hours, 0), overtime_duration)'));

        if ($totalHours <= 0) {
            return 0;
        }

        // Rumus 3.5.1: ((Basic Salary + Tunjangan Makan + Tunjangan Transport) / hari kerja / 8) x total jam lembur
        $basicSalary = (float) ($employe->basic_salary ?? $employe->gaji_pokok ?? 0);
        $mealAllowance = (float) ($employe->tunjangan_makan ?? 0);
        $transportAllowance = (float) ($employe->tunjangan_transport ?? 0);
        $workDays = 21; // Standar hari kerja bulanan

        return app(\App\Services\OvertimeService::class)->calculateOvertimePay(
            $basicSalary,
            $mealAllowance,
            $transportAllowance,
            $totalHours,
            $workDays
        );
    }

    public function calculateTax($gross, $ptkp)
    {
        return 0;
    }

    public function calculateBpjs($gross)
    {
        return 0;
    }

    public function calculateKasbonInstallment($user)
    {
        return 0;
    }

    public function calculateNet($user)
    {
        return 0;
    }

    public function splitByDivision()
    {
        return [];
    }
}

