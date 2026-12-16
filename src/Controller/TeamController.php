<?php

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Team;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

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

            if (!is_array($body) || !isset($body['drivers']) || !is_array($body['drivers'])) {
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
                if (isset($data['licensePoints'])) {
                    $driver->setLicensePoints($data['licensePoints']);
                }
                if (isset($data['startedAt'])) {
                    $startedAt = \DateTime::createFromFormat('!Y-m-d', $data['startedAt']);

                    if (!$startedAt) {
                        return $this->json(['error' => 'startedAt must use the format YYYY-MM-DD'], 400);
                    }
                    $driver->setStartedAt($startedAt);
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
        } catch (\TypeError $exception) {
            $logger->error($exception->getMessage());
            return $this->json(['error' => 'Invalid data type in the body'], 400);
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
                'startedAt'     => $driver->getStartedAt()?->format('Y-m-d'),
            ];
        }

        return [
            'id'      => $team->getId(),
            'name'    => $team->getName(),
            'engine'  => $team->getEngine()->getBrand(),
            'drivers' => $drivers,
        ];
    }

    private function formatErrors(ConstraintViolationListInterface $errors): array
    {
        $res = [];
        foreach ($errors as $error) {
            $res[] = [
                'field'   => $error->getPropertyPath(),
                'message' => $error->getMessage(),
            ];
        }

        return $res;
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