# PHP IoT MQTT Dashboard Monitor

![Luminous IoT Simulation (GIF)](docs/luminous-iot-simulation.gif)

## Overview
This repository is a real-time IoT telemetry monitor dashboard built using the **Symfony PHP framework**, **MQTT protocol**, and a **MySQL database**. It demonstrates how to integrate high-frequency publish-subscribe MQTT messaging with a traditional relational database, creating a responsive web application dashboard.

The project features a background subscriber listener daemon, a hardware simulator CLI script, and a **Luminous IoT** styling configuration built with **Tailwind CSS v4** and compiled using **Webpack Encore** and **pnpm**.

---

## 1. Conceptual Architecture

### HTTP vs. MQTT
Traditional web applications rely on the **HTTP protocol** which uses a synchronous **Request-Response** pattern. While HTTP is excellent for document exchange and RESTful CRUD operations, it is sub-optimal for IoT telemetry streams:
* **HTTP Overhead**: Every HTTP request includes large headers (cookies, user-agents, accept types), which wastes bandwidth on resource-constrained microcontrollers.
* **Polling Latency**: For real-time updates, clients must continually poll the server (HTTP GET requests), wasting server resources.
* **Device Control**: A web server cannot easily push an operational command (like toggling an LED) to a device sitting behind a firewall or NAT router.

**MQTT (Message Queuing Telemetry Transport)** solves this by utilizing a lightweight **Publish-Subscribe** pattern:
* **Minimal Payload**: MQTT headers are as small as 2 bytes, preserving bandwidth and power.
* **Broker-Mediated**: Clients connect to a central **MQTT Broker** (e.g., EMQX, Mosquito). Instead of polling, they subscribe to hierarchical **topics** (like `iot/telemetry/device-1`) and receive messages instantly when published.
* **Bidirectional Control**: Web servers can act as HTTP-to-MQTT bridges, publishing commands to topics that target devices subscribe to, enabling instant device reactions.

---

## 2. System Architecture

```mermaid
graph TD
    subgraph IoT Hardware Space
        A["Device Simulator CLI<br>(Command Line)"]
    end

    subgraph Messaging Broker
        B{"MQTT Broker<br>(broker.emqx.io)"}
    end

    subgraph Symfony Application Backend
        C["Subscriber Daemon CLI<br>(Persistent Process)"]
        D[("MySQL Database")]
        E["Symfony Controllers<br>(HTTP & API Endpoints)"]
    end

    subgraph Client Browser
        F["Web Dashboard<br>(Tailwind v4 & Chart.js)"]
    end

    %% Telemetry Stream
    A -->|1. Publishes Telemetry <br> topic: iot/telemetry/device_id| B
    B -->|2. Relays Telemetry <br> topic: iot/telemetry/+| C
    C -->|3. Persists Records via Doctrine| D

    %% Telemetry GUI Rendering
    F -->|4. HTTP GET Polls API <br> /api/device/device_id/telemetry| E
    E -->|5. Queries Database| D
    E -->|6. JSON Telemetry Array| F

    %% Bidirectional Hardware Control
    F -->|7. HTTP POST Actions <br> /api/device/device_id/command| E
    E -->|8. Publishes Command <br> topic: iot/commands/device_id| B
    B -->|9. Delivers Command| A
```

---

## 3. Features

* **Control Center Sidebar**:
  * **Interactive Node Grid**: Responsive card grid of connected IoT devices displaying their unique IDs, custom names, and live online/offline heartbeat badges.
  * **Hardware Operations Card**: Responsive controls to dispatch remote commands (Indicator LED switch, Reboot Node trigger, and telemetry Reporting Interval configuration).
* **Live Telemetry Outputs**:
  * **Real-Time Gauges**: Temperature and humidity metrics displaying active device reports, styled with warning threshold overrides.
  * **Timeline Stream Chart**: Live dynamic time-series line chart (built on Chart.js) visualizing historical temperature and humidity graphs.
* **MQTT Daemon Listener**: Command-line process that subscribes to the broker and logs reports directly to MySQL.
* **Hardware Device Simulator**: CLI script simulating an active physical sensor node, reporting telemetry and responding to broker commands in real time.
* **Modern Asset Pipeline**: Built using Tailwind CSS v4 and compile-staged through Webpack Encore and pnpm.

---

## 4. Project Structure

