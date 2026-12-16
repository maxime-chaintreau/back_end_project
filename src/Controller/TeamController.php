<?php

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Service\DriverSuspension;

class TeamController
{
    #[Route('/team/{id}/drivers', name: 'team_drivers', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function showTeamDrivers(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
        int $id
    ): Response {
        try {
            $team = $entityManager->getRepository(Team::class)->find($id);

            if (!$team) {
                return $this->json(['error' => 'No team found for id ' . $id], 404);
            }

            return $this->json($this->teamToArray($team), 200);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return $this->json(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route('/team/{id}/drivers', name: 'update_team_drivers', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function updateTeamDrivers(
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        LoggerInterface $logger,
        Request $request,
        int $id
    ): Response {
        try {
            $team = $entityManager->getRepository(Team::class)->find($id);

            if (!$team) {
                return $this->json(['error' => 'No team found for id ' . $id], 404);
            }

            $body = json_decode($request->getContent(), true);

            if (!isset($body['drivers']) || !is_array($body['drivers'])) {
                return $this->json(['error' => 'The body must contain a "drivers" array'], 400);
            }

            foreach ($body['drivers'] as $data) {
                if (isset($data['id'])) {
                    $driver = $entityManager->getRepository(Driver::class)->find($data['id']);
                    if (!$driver) {
                        return $this->json(['error' => 'No driver found for id ' . $data['id']], 404);
                    }
                } else {
                    $driver = new Driver();
                    $entityManager->persist($driver);
                }

                $team->addDriver($driver);

                if (isset($data['firstName'])) {
                    $driver->setFirstName($data['firstName']);
                }
                if (isset($data['lastName'])) {
                    $driver->setLastName($data['lastName']);
                }
                if (isset($data['starter'])) {
                    $driver->setStarter($data['starter']);
                }
                if (isset($data['startedAt'])) {
                    $driver->setStartedAt(new \DateTime($data['startedAt']));
                }

                $errors = $validator->validate($driver);
                if (count($errors) > 0) {
                    return $this->json(['errors' => $this->formatErrors($errors)], 400);
                }
            }

            $errors = $validator->validate($team);
            if (count($errors) > 0) {
                return $this->json(['errors' => $this->formatErrors($errors)], 400);
            }

            $entityManager->flush();

            return $this->json($this->teamToArray($team), 200);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return $this->json(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route('/infraction', name: 'create_infraction', methods: ['POST'])]
    public function createInfraction(
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        LoggerInterface $logger,
        Request $request,
        DriverSuspension $driverSuspension
    ): Response {
        try {
            $body = json_decode($request->getContent(), true);

            $infraction = new Infraction();
            $infraction->setRaceName($body['raceName'] ?? '');
            $infraction->setDescription($body['description'] ?? '');
            $infraction->setOccurredAt(new \DateTime($body['occurredAt'] ?? 'now'));
            $infraction->setPenaltyPoints($body['penaltyPoints'] ?? null);
            $infraction->setFineAmount($body['fineAmount'] ?? null);

            if (isset($body['driverId'])) {
                $driver = $entityManager->getRepository(Driver::class)->find($body['driverId']);
                if (!$driver) {
                    return $this->json(['error' => 'No driver found for id ' . $body['driverId']], 404);
                }
                $infraction->setDriver($driver);
            }

            if (isset($body['teamId'])) {
                $team = $entityManager->getRepository(Team::class)->find($body['teamId']);
                if (!$team) {
                    return $this->json(['error' => 'No team found for id ' . $body['teamId']], 404);
                }
                $infraction->setTeam($team);
            }

            $errors = $validator->validate($infraction);
            if (count($errors) > 0) {
                return $this->json(['errors' => $this->formatErrors($errors)], 400);
            }

            $driver = $infraction->getDriver();
            if ($driver !== null && $infraction->getPenaltyPoints() !== null) {
                if ($infraction->getPenaltyPoints() > $driver->getLicensePoints()) {
                    return $this->json(['error' => 'Only ' . $driver->getLicensePoints() . ' points left on this license'], 409);
                }
                $driver->setLicensePoints($driver->getLicensePoints() - $infraction->getPenaltyPoints());

                $driverSuspension->checkSuspension($driver);
            }

            $entityManager->persist($infraction);
            $entityManager->flush();

            return $this->json($this->infractionToArray($infraction), 201);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return $this->json(['error' => 'Something went wrong'], 500);
        }
    }

    #[Route('/infraction', name: 'infraction_list', methods: ['GET'])]
    public function listInfractions(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
        Request $request
    ): Response {
        try {
            $teamId = $request->query->get('team');
            $driverId = $request->query->get('driver');
            $date = $request->query->get('date');

            $infractions = $entityManager->getRepository(Infraction::class)->findByFilters(
                $teamId !== null ? (int) $teamId : null,
                $driverId !== null ? (int) $driverId : null,
                $date !== null ? new \DateTime($date) : null
            );

            $res = [];
            foreach ($infractions as $infraction) {
                $res[] = $this->infractionToArray($infraction);
            }

            return $this->json($res, 200);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return $this->json(['error' => 'Something went wrong'], 500);
        }
    }

    private function teamToArray(Team $team): array
    {
        $drivers = [];
        foreach ($team->getDrivers() as $driver) {
            $drivers[] = [
                'id'            => $driver->getId(),
                'firstName'     => $driver->getFirstName(),
                'lastName'      => $driver->getLastName(),
                'starter'       => $driver->isStarter(),
                'licensePoints' => $driver->getLicensePoints(),
                'status'        => $driver->getStatus(),
            ];
        }

        return [
            'id'      => $team->getId(),
            'name'    => $team->getName(),
            'engine'  => $team->getEngine()->getBrand(),
            'drivers' => $drivers,
        ];
    }

    private function infractionToArray(Infraction $infraction): array
    {
        $driver = $infraction->getDriver();
        $team = $infraction->getTeam();

        return [
            'id'            => $infraction->getId(),
            'raceName'      => $infraction->getRaceName(),
            'description'   => $infraction->getDescription(),
            'occurredAt'    => $infraction->getOccurredAt()->format('Y-m-d'),
            'penaltyPoints' => $infraction->getPenaltyPoints(),
            'fineAmount'    => $infraction->getFineAmount(),
            'driver'        => $driver ? $driver->getFirstName() . ' ' . $driver->getLastName() : null,
            'team'          => $team ? $team->getName() : null,
        ];
    }

    private function formatErrors(ConstraintViolationListInterface $errors): array
    {
        $res = [];
        foreach ($errors as $error) {
            $res[] = ['field' => $error->getPropertyPath(), 'message' => $error->getMessage()];
        }

        return $res;
    }

    private function json(mixed $data, int $status): Response
    {
        return new Response(json_encode($data, JSON_UNESCAPED_UNICODE), $status, ['Content-Type' => 'application/json']);
    }
}