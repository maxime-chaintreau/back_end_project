<?php

namespace App\DataFixtures;

use App\Entity\Engine;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class EngineFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $brands = ['Mercedes', 'Ferrari', 'Honda', 'Red Bull Ford'];

        foreach ($brands as $brand) {
            $engine = new Engine();
            $engine->setBrand($brand);

            $manager->persist($engine);
        }

        $manager->flush();
    }
}