```
(root)
├───.agents                  # AI coding assistant configuration
├───assets                   # Frontend assets
│   ├───styles
│   │   └───app.css          # Tailwind imports & custom classes
│   └───dashboard.js         # Compiled ES6 dashboard module & Chart.js
├───config                   # Symfony configuration files
│   ├───packages             # Package specific yaml configs
│   ├───bundles.php          # Registered bundles
│   └───services.yaml        # Wired service container definitions
├───migrations               # Doctrine database schema migrations
├───public                   # Public folder (entry point)
│   └───build                # Webpack Encore compiled output files
├───src                      # PHP Source files
│   ├───Command              # CLI Command classes
│   │   ├───MqttSimulateDeviceCommand.php  # Sensor mock simulator
│   │   └───MqttSubscribeCommand.php       # Daemon broker subscriber
│   ├───Controller
│   │   └───DashboardController.php        # GUI and REST API endpoints
│   ├───Entity
│   │   ├───Device.php       # Device state entity class
│   │   └───Telemetry.php    # Telemetry data entity class
│   ├───Repository           # Doctrine repository classes
│   └───Service
│       └───MqttService.php  # wrapper wrapper class for php-mqtt/client
├───templates                # Twig template layout views
│   ├───base.html.twig       # Main base layout wrapper
│   └───dashboard
│       └───index.html.twig  # Responsive dashboard template markup
├───composer.json            # PHP dependencies manifest
├───package.json             # NPM dependencies manifest
├───postcss.config.mjs       # PostCSS config with Tailwind plugins
└───webpack.config.js        # Webpack Encore compiler configuration
```

---

## 5. REST API Documentation (OpenAPI/Swagger)

This project features self-generating interactive API documentation via **NelmioApiDocBundle** parsed from OpenAPI attributes on controller endpoints.

### Interactive Swagger Console
When the web server is running locally, you can access the interactive Swagger UI directly in your browser:
```
http://localhost:8000/api/doc
```
This console provides details on all endpoints, payload property definitions, query validation, and allows other developers to easily invoke mock test requests against your live development server.

---

## 6. Getting Started

### Prerequisites
* **PHP 8.2** or higher (with `ctype` and `iconv` extensions enabled)
* **Composer**
* **pnpm** (or `npm`/`yarn` package managers)
* **MySQL** Server (v8.0+ recommended)
* Connection to the internet (to reach the default public broker `broker.emqx.io`)

### Installation

1. Clone the repository:
   ```bash
   git clone https://github.com/FarrelAD/PHP-IoT-MQTT.git
   cd PHP-IoT-MQTT
   ```

2. Install backend PHP dependencies:
   ```bash
   composer install
   ```

3. Install frontend Node dependencies:
   ```bash
   pnpm install
   ```

### Configuration

#### Local Environment Configuration
Create a `.env.local` file in the project root directory. Do not commit this file to version control. Replace your database credentials:
```env
DATABASE_URL="mysql://db_user:db_password@127.0.0.1:3306/php_iot_mqtt?serverVersion=8.0.32&charset=utf8mb4"
```

Configure your MQTT broker defaults in the base `.env` file if you are utilizing a private broker instead of the public EMQX server:
```env
MQTT_BROKER_HOST=broker.emqx.io
MQTT_BROKER_PORT=1883
MQTT_CLIENT_ID=php_iot_mqtt_client
MQTT_USERNAME=
MQTT_PASSWORD=
```

#### Run Database Migrations
Create the database tables schema by executing:
```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
```

---

## 7. Usage

To run the application locally, you will need to open four separate terminal windows:

### Terminal 1: Compile Assets
Run Webpack Encore to compile stylesheets and build the Javascript bundles:
```bash
pnpm run dev-server
# or run a one-time build: pnpm run dev
```

### Terminal 2: Run Symfony Web Server
Start the local development server:
```bash
symfony server:start
# or fallback to php: php -S localhost:8000 -t public
```
Open your browser and navigate to `http://localhost:8000` (or `http://localhost:8000/dashboard`).

### Terminal 3: Run the Subscriber Daemon
Start the persistent CLI process that listens to the MQTT broker and logs telemetry to your database:
```bash
php bin/console app:mqtt:subscribe
```

### Terminal 4: Run the Device Simulator
Start a simulated IoT device that sends periodic updates and listens to operations commands:
```bash
php bin/console app:mqtt:simulate-device device-living-room
```
*Note*: You can run multiple instances of the simulator in new terminals by passing a different name parameter (e.g. `device-bedroom`, `device-kitchen`). The dashboard will dynamically append them to the Node Grid.

---

## 8. Production Deployment Considerations

When moving this setup into production, keep the following guidelines in mind:

