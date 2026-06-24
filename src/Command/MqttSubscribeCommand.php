<?php

namespace App\Command;

use App\Entity\Device;
use App\Entity\Telemetry;
use App\Service\MqttService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\SignalableCommandInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use PhpMqtt\Client\Exceptions\MqttClientException;
use PhpMqtt\Client\MqttClient;

#[AsCommand(
    name: 'app:mqtt:subscribe',
    description: 'Starts the background worker that subscribes to IoT device telemetry and status topics.',
)]
class MqttSubscribeCommand extends Command implements SignalableCommandInterface
{
    private MqttService $mqttService;
    private EntityManagerInterface $entityManager;
    private ?MqttClient $client = null;
    private ?SymfonyStyle $io = null;

    public function __construct(MqttService $mqttService, EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->mqttService = $mqttService;
        $this->entityManager = $entityManager;
    }

    public function getSubscribedSignals(): array
    {
        return [SIGINT, SIGTERM];
    }

    public function handleSignal(int $signal, int|false $previousExitCode = 0): int|false
    {
        if ($this->io) {
            $this->io->newLine();
            $this->io->warning(sprintf('Received termination signal %d. Shutting down gracefully...', $signal));
        }

        if ($this->client) {
            $this->client->interrupt();
        }

        return false;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->io = $io;
        $io->title('MQTT Subscriber Daemon Started');

        try {
            // We use a custom Client ID for the subscriber to avoid collisions
            $this->client = $this->mqttService->getClient('php_iot_subscriber');
            $io->success('Connected to MQTT Broker.');
        } catch (\Exception $e) {
            $io->error(sprintf('Could not connect to MQTT broker: %s', $e->getMessage()));
            return Command::FAILURE;
        }

        // 1. Subscribe to status topic: iot/devices/+/status
        $this->client->subscribe('iot/devices/+/status', function (string $topic, string $message) use ($io) {
            $io->section(sprintf('Received status on topic: %s', $topic));
            $io->text(sprintf('Payload: %s', $message));

            try {
                $parts = explode('/', $topic);
                if (count($parts) < 3) {
                    $io->warning('Invalid status topic format.');
                    return;
                }
                $deviceId = $parts[2];

                $data = json_decode($message, true);
                $status = $data['status'] ?? 'unknown';

                $this->updateDeviceStatus($deviceId, $status);
                $io->writeln(sprintf('<info>Updated status of device "%s" to "%s"</info>', $deviceId, $status));
            } catch (\Exception $e) {
                $io->error(sprintf('Error processing status message: %s', $e->getMessage()));
            }
        });

        // 2. Subscribe to telemetry topic: iot/devices/+/telemetry
        $this->client->subscribe('iot/devices/+/telemetry', function (string $topic, string $message) use ($io) {
            $io->section(sprintf('Received telemetry on topic: %s', $topic));
            $io->text(sprintf('Payload: %s', $message));

            try {
                $parts = explode('/', $topic);
                if (count($parts) < 3) {
                    $io->warning('Invalid telemetry topic format.');
                    return;
                }
                $deviceId = $parts[2];

                $data = json_decode($message, true);
                if ($data === null) {
                    $io->error('Payload is not valid JSON.');
                    return;
                }

                $temperature = isset($data['temperature']) ? (float) $data['temperature'] : null;
                $humidity = isset($data['humidity']) ? (float) $data['humidity'] : null;

                if ($temperature === null || $humidity === null) {
                    $io->warning('Telemetry payload missing temperature or humidity.');
                    return;
                }

                $this->saveTelemetry($deviceId, $temperature, $humidity);
                $io->writeln(sprintf('<info>Saved telemetry for device "%s": Temp=%s, Hum=%s</info>', $deviceId, $temperature, $humidity));
            } catch (\Exception $e) {
                $io->error(sprintf('Error processing telemetry message: %s', $e->getMessage()));
            }
        });

        $io->info('Listening for MQTT messages on "iot/devices/+/status" and "iot/devices/+/telemetry"... Press Ctrl+C to stop.');

        try {
            // Starts the loop that handles receiving messages.
            $this->client->loop(true);
        } catch (MqttClientException $e) {
            $io->error(sprintf('MQTT Loop error occurred: %s', $e->getMessage()));
            return Command::FAILURE;
        }

        // Clean up connections gracefully on exit
        try {
            if ($this->client) {
                $this->client->disconnect();
                $io->success('Disconnected cleanly from MQTT Broker.');
            }
        } catch (\Exception $e) {
            // Suppress disconnect errors during cleanup if broker connection was already broken
        }

        return Command::SUCCESS;
    }

    private function updateDeviceStatus(string $deviceId, string $status): void
    {
        $deviceRepository = $this->entityManager->getRepository(Device::class);
        $device = $deviceRepository->findOneBy(['deviceId' => $deviceId]);

        if (!$device) {
            $device = new Device();
            $device->setDeviceId($deviceId);
            $device->setName(ucfirst(str_replace('-', ' ', $deviceId)));
            $this->entityManager->persist($device);
        }

        $device->setStatus($status);
        $device->setLastSeenAt(new \DateTime());

        $this->entityManager->flush();
        // Clear EntityManager to free memory in long-running processes
        $this->entityManager->clear();
    }

    private function saveTelemetry(string $deviceId, float $temperature, float $humidity): void
    {
        $deviceRepository = $this->entityManager->getRepository(Device::class);
        $device = $deviceRepository->findOneBy(['deviceId' => $deviceId]);

        // If device does not exist yet, auto-register it
        if (!$device) {
            $device = new Device();
            $device->setDeviceId($deviceId);
            $device->setName(ucfirst(str_replace('-', ' ', $deviceId)));
            $device->setStatus('online');
            $device->setLastSeenAt(new \DateTime());
            $this->entityManager->persist($device);
        } else {
            // Update connection timestamp and status
            $device->setStatus('online');
            $device->setLastSeenAt(new \DateTime());
        }

        $telemetry = new Telemetry();
        $telemetry->setDevice($device);
        $telemetry->setTemperature($temperature);
        $telemetry->setHumidity($humidity);
        $telemetry->setRecordedAt(new \DateTime());

        $this->entityManager->persist($telemetry);
        $this->entityManager->flush();

        // Clear EntityManager to free memory in long-running processes
        $this->entityManager->clear();
    }
}
