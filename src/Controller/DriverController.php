<?php

namespace App\Controller;

use App\Entity\Driver;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DriverController
{
    #[Route('/driver/starters', name: 'driver_starters', methods: ['GET'])]
    public function listStarters(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ): Response {
        try {
            $drivers = $entityManager->getRepository(Driver::class)->findStartersWithTeam();

            $res = [];
            foreach ($drivers as $driver) {
                $res[] = [
                    'id'            => $driver->getId(),
                    'firstName'     => $driver->getFirstName(),
                    'lastName'      => $driver->getLastName(),
                    'licensePoints' => $driver->getLicensePoints(),
                    'status'        => $driver->getStatus(),
                    'startedAt'     => $driver->getStartedAt()->format('Y-m-d'),
                    'team'          => [
                        'id'     => $driver->getTeam()->getId(),
                        'name'   => $driver->getTeam()->getName(),
                        'engine' => $driver->getTeam()->getEngine()->getBrand(),
                    ],
                ];
            }

            return $this->json($res, 200);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return $this->json(['error' => 'Something went wrong'], 500);
        }
    }

    private function json(mixed $data, int $status): Response
    {
        return new Response(
            json_encode($data, JSON_UNESCAPED_UNICODE),
            $status,
            ['Content-Type' => 'application/json']
        );
    }
}