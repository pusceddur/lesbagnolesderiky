<?php

namespace App\Repository;

use App\Entity\Car;
use App\Model\CarFilter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Car>
 */
class CarRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Car::class);
    }

    /**
     * @return Car[]
     */
    public function findByFilter(CarFilter $filter): array
    {
        $qb = $this->createQueryBuilder('c');

        if (null !== $filter->brand) {
            $qb->andWhere('c.brand = :brand')->setParameter('brand', $filter->brand);
        }

        if (null !== $filter->fuel) {
            $qb->andWhere('c.fuel = :fuel')->setParameter('fuel', $filter->fuel);
        }

        if (null !== $filter->kilometersMax) {
            $qb->andWhere('c.kilometers <= :kmMax')->setParameter('kmMax', $filter->kilometersMax);
        }

        if (null !== $filter->priceMin) {
            $qb->andWhere('c.price >= :priceMin')->setParameter('priceMin', $filter->priceMin);
        }

        if (null !== $filter->priceMax) {
            $qb->andWhere('c.price <= :priceMax')->setParameter('priceMax', $filter->priceMax);
        }

        [$field, $direction] = $filter->sort->orderBy();

        return $qb
            ->orderBy('c.'.$field, $direction)
            ->addOrderBy('c.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * The cars most recently added to the showroom (highest id first), for the home page.
     *
     * @return Car[]
     */
    public function findLatest(int $limit = 3): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return string[] distinct brands, alphabetical
     */
    public function findBrands(): array
    {
        return $this->createQueryBuilder('c')
            ->select('DISTINCT c.brand')
            ->orderBy('c.brand', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }
}
