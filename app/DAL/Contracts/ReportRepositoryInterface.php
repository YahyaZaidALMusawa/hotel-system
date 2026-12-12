<?php

namespace App\DAL\Contracts;

interface ReportRepositoryInterface
{
    public function operationalAndFinancialSummary(string $fromDate, string $toDate): array;
}
