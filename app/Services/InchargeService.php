<?php
// app/Services/InchargeService.php

namespace App\Services;

use App\Models\SectorInchargeAssignment;
use App\Repositories\InchargeReportRepository;
use App\Services\AuditService;
use Exception;

class InchargeService
{
    private InchargeReportRepository $reportRepo;

    public function __construct()
    {
        $this->reportRepo = new InchargeReportRepository();
    }

    public function assignIncharge(array $data, int $userId = 1): int
    {
        $data['created_by'] = $userId;
        $assignmentId = SectorInchargeAssignment::create($data);

        AuditService::log(
            'INCHARGE_ASSIGNMENT',
            'SectorInchargeAssignment',
            (string)$assignmentId,
            "Declared Officer ID #{$data['officer_id']} as Sector Incharge for Sector ID #{$data['sector_id']} starting {$data['effective_from']}."
        );

        return $assignmentId;
    }

    public function closeInchargeAssignment(int $id, string $effectiveTo, ?string $reason = null, int $userId = 0): bool
    {
        $success = SectorInchargeAssignment::closeAssignment($id, $effectiveTo, $reason, $userId);

        if ($success) {
            AuditService::log(
                'INCHARGE_CLOSED',
                'SectorInchargeAssignment',
                (string)$id,
                "Closed Sector Incharge Assignment ID #{$id} effective {$effectiveTo}."
            );
        }

        return $success;
    }

    public function updateInchargeAssignment(int $id, array $data, int $userId = 1): bool
    {
        $success = SectorInchargeAssignment::updateAssignment($id, $data, $userId);

        if ($success) {
            AuditService::log(
                'INCHARGE_UPDATED',
                'SectorInchargeAssignment',
                (string)$id,
                "Updated Sector Incharge Assignment ID #{$id} for Officer ID #{$data['officer_id']} in Sector ID #{$data['sector_id']}."
            );
        }

        return $success;
    }

    public function getAllCurrentIncharges(?string $onDate = null): array
    {
        return SectorInchargeAssignment::getAllCurrentIncharges($onDate);
    }

    public function getSectorHistory(int $sectorId): array
    {
        return SectorInchargeAssignment::getSectorHistory($sectorId);
    }

    public function getOfficerInchargeHistory(int $officerId): array
    {
        return SectorInchargeAssignment::getOfficerInchargeHistory($officerId);
    }

    public function getInchargePerformanceReport(
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $sectorId = null,
        ?int $circleId = null,
        array|int|null $officerIds = null,
        ?string $sort = 'circle_sector_perf',
        int $page = 1,
        int $perPage = 25
    ): array {
        return $this->reportRepo->getInchargePerformanceReport($dateFrom, $dateTo, $sectorId, $circleId, $officerIds, $sort, $page, $perPage);
    }

    public function getTopIncharges(int $limit = 5, array $filters = []): array
    {
        return $this->reportRepo->getTopIncharges($limit, $filters);
    }
}