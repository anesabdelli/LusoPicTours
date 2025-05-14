<?php

namespace App\Repository;

use App\Entity\Service;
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
        $qb = $this->createQueryBuilder('s')
            ->where('s.isVisible = true')
            ->andWhere('s.isApproved = true');

        if ($filters->keywords) {
            $qb->andWhere('LOWER(s.title) LIKE :keywords OR LOWER(s.description) LIKE :keywords')
                ->setParameter('keywords', '%' . strtolower($filters->keywords) . '%');
        }

        if ($filters->location) {
            $qb->andWhere('LOWER(s.location) LIKE :location')
                ->setParameter('location', '%' . strtolower($filters->location) . '%');
        }

        if ($filters->serviceType) {
            $qb->andWhere('s.serviceType = :type')
                ->setParameter('type', $filters->serviceType);
        }

        if ($filters->minPrice !== null) {
            $qb->andWhere('s.price >= :minPrice')
                ->setParameter('minPrice', $filters->minPrice);
        }

        if ($filters->maxPrice !== null) {
            $qb->andWhere('s.price <= :maxPrice')
                ->setParameter('maxPrice', $filters->maxPrice);
        }

        // Sort handling
        switch ($filters->sortBy) {
            case 'price_asc':
                $qb->orderBy('s.price', 'ASC');
                break;
            case 'price_desc':
                $qb->orderBy('s.price', 'DESC');
                break;
            default:
                $qb->orderBy('s.id', 'DESC'); // Newest
                break;
        }

        return $qb;
    }


}
