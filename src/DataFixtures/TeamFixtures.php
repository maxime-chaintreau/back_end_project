<?php

namespace App\DataFixtures;

use App\Entity\Engine;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class TeamFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $teams = [
            'Mercedes-AMG Petronas' => 'Mercedes',
            'Scuderia Ferrari'      => 'Ferrari',
            'McLaren'               => 'Mercedes',
            'Aston Martin'          => 'Honda',
            'Red Bull Racing'       => 'Red Bull Ford',
        ];

        foreach ($teams as $teamName => $brand) {
            $engine = $manager->getRepository(Engine::class)->findOneBy(['brand' => $brand]);

            if (!$engine) {
                continue;
            }

            $team = new Team();
            $team->setName($teamName);
            $team->setEngine($engine);

            $manager->persist($team);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            EngineFixtures::class,
        ];
    }
}