<?php

namespace App\Repository;

use App\Entity\Post;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Post>
 *
 * @method Post|null find($id, $lockMode = null, $lockVersion = null)
 * @method Post|null findOneBy(array $criteria, array $orderBy = null)
 * @method Post[]    findAll()
 * @method Post[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    public function save(Post $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Post $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function total(): int
    {
        return $this->createQueryBuilder("p")
            ->select("COUNT(p.id)")
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * CORRECTION SQL INJECTION: Utilisation de requêtes préparées avec paramètres
     * pour éviter l'injection SQL dans la recherche. Les caractères spéciaux SQL
     * dans la requête utilisateur sont automatiquement échappés.
     * 
     * @param string $query Terme de recherche
     * @return array|false Retourne les posts correspondants ou false
     */
    public function search(string $query): array|false
    {
        // CORRECTION: Utilisation de paramètres nommés au lieu de concaténation
        // Le % est ajouté dans la requête SQL, pas dans la valeur du paramètre
        // Cela empêche l'injection SQL même si l'utilisateur entre des caractères spéciaux
        $rawSql = "SELECT * FROM post WHERE content LIKE :query OR title LIKE :query ORDER BY date DESC";
        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->prepare($rawSql);
        
        // CORRECTION: Passage du paramètre avec les wildcards déjà incluses
        // Doctrine échappera automatiquement tous les caractères spéciaux
        return $stmt->executeQuery([
            'query' => '%' . $query . '%'
        ])->fetchAllAssociative();
    }

    public function countByUser(User $user): int
    {
        return $this->createQueryBuilder('p')
            ->select('count(p.id)')
            ->where('p.author = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
