<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use function PHPUnit\Framework\returnArgument;

/**
 * @extends ServiceEntityRepository<User>
 *
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(User $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function total(): int
    {
        return $this->createQueryBuilder("u")
            ->select("COUNT(u.id)")
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', \get_class($user)));
        }

        $user->setPassword($newHashedPassword);

        $this->save($user, true);
    }

    /**
     * CORRECTION SQL INJECTION: Utilisation de requêtes préparées avec paramètres
     * pour éviter l'injection SQL. Les paramètres sont automatiquement échappés
     * par Doctrine, rendant impossible l'injection de code SQL malveillant.
     * 
     * @param string $email Email de l'utilisateur
     * @param string $password Mot de passe en clair (sera hashé)
     * @return false|array Retourne les données utilisateur ou false si non trouvé
     */
    public function getUserLogin(string $email, string $password): false|array
    {
        $hashedPassword = md5($password);
        
        // CORRECTION: Utilisation de paramètres nommés dans la requête préparée
        // Les valeurs $email et $hashedPassword sont automatiquement échappées
        // et ne peuvent plus être interprétées comme du code SQL
        $rawSql = "SELECT * FROM user WHERE email = :email AND password = :password LIMIT 1";
        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->prepare($rawSql);
        
        // CORRECTION: Passage des paramètres via un tableau associatif
        // Doctrine s'occupe de l'échappement automatique
        return $stmt->executeQuery([
            'email' => $email,
            'password' => $hashedPassword
        ])->fetchAssociative();
    }
}
