<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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



//    /**
//     * @return Booking[] Returns an array of Booking objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Booking
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
