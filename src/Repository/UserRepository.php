<?php

namespace App\Repository;

use App\Entity\User;
use App\Model\UsersFilterData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function findByRole(string $role): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
        SELECT * FROM "user"
        WHERE roles::text LIKE :role
    ';

        $stmt = $conn->prepare($sql);
        $stmt->bindValue('role', '%"' . $role . '"%');
        $resultSet = $stmt->executeQuery();

        $users = $resultSet->fetchAllAssociative();

        // Optionally hydrate as entities
        return $this->getEntityManager()
            ->getRepository(User::class)
            ->findBy(['id' => array_column($users, 'id')]);
    }

    public function findFilteredUsersForAdmin(UsersFilterData $filterData): QueryBuilder
    {
        $qb = $this->createQueryBuilder('u');

        if ($filterData->keywords) {
            $qb->andWhere(
                'LOWER(u.email) LIKE :keywords 
                OR LOWER(u.firstName) LIKE :keywords
                OR LOWER(u.lastName) LIKE :keywords'
            )
                ->setParameter('keywords', '%' . strtolower($filterData->keywords) . '%');
        }

        if ($filterData->email) {
            $qb->andWhere('u.email LIKE :email')
                ->setParameter('email', '%' . $filterData->email . '%');
        }

        if ($filterData->name) {
            $qb->andWhere('(LOWER(u.firstName) LIKE :name OR LOWER(u.lastName) LIKE :name)')
                ->setParameter('name', '%' . strtolower($filterData->name) . '%');
        }

        if ($filterData->isVerified !== null) {
            $qb->andWhere('u.isVerified = :isVerified')
                ->setParameter('isVerified', $filterData->isVerified);
        }
//  TODO find a solution or delete

//        if ($filterData->role) {
//            $qb->andWhere('CAST(u.roles AS TEXT) LIKE :role')
//                ->setParameter('role', '%"' . $filterData->role . '"%');
//        }
//  TODO : this goes to partials/userFilters/user_filters_admin.twig
//
//        <h3>Filter by Role</h3>
//        <div class="filter-group">
//            {{ form_label(filterForm.role, 'User Role') }}
//            {{ form_widget(filterForm.role) }}
//        </div>

        // Sorting
        switch ($filterData->sortBy) {
            case 'name_asc':
                $qb->orderBy('u.firstName', 'ASC')->addOrderBy('u.lastName', 'ASC');
                break;
            case 'name_desc':
                $qb->orderBy('u.firstName', 'DESC')->addOrderBy('u.lastName', 'DESC');
                break;
            case 'email_asc':
                $qb->orderBy('u.email', 'ASC');
                break;
            case 'email_desc':
                $qb->orderBy('u.email', 'DESC');
                break;
            default:
                $qb->orderBy('u.id', 'ASC');
                break;
        }

        // Note: You have a final return ordering by registrationDate DESC which overrides previous orderBy calls:
        // return $qb->orderBy('u.registrationDate', 'DESC');
        // This overrides your sorting! You should merge these or choose one.

        return $qb;
    }
}
