<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\User;
use App\Model\BookingFilterData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * Récupère toutes les réservations des services appartenant à un prestataire donné.
     *
     * @param User $pro Le prestataire (utilisateur lié à un profil professionnel)
     * @return Booking[] Liste des réservations associées
     */
    public function findBookingsForProfessional(User $pro): array
    {
        return $this->createQueryBuilder('b')
            ->join('b.service', 's')
            ->join('s.professionalProfile', 'p')
            ->where('p.userProfile = :pro')  // Utilisation de userProfile ici
            ->setParameter('pro', $pro)
            ->getQuery()
            ->getResult();
    }

    /**
     * Build a base QueryBuilder for a user’s bookings, then apply filters.
     */
    public function findFilteredBookingsForUser(BookingFilterData $filters, User $user): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b')
            ->join('b.service', 's')
            ->where('b.client = :user')
            ->setParameter('user', $user)
            ->groupBy('b.id');

        // generic keyword → matches service title or description
        if ($filters->keywords) {
            $qb->andWhere('LOWER(s.title) LIKE :kw OR LOWER(s.description) LIKE :kw')
                ->setParameter('kw', '%'.strtolower($filters->keywords).'%');
        }

        // generic location → matches service location
        if ($filters->location) {
            $qb->andWhere('LOWER(s.location) LIKE :loc')
                ->setParameter('loc', '%'.strtolower($filters->location).'%');
        }

        // booking‑specific
        if ($filters->status) {
            $qb->andWhere('b.status = :status')
                ->setParameter('status', $filters->status);
        }
        if ($filters->fromDate) {
            $qb->andWhere('b.bookingDate >= :fromDate')
                ->setParameter('fromDate', $filters->fromDate->setTime(0,0,0));
        }
        if ($filters->toDate) {
            $qb->andWhere('b.bookingDate <= :toDate')
                ->setParameter('toDate', $filters->toDate->setTime(23,59,59));
        }

        // Sorting
        switch ($filters->sortBy) {
            case 'oldest':
                $qb->orderBy('b.bookingDate', 'ASC');
                break;
            case 'status':
                $qb->orderBy('b.status', 'ASC');
                break;
            default:
                $qb->orderBy('b.bookingDate', 'DESC');
        }

        return $qb;
    }

    public function findFilteredBookingsForPro(BookingFilterData $filters, User $pro): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b')
            ->join('b.service', 's')
            ->join('b.client', 'u')
            ->join('s.professionalProfile', 'p')
            ->where('p.userProfile = :pro')
            ->setParameter('pro', $pro)
            ->groupBy('b.id');

        // client email filter
        if ($filters->clientEmail) {
            $qb->andWhere('LOWER(u.email) LIKE :email')
                ->setParameter('email', '%'.strtolower($filters->clientEmail).'%');
        }

        // reuse generic booking filters
        if ($filters->status) {
            $qb->andWhere('b.status = :status')
                ->setParameter('status', $filters->status);
        }
        if ($filters->fromDate) {
            $qb->andWhere('b.bookingDate >= :fromDate')
                ->setParameter('fromDate', $filters->fromDate->setTime(0,0,0));
        }
        if ($filters->toDate) {
            $qb->andWhere('b.bookingDate <= :toDate')
                ->setParameter('toDate', $filters->toDate->setTime(23,59,59));
        }

        switch ($filters->sortBy) {
            case 'oldest':
                $qb->orderBy('b.bookingDate', 'ASC'); break;
            case 'status':
                $qb->orderBy('b.status', 'ASC'); break;
            default:
                $qb->orderBy('b.bookingDate', 'DESC');
        }

        return $qb;
    }

    public function findByAdminFilters(BookingFilterData $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b')
            ->join('b.service', 's')
            ->join('s.professionalProfile', 'p')
            ->join('b.client', 'client')
            ->join('p.userProfile', 'pro')
            ->groupBy('b.id');

        // Keyword: matches service title or description
        if ($filters->keywords) {
            $qb->andWhere('LOWER(s.title) LIKE :kw OR LOWER(s.description) LIKE :kw')
                ->setParameter('kw', '%'.strtolower($filters->keywords).'%');
        }

        // Location: matches service location
        if ($filters->location) {
            $qb->andWhere('LOWER(s.location) LIKE :loc')
                ->setParameter('loc', '%'.strtolower($filters->location).'%');
        }

        // Booking status
        if ($filters->status) {
            $qb->andWhere('b.status = :status')
                ->setParameter('status', $filters->status);
        }

        // Date range
        if ($filters->fromDate) {
            $qb->andWhere('b.bookingDate >= :fromDate')
                ->setParameter('fromDate', $filters->fromDate->setTime(0, 0, 0));
        }
        if ($filters->toDate) {
            $qb->andWhere('b.bookingDate <= :toDate')
                ->setParameter('toDate', $filters->toDate->setTime(23, 59, 59));
        }

        // Admin-specific filters
        if (!empty($filters->client)) {
            $qb->andWhere('b.client = :client')
                ->setParameter('client', $filters->client);
        }
        if (!empty($filters->professional)) {
            $qb->andWhere('p.userProfile = :pro')
                ->setParameter('pro', $filters->professional);
        }
        if (!empty($filters->service)) {
            $qb->andWhere('b.service = :service')
                ->setParameter('service', $filters->service);
        }

        // Sorting
        switch ($filters->sortBy) {
            case 'oldest':
                $qb->orderBy('b.bookingDate', 'ASC'); break;
            case 'status':
                $qb->orderBy('b.status', 'ASC'); break;
            default:
                $qb->orderBy('b.bookingDate', 'DESC');
        }

        return $qb;
    }

}
