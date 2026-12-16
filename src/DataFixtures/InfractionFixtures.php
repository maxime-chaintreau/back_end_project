<?php

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class InfractionFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $driverRepository = $manager->getRepository(Driver::class);
        $teamRepository = $manager->getRepository(Team::class);

        $infractions = [
            ['Verstappen', null, 'Grand Prix de Bahreïn', 'Dépassement hors piste', '2026-04-12', 3, null],
            ['Verstappen', null, "Grand Prix d'Arabie Saoudite", 'Collision évitable', '2026-04-19', 5, 5000],
            ['Stroll', null, 'Grand Prix du Japon', 'Non-respect du drapeau jaune', '2026-03-29', 2, null],
            ['Hamilton', null, 'Grand Prix de Chine', 'Excès de vitesse dans la pit lane', '2026-03-15', null, 1500],
            [null, 'McLaren', 'Grand Prix du Japon', 'Unsafe release dans les stands', '2026-03-29', null, 10000],
            [null, 'Scuderia Ferrari', 'Grand Prix de Bahreïn', 'Couvre-feu du personnel non respecté', '2026-04-12', null, 20000],
        ];

        foreach ($infractions as [$lastName, $teamName, $race, $description, $date, $points, $fine]) {
            $infraction = new Infraction();
            $infraction->setRaceName($race);
            $infraction->setDescription($description);
            $infraction->setOccurredAt(new \DateTime($date));
            $infraction->setPenaltyPoints($points);
            $infraction->setFineAmount($fine);

            if ($lastName !== null) {
                $driver = $driverRepository->findOneBy(['lastName' => $lastName]);
                if (!$driver) {
                    continue;
                }
                $infraction->setDriver($driver);

                if ($points !== null) {
                    $driver->setLicensePoints($driver->getLicensePoints() - $points);
                }
            } else {
                $team = $teamRepository->findOneBy(['name' => $teamName]);
                if (!$team) {
                    continue;
                }
                $infraction->setTeam($team);
            }

            $manager->persist($infraction);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            DriverFixtures::class,
        ];
    }
}