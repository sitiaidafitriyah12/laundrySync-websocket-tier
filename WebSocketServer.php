<?php

require_once __DIR__ . '/vendor/autoload.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Loop;
use React\Socket\SocketServer;

class LaundryWebSocket implements MessageComponentInterface
{
    protected $clients;

    public function __construct()
    {
        $this->clients = new SplObjectStorage();
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients[$conn] = null;

        echo "Client terhubung: "
            . $conn->resourceId . PHP_EOL;
    }

    public function onMessage(
        ConnectionInterface $from,
        $msg
    ) {
        // Notifikasi berasal dari REST API
    }

    public function broadcast($msg)
    {
        $data = json_decode($msg, true);

        if (!is_array($data)
            || !isset($data['type'])
            || !in_array($data['type'], [
                'layanan_updated',
                'transaksi_updated'
            ], true)) {
            return;
        }

        $message = json_encode([
            'type' => $data['type']
        ]);

        echo "Broadcast notifikasi: "
            . $data['type'] . PHP_EOL;

        foreach ($this->clients as $client) {
            $client->send($message);
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        unset($this->clients[$conn]);

        echo "Client terputus: "
            . $conn->resourceId . PHP_EOL;
    }

    public function onError(
        ConnectionInterface $conn,
        Exception $e
    ) {
        echo "Error: "
            . $e->getMessage() . PHP_EOL;

        $conn->close();
    }
}

$loop = Loop::get();

$laundry = new LaundryWebSocket();

// WebSocket untuk Java Swing
$webSocket = new SocketServer(
    '127.0.0.1:8085',
    [],
    $loop
);

$server = new IoServer(
    new HttpServer(
        new WsServer($laundry)
    ),
    $webSocket,
    $loop
);

// TCP untuk menerima notifikasi REST API
$notificationSocket = new SocketServer(
    '127.0.0.1:8086',
    [],
    $loop
);

$notificationSocket->on(
    'connection',
    function ($connection) use ($laundry) {

        $buffer = '';

        $connection->on(
            'data',
            function ($data) use (
                &$buffer,
                $connection,
                $laundry
            ) {
                $buffer .= $data;

                if (strlen($buffer) > 4096) {
                    $connection->close();
                    return;
                }

                if (strpos($buffer, "\n") !== false) {

                    $message = trim(
                        explode("\n", $buffer, 2)[0]
                    );

                    $laundry->broadcast($message);

                    $connection->end();
                }
            }
        );
    }
);

echo "====================================\n";
echo " LaundrySync WebSocket Server\n";
echo " WebSocket Port : 8085\n";
echo " Notification Port : 8086\n";
echo " Menunggu koneksi client...\n";
echo "====================================\n";

$server->run();