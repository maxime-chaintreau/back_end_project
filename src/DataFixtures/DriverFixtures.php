<?php

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class DriverFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $drivers = [
            'Mercedes-AMG Petronas' => [
                ['George', 'Russell', true, '2019-03-17'],
                ['Kimi', 'Antonelli', true, '2025-03-16'],
                ['Frederik', 'Vesti', false, '2024-03-02'],
            ],
            'Scuderia Ferrari' => [
                ['Charles', 'Leclerc', true, '2018-03-25'],
                ['Lewis', 'Hamilton', true, '2007-03-18'],
                ['Antonio', 'Giovinazzi', false, '2017-03-26'],
            ],
            'McLaren' => [
                ['Lando', 'Norris', true, '2019-03-17'],
                ['Oscar', 'Piastri', true, '2023-03-05'],
                ['Pato', "O'Ward", false, '2024-03-02'],
            ],
            'Aston Martin' => [
                ['Fernando', 'Alonso', true, '2001-03-04'],
                ['Lance', 'Stroll', true, '2017-03-26'],
                ['Felipe', 'Drugovich', false, '2023-03-05'],
            ],
            'Red Bull Racing' => [
                ['Max', 'Verstappen', true, '2015-03-15'],
                ['Isack', 'Hadjar', true, '2025-03-16'],
                ['Yuki', 'Tsunoda', false, '2021-03-28'],
            ],
        ];

        foreach ($drivers as $teamName => $teamDrivers) {
            $team = $manager->getRepository(Team::class)->findOneBy(['name' => $teamName]);

            if (!$team) {
                continue;
            }

            foreach ($teamDrivers as [$firstName, $lastName, $starter, $startedAt]) {
                $driver = new Driver();
                $driver->setFirstName($firstName);
                $driver->setLastName($lastName);
                $driver->setStarter($starter);
                $driver->setStartedAt(new \DateTime($startedAt));
                $driver->setLicensePoints(12);
                $driver->setStatus('active');
                $driver->setTeam($team);

                $manager->persist($driver);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            TeamFixtures::class,
        ];
    }
}