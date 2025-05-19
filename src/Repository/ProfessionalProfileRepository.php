<?php

namespace App\Repository;

use App\Entity\ProfessionalProfile;
use App\Model\ProfessionalProfileFilterData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

class ProfessionalProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProfessionalProfile::class);
    }

    public function findFilteredProfilesForAdmin(ProfessionalProfileFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);

        if ($filters->isVisible !== null) {
            $qb->andWhere('p.isVisible = :visible')
                ->setParameter('visible', $filters->isVisible);
        }

        if ($filters->isApproved !== null) {
            $qb->andWhere('p.status = :approved')
                ->setParameter('approved', $filters->isApproved);
        }

        return $qb;
    }

    public function findFilteredProfilesForUser(ProfessionalProfileFilterData $filters): QueryBuilder
    {
        $qb = $this->createBaseQueryBuilder($filters);

        // Only visible and approved profiles for users
        $qb->andWhere('p.isVisible = true')
            ->andWhere('p.status = true');

        return $qb;
    }

    private function createBaseQueryBuilder(ProfessionalProfileFilterData $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->select('p', 'u')
            ->leftJoin('p.userProfile', 'u');

        if ($filters->keywords) {
            $qb->andWhere(
                'LOWER(u.email) LIKE :keywords 
                 OR LOWER(p.bio) LIKE :keywords 
                 OR LOWER(u.firstName) LIKE :keywords
                 OR LOWER(u.lastName) LIKE :keywords'
            )
                ->setParameter('keywords', '%' . strtolower($filters->keywords) . '%');
        }

        if ($filters->location) {
            $qb->andWhere('LOWER(p.activityLocation) LIKE :location')
                ->setParameter('location', '%' . strtolower($filters->location) . '%');
        }

        // Sorting
        switch ($filters->sortBy) {
            case 'email_asc':
                $qb->orderBy('u.email', 'ASC');
                break;
            case 'email_desc':
                $qb->orderBy('u.email', 'DESC');
                break;
            default:
                $qb->orderBy('p.id', 'ASC');
                break;
        }

        return $qb;
    }
}
