<?php

namespace App\Controller;

use App\Entity\Device;
use App\Entity\Telemetry;
use App\Service\MqttService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private MqttService $mqttService;

    public function __construct(EntityManagerInterface $entityManager, MqttService $mqttService)
    {
        $this->entityManager = $entityManager;
        $this->mqttService = $mqttService;
    }

    #[Route('/', name: 'app_dashboard')]
    public function index(): Response
    {
        $deviceRepository = $this->entityManager->getRepository(Device::class);
        $devices = $deviceRepository->findAll();

        return $this->render('dashboard/index.html.twig', [
            'devices' => $devices,
        ]);
    }

    #[Route('/api/device/{deviceId}/telemetry', name: 'app_api_device_telemetry', methods: ['GET'])]
    public function getTelemetry(string $deviceId): JsonResponse
    {
        $deviceRepository = $this->entityManager->getRepository(Device::class);
        $device = $deviceRepository->findOneBy(['deviceId' => $deviceId]);

        if (!$device) {
            return new JsonResponse(['error' => 'Device not found'], Response::HTTP_NOT_FOUND);
        }

        $telemetryRepository = $this->entityManager->getRepository(Telemetry::class);
        $readings = $telemetryRepository->findLastReadings($device, 20);

        $telemetryData = [];
        foreach ($readings as $reading) {
            $telemetryData[] = [
                'temperature' => $reading->getTemperature(),
                'humidity' => $reading->getHumidity(),
                'recordedAt' => $reading->getRecordedAt()->format('H:i:s'),
            ];
        }

        return new JsonResponse([
            'deviceId' => $device->getDeviceId(),
            'name' => $device->getName(),
            'status' => $device->getStatus(),
            'lastSeenAt' => $device->getLastSeenAt() ? $device->getLastSeenAt()->format('c') : null,
            'telemetry' => $telemetryData,
        ]);
    }

    #[Route('/api/device/{deviceId}/command', name: 'app_api_device_command', methods: ['POST'])]
    public function sendCommand(string $deviceId, Request $request): JsonResponse
    {
        $deviceRepository = $this->entityManager->getRepository(Device::class);
        $device = $deviceRepository->findOneBy(['deviceId' => $deviceId]);

        if (!$device) {
            return new JsonResponse(['error' => 'Device not found'], Response::HTTP_NOT_FOUND);
        }

        $content = json_decode($request->getContent(), true);
        if (!$content || !isset($content['command'])) {
            return new JsonResponse(['error' => 'Invalid command payload'], Response::HTTP_BAD_REQUEST);
        }

        $command = $content['command'];
        $payload = ['command' => $command];

        if ($command === 'set-interval') {
            if (!isset($content['interval']) || !is_numeric($content['interval'])) {
                return new JsonResponse(['error' => 'Reporting interval must be a number'], Response::HTTP_BAD_REQUEST);
            }
            $payload['interval'] = (int) $content['interval'];
        }

        $commandTopic = sprintf('iot/devices/%s/command', $deviceId);

        try {
            $this->mqttService->publish($commandTopic, json_encode($payload), 1);
            return new JsonResponse([
                'success' => true,
                'message' => sprintf('Command "%s" successfully published to %s', $command, $commandTopic),
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => sprintf('Failed to publish command via MQTT: %s', $e->getMessage()),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
