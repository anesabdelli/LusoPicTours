<?php
// src/Repository/PaymentRepository.php

namespace App\Repository;

use App\Entity\Payment;
use App\Entity\User;
use App\Model\PaymentFilterData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    private function createBaseQueryBuilder(PaymentFilterData $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.booking', 'b')
            ->leftJoin('b.service', 's')
            ->leftJoin('b.client', 'c')
            ->leftJoin('s.professionalProfile', 'pp')
            ->leftJoin('pp.userProfile', 'u')
            ->addSelect('b', 's', 'c', 'pp', 'u');

        if ($filters->paymentMethod) {
            $qb->andWhere('p.method = :method')
                ->setParameter('method', $filters->paymentMethod);
        }

        if ($filters->status) {
            $qb->andWhere('p.status = :status')
                ->setParameter('status', $filters->status);
        }

        if ($filters->startDate) {
            $start = (clone $filters->startDate)->setTime(0, 0, 0);
            $qb->andWhere('p.date >= :startDate')
                ->setParameter('startDate', $start);
        }

        if ($filters->endDate) {
            $end = (clone $filters->endDate)->setTime(23, 59, 59);
            $qb->andWhere('p.date <= :endDate')
                ->setParameter('endDate', $end);
        }

        if ($filters->minAmount !== null) {
            $qb->andWhere('p.amount >= :minAmount')
                ->setParameter('minAmount', $filters->minAmount);
        }

        if ($filters->maxAmount !== null) {
            $qb->andWhere('p.amount <= :maxAmount')
                ->setParameter('maxAmount', $filters->maxAmount);
        }

        if ($filters->serviceTitle) {
            $qb->andWhere('LOWER(s.title) LIKE :serviceTitle')
                ->setParameter('serviceTitle', '%' . strtolower($filters->serviceTitle) . '%');
        }

        return $qb;
    }

    public function findFilteredPaymentsForUser(User $user, PaymentFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);

        $qb->andWhere('b.client = :user')
            ->setParameter('user', $user);

        $qb->orderBy('p.date', 'DESC');

        return $qb;
    }

    public function findFilteredPaymentsForProfessional(User $user, PaymentFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);

        $qb->andWhere('u = :user')
            ->setParameter('user', $user);

        if ($filters->client) {
            $qb->andWhere('b.client = :client')
                ->setParameter('client', $filters->client);
        }

        if ($filters->service) {
            $qb->andWhere('s = :service')
                ->setParameter('service', $filters->service);
        }

        $qb->orderBy('p.date', 'DESC');

        return $qb;
    }

    public function findFilteredPaymentsForAdmin(PaymentFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);

        if ($filters->professionalEmail) {
            $qb->andWhere('pp.id = :proId')
                ->setParameter('proId', $filters->professionalEmail);
        }

        if ($filters->clientId) {
            $qb->andWhere('c.id = :clientId')
                ->setParameter('clientId', $filters->clientId);
        }

        $qb->orderBy('p.date', 'DESC');

        return $qb;
    }
}
