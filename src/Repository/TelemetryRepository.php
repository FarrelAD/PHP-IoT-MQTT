<?php

namespace App\Repository;

use App\Entity\Device;
use App\Entity\Telemetry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Telemetry>
 */
class TelemetryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Telemetry::class);
    }

    /**
     * Finds the latest telemetry readings for a device, returned in ascending order of recordedAt
     * so it can be directly plotted on a timeline chart.
     *
     * @return Telemetry[]
     */
    public function findLastReadings(Device $device, int $limit = 20): array
    {
        $readings = $this->createQueryBuilder('t')
            ->andWhere('t.device = :device')
            ->setParameter('device', $device)
            ->orderBy('t.recordedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_reverse($readings);
    }
}
