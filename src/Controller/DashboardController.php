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
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/device/{deviceId}/telemetry',
        summary: 'Retrieve telemetry logs for a device',
        parameters: [
            new OA\Parameter(
                name: 'deviceId',
                in: 'path',
                description: 'The unique device identifier',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Success - Returns telemetry logs list',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'deviceId', type: 'string', example: 'device-living-room'),
                        new OA\Property(property: 'name', type: 'string', example: 'Living Room'),
                        new OA\Property(property: 'status', type: 'string', example: 'online'),
                        new OA\Property(property: 'lastSeenAt', type: 'string', format: 'date-time', example: '2026-06-24T14:22:00+07:00'),
                        new OA\Property(
                            property: 'telemetry',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'temperature', type: 'number', format: 'float', example: 25.5),
                                    new OA\Property(property: 'humidity', type: 'number', format: 'float', example: 60.2),
                                    new OA\Property(property: 'recordedAt', type: 'string', example: '14:22:15')
                                ]
                            )
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Device not found',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'error', type: 'string', example: 'Device not found')
                    ]
                )
            )
        ]
    )]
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
    #[OA\Post(
        path: '/api/device/{deviceId}/command',
        summary: 'Dispatch an operational command to a device',
        parameters: [
            new OA\Parameter(
                name: 'deviceId',
                in: 'path',
                description: 'The unique device identifier',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'command', type: 'string', description: 'The command to execute (toggle-led, reboot, set-interval)', example: 'toggle-led'),
                    new OA\Property(property: 'interval', type: 'integer', description: 'Reporting interval in seconds (required only with set-interval)', example: 10)
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Command successfully published',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'Command "toggle-led" successfully published to iot/devices/device-living-room/command')
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid command payload',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'error', type: 'string', example: 'Invalid command payload')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Device not found',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'error', type: 'string', example: 'Device not found')
                    ]
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Failed to publish command via MQTT broker',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'error', type: 'string', example: 'Failed to publish command via MQTT: Connection refused')
                    ]
                )
            )
        ]
    )]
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
