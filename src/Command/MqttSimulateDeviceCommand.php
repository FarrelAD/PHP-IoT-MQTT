<?php

namespace App\Command;

use App\Service\MqttService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use PhpMqtt\Client\Exceptions\MqttClientException;

#[AsCommand(
    name: 'app:mqtt:simulate-device',
    description: 'Simulates a mock IoT device that publishes telemetry and receives control commands.',
)]
class MqttSimulateDeviceCommand extends Command
{
    private MqttService $mqttService;

    public function __construct(MqttService $mqttService)
    {
        parent::__construct();
        $this->mqttService = $mqttService;
    }

    protected function configure(): void
    {
        $this
            ->addArgument('deviceId', InputArgument::OPTIONAL, 'The ID of the device to simulate', 'device-living-room');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $deviceId = $input->getArgument('deviceId');

        $io->title(sprintf('IoT Device Simulator: %s', $deviceId));

        $statusTopic = sprintf('iot/devices/%s/status', $deviceId);
        $telemetryTopic = sprintf('iot/devices/%s/telemetry', $deviceId);
        $commandTopic = sprintf('iot/devices/%s/command', $deviceId);

        // State parameters
        $ledOn = false;
        $publishInterval = 5; // seconds
        $lastPublishTime = 0;
        $loopStartedAt = microtime(true);

        try {
            // Create a custom client for this simulated device
            $client = $this->mqttService->getClient('sim_' . $deviceId);
            $io->success(sprintf('Simulated device "%s" connected to broker.', $deviceId));
        } catch (\Exception $e) {
            $io->error(sprintf('Could not connect to MQTT broker: %s', $e->getMessage()));
            return Command::FAILURE;
        }

        // 1. Publish initial status: online
        try {
            $client->publish($statusTopic, json_encode(['status' => 'online']), 1, true);
            $io->writeln(sprintf('<comment>[Device Status]</comment> Published "online" status to <info>%s</info>', $statusTopic));
        } catch (MqttClientException $e) {
            $io->error(sprintf('Failed to publish initial status: %s', $e->getMessage()));
            return Command::FAILURE;
        }

        // 2. Subscribe to control commands
        $client->subscribe($commandTopic, function (string $topic, string $message) use ($io, $client, $statusTopic, $deviceId, &$ledOn, &$publishInterval) {
            $io->section(sprintf('[Incoming Command] Received on %s', $topic));
            $io->text(sprintf('Payload: %s', $message));

            $data = json_decode($message, true);
            if ($data === null) {
                $io->error('Command payload is not valid JSON.');
                return;
            }

            $command = $data['command'] ?? '';

            switch ($command) {
                case 'toggle-led':
                    $ledOn = !$ledOn;
                    $io->writeln(sprintf('<info>[Device State] LED is now %s</info>', $ledOn ? 'ON (Green)' : 'OFF'));
                    break;

                case 'set-interval':
                    $newInterval = isset($data['interval']) ? (int) $data['interval'] : 5;
                    if ($newInterval < 1) {
                        $newInterval = 1;
                    }
                    $publishInterval = $newInterval;
                    $io->writeln(sprintf('<info>[Device State] Telemetry reporting interval set to %d seconds</info>', $publishInterval));
                    break;

                case 'reboot':
                    $io->writeln('<error>[Device State] Rebooting device...</error>');
                    // Publish offline status
                    $client->publish($statusTopic, json_encode(['status' => 'offline']), 1, true);
                    $io->writeln('Going offline...');
                    
                    // Simulate reboot duration
                    sleep(2);
                    
                    // Publish online status again
                    $client->publish($statusTopic, json_encode(['status' => 'online']), 1, true);
                    $io->writeln('<info>Reboot complete. Back online.</info>');
                    break;

                default:
                    $io->warning(sprintf('Unknown command: %s', $command));
            }
        });

        $io->info(sprintf('Simulating telemetry reporting. Interval: %d seconds.', $publishInterval));
        $io->comment(sprintf('Listening for commands on topic: "%s"', $commandTopic));
        $io->comment('Press Ctrl+C to terminate simulator.');

        // 3. Telemetry loop
        try {
            while (true) {
                // Run the client loop once to check for incoming commands (non-blocking)
                $client->loopOnce($loopStartedAt, true);

                $now = time();
                if ($now - $lastPublishTime >= $publishInterval) {
                    $lastPublishTime = $now;

                    // Generate realistic mock sensor readings (random walk around 24°C and 55%)
                    $temperature = 22.0 + (mt_rand(0, 40) / 10); // 22.0°C to 26.0°C
                    $humidity = 50.0 + mt_rand(0, 20); // 50% to 70%

                    $payload = json_encode([
                        'temperature' => round($temperature, 1),
                        'humidity' => round($humidity, 1),
                        'led_status' => $ledOn ? 'on' : 'off',
                        'timestamp' => date('c'),
                    ]);

                    $client->publish($telemetryTopic, $payload, 0);
                    $io->writeln(sprintf('[%s] Telemetry published -> Temp: %.1f°C | Hum: %.1f%% | LED: %s', date('H:i:s'), $temperature, $humidity, $ledOn ? 'ON' : 'OFF'));
                }

                // Small delay to prevent high CPU utilization
                usleep(50000); // 50ms
            }
        } catch (\Exception $e) {
            $io->error(sprintf('Error during simulation loop: %s', $e->getMessage()));
            // Try publishing offline status on crash
            try {
                $client->publish($statusTopic, json_encode(['status' => 'offline']), 1, true);
            } catch (\Exception) {}
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
