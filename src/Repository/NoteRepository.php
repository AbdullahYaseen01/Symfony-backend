<?php
declare(strict_types=1);

namespace App\Repository;

use App\Entity\Note;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Note|null find($id, $lockMode = null, $lockVersion = null)
 * @method Note|null findOneBy(array $criteria, array $orderBy = null)
 * @method Note[]    findAll()
 * @method Note[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /**
     * @return Note[]
     */
    public function findByUserWithFilters(User $user, ?string $search, ?string $status, ?string $category): array
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.user = :user')
            ->setParameter('user', $user)
            ->orderBy('n.createdAt', 'DESC');

        if ($search !== null && $search !== '') {
            $qb
                ->andWhere('LOWER(n.title) LIKE :search OR LOWER(n.content) LIKE :search')
                ->setParameter('search', '%' . strtolower($search) . '%');
        }

        if ($status !== null && $status !== '') {
            $qb
                ->andWhere('n.status = :status')
                ->setParameter('status', $status);
        }

        if ($category !== null && $category !== '') {
            $qb
                ->andWhere('n.category = :category')
                ->setParameter('category', $category);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return string[]
     */
    public function findDistinctCategoriesForUser(User $user): array
    {
        $qb = $this->createQueryBuilder('n')
            ->select('DISTINCT n.category')
            ->andWhere('n.user = :user')
            ->setParameter('user', $user)
            ->orderBy('n.category', 'ASC');

        $results = $qb->getQuery()->getScalarResult();

        return array_map(static function (array $row): string {
            return (string) $row['category'];
        }, $results);
    }
}

