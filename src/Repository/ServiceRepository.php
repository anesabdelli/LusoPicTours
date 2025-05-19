<?php

namespace App\Repository;

use App\Entity\Service;
use App\Entity\User;
use App\Model\ServiceFilterData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

class ServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }

    public function findDistinctServiceTypes(): array
    {
        $qb = $this->createQueryBuilder('s')
            ->select('DISTINCT s.serviceType')
            ->where('s.isApproved = true')
            ->andWhere('s.isVisible = true')
            ->orderBy('s.serviceType', 'ASC');

        return array_column($qb->getQuery()->getResult(), 'serviceType');
    }

    public function findFilteredServicesForUser(ServiceFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);
        $qb->andWhere('s.isVisible = true')
            ->andWhere('s.isApproved = true');
        return $qb;
    }

    public function findFilteredServicesForPro(ServiceFilterData $filters, int $professionalId): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);
        $qb->andWhere('s.professionalProfile = :pro')
            ->setParameter('pro', $professionalId);

        if ($filters->isApproved !== null) {
            $qb->andWhere('s.isApproved = :approved')
                ->setParameter('approved', $filters->isApproved);
        }

        return $qb;
    }

    public function findFilteredServicesForAdmin(ServiceFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);

        // Apply visibility filter if specified
        if ($filters->isVisible !== null) {
            $qb->andWhere('s.isVisible = :visible')
                ->setParameter('visible', $filters->isVisible);
        }

        // Apply approval status filter if specified
        if ($filters->isApproved !== null) {
            $qb->andWhere('s.isApproved = :approved')
                ->setParameter('approved', $filters->isApproved);
        }
        return $qb;
    }

    private function createBaseQueryBuilder(ServiceFilterData $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.bookings', 'b')
            ->leftJoin('b.review', 'r', 'WITH', 'r.isApproved = true')
            ->groupBy('s.id');

        // Keywords
        if ($filters->keywords) {
            $qb->andWhere('LOWER(s.title) LIKE :keywords OR LOWER(s.description) LIKE :keywords')
                ->setParameter('keywords', '%' . strtolower($filters->keywords) . '%');
        }

        // Location
        if ($filters->location) {
            $qb->andWhere('LOWER(s.location) LIKE :location')
                ->setParameter('location', '%' . strtolower($filters->location) . '%');
        }

        // Service Type
        if ($filters->serviceType) {
            $qb->andWhere('s.serviceType = :type')
                ->setParameter('type', $filters->serviceType);
        }

        // Price Range
        if ($filters->minPrice !== null) {
            $qb->andWhere('s.price >= :minPrice')
                ->setParameter('minPrice', $filters->minPrice);
        }

        if ($filters->maxPrice !== null) {
            $qb->andWhere('s.price <= :maxPrice')
                ->setParameter('maxPrice', $filters->maxPrice);
        }

        // Duration (only for Pro filter)
        if ($filters->minDuration !== null) {
            $qb->andWhere('s.duration >= :minDuration')
                ->setParameter('minDuration', $filters->minDuration);
        }

        if ($filters->maxDuration !== null) {
            $qb->andWhere('s.duration <= :maxDuration')
                ->setParameter('maxDuration', $filters->maxDuration);
        }

        // Minimum Rating
        if ($filters->minRating !== null) {
            $qb->having('AVG(r.rating) >= :minRating')
                ->setParameter('minRating', $filters->minRating);
        }

        // Sorting
        switch ($filters->sortBy) {
            case 'price_asc':
                $qb->orderBy('s.price', 'ASC');
                break;
            case 'price_desc':
                $qb->orderBy('s.price', 'DESC');
                break;
            default:
                $qb->orderBy('s.id', 'DESC');
                break;
        }

        return $qb;
    }
    public function findServicesByProfessional(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.professionalProfile', 'pp')
            ->join('pp.userProfile', 'u')
            ->where('u = :user')
            ->andWhere('pp.status = true')
            ->andWhere('pp.isVisible = true')
            ->setParameter('user', $user)
            ->orderBy('s.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

}
