<?php

namespace App\Service;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\Exceptions\MqttClientException;

class MqttService
{
    private string $host;
    private int $port;
    private string $clientId;
    private ?string $username;
    private ?string $password;

    public function __construct(
        string $mqttHost,
        int $mqttPort,
        string $mqttClientId,
        ?string $mqttUsername = null,
        ?string $mqttPassword = null
    ) {
        $this->host = $mqttHost;
        $this->port = $mqttPort;
        $this->clientId = $mqttClientId;
        $this->username = $mqttUsername;
        $this->password = $mqttPassword;
    }

    /**
     * Creates and connects an instance of MqttClient.
     *
     * @param string|null $overrideClientId Optional client ID override to avoid collisions.
     * @throws MqttClientException
     */
    public function getClient(?string $overrideClientId = null): MqttClient
    {
        $clientId = $overrideClientId ?? ($this->clientId . '_' . uniqid());
        $client = new MqttClient($this->host, $this->port, $clientId);

        $settings = new ConnectionSettings();
        $settings->setKeepAliveInterval(60);

        if ($this->username !== null && trim($this->username) !== '') {
            $settings->setUsername($this->username);
        }
        if ($this->password !== null && trim($this->password) !== '') {
            $settings->setPassword($this->password);
        }

        $client->connect($settings, true);

        return $client;
    }

    /**
     * Publishes a message to a topic.
     *
     * @param string $topic The topic to publish to.
     * @param string $message The message payload.
     * @param int $qos The Quality of Service level (0, 1, or 2).
     * @param bool $retain Whether to retain the message on the broker.
     */
    public function publish(string $topic, string $message, int $qos = 0, bool $retain = false): void
    {
        try {
            $client = $this->getClient();
            $client->publish($topic, $message, $qos, $retain);
            $client->disconnect();
        } catch (MqttClientException $e) {
            // Log or handle exception accordingly
            throw new \RuntimeException(sprintf('Failed to publish MQTT message: %s', $e->getMessage()), 0, $e);
        }
    }
}