### 1. Persistent Daemon Management
The subscriber daemon command `app:mqtt:subscribe` is designed to run indefinitely. In production, you must ensure that this command:
1. Starts automatically when the server boots.
2. Restarts immediately if it encounters a database timeout, networking issue, or crash.

The industry-standard tool to manage this is **Supervisor** (or `systemd`). Below is an example Supervisor config file:
```ini
# /etc/supervisor/conf.d/php-mqtt-subscriber.conf
[program:php-mqtt-subscriber]
command=php /var/www/html/bin/console app:mqtt:subscribe --env=prod
directory=/var/www/html
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/supervisor/mqtt-subscriber-stdout.log
stderr_logfile=/var/log/supervisor/mqtt-subscriber-stderr.log
```

### 2. Assets Production Compilation
Before deploying your application code, build and minify your stylesheets and script bundles:
```bash
pnpm run build
```

### 3. Production Environment Config
Ensure you configure `APP_ENV=prod` and dump your configuration files for production:
```bash
composer dump-env prod
```

### 4. Graceful Shutdown & Signal Handling
The subscriber command implements Symfony's [SignalableCommandInterface](src/Command/MqttSubscribeCommand.php). When the daemon receives a termination signal (`SIGINT` from `Ctrl+C` or `SIGTERM` when a process manager stops it), it:
1. Interrupts the active MQTT socket connection loop.
2. Disconnects cleanly from the MQTT broker.
3. Releases database connections and exits.

> [!NOTE]
> System signal handling relies on the PHP `pcntl` extension. On platforms where `pcntl` is not supported (such as Windows), Symfony's signal handlers degrade gracefully, ignoring signals without crashing the process.

### 5. Asynchronous Command Offloading
In the default configuration, executing device commands publishes directly to MQTT synchronously inside the HTTP controller [DashboardController::sendCommand()](src/Controller/DashboardController.php#L178). If you have high traffic or frequent commands, opening a socket on every request is inefficient. You can optimize this with:
* **Option A: FastCGI Finish Request (Simpler & Zero Infrastructure)**
  If running under PHP-FPM, call the native `fastcgi_finish_request()` function inside the controller after parsing input. This flushes the JSON response to the user's browser immediately and terminates the HTTP connection. The PHP process then executes the synchronous MQTT publish in the background without keeping the user waiting.
* **Option B: Database Outbox Pattern**
  Write the command to an `outbox_commands` database table inside the controller transaction. Have your already-running subscriber daemon query this table periodically (e.g., every second or on loop tick) and dispatch the command. This is reliable, maintains transactional consistency, and uses your existing MySQL DB.
* **Option C: Symfony Messenger (Enterprise Queue)**
  Use the built-in Symfony Messenger bundle to dispatch command messages to an external broker (Redis/RabbitMQ) and process them asynchronously in background queue workers.

### 6. Real-Time Client Communication (SSE vs WebSockets)
The web client dashboard currently uses HTTP Short Polling inside [dashboard.js](assets/dashboard.js) to fetch new telemetry every 3 seconds. To transition to a push-based architecture, consider:
1. **Server-Sent Events (SSE) via Mercure (Recommended for PHP)**
   SSE provides unidirectional server-to-client streaming over HTTP/2. Because holding connections open blocks standard PHP-FPM workers, integrate **Symfony Mercure**. The PHP backend publishes updates to a Mercure Hub via simple HTTP POST requests, and the Hub maintains open TCP connections to browser clients.
2. **WebSockets (Full Duplex)**
   Provides bidirectional real-time communication. This requires running an asynchronous PHP runtime (like Swoole, RoadRunner, or ReactPHP) or running a Node.js socket server alongside your PHP application.

---

## License
This project is open-source and available under the MIT License. Feel free to modify and use it as a learning resource.

## Star History

<a href="https://www.star-history.com/#FarrelAD/PHP-IoT-MQTT&type=date&legend=top-left">
 <picture>
   <source media="(prefers-color-scheme: dark)" srcset="https://api.star-history.com/svg?repos=FarrelAD/PHP-IoT-MQTT&type=date&theme=dark&legend=top-left" />
   <source media="(prefers-color-scheme: light)" srcset="https://api.star-history.com/svg?repos=FarrelAD/PHP-IoT-MQTT&type=date&legend=top-left" />
   <img alt="Star History Chart" src="https://api.star-history.com/svg?repos=FarrelAD/PHP-IoT-MQTT&type=date&legend=top-left" />
 </picture>
</a>
