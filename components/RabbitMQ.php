<?php

declare(strict_types=1);

namespace app\components;

use PhpAmqpLib\Channel\AMQPChannel;
use yii\base\Component;
use yii\base\InvalidConfigException;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMQ extends Component
{
    public string $host = 'localhost';

    public int $port = 5672;

    public string $user = 'guest';

    public string $password = 'guest';

    public string $vhost = '/';

    public string $exchange = 'sms_exchange';

    public string $queue = 'sms_queue';

    public string $exchangeType = 'direct';

    private AMQPStreamConnection $connection;

    private AMQPChannel $channel;

    public function init(): void
    {
        parent::init();

        if (!class_exists('PhpAmqpLib\Connection\AMQPStreamConnection')) {
            throw new InvalidConfigException(
                'Для работы с RabbitMQ необходимо установить php-amqplib: ' .
                'composer require php-amqplib/php-amqplib'
            );
        }
    }

    protected function getConnection(): AMQPStreamConnection
    {
        if ($this->connection === null) {
            try {
                $this->connection = new AMQPStreamConnection(
                    $this->host,
                    $this->port,
                    $this->user,
                    $this->password,
                    $this->vhost,
                    false,
                    'AMQPLAIN',
                    null,
                    'en_US',
                    3.0,
                    3.0,
                    null,
                );
            } catch (\Exception $e) {
                throw new InvalidConfigException(
                    'Не удалось подключиться к RabbitMQ: ' . $e->getMessage()
                );
            }
        }

        return $this->connection;
    }

    protected function getChannel(): AMQPChannel
    {
        if ($this->channel === null) {
            try {
                $connection = $this->getConnection();
                $this->channel = $connection->channel();

                // Объявляем exchange
                $this->channel->exchange_declare(
                    $this->exchange,
                    $this->exchangeType,
                    false, // passive
                    true,  // durable
                    false  // auto_delete
                );

                // Объявляем очередь
                $this->channel->queue_declare(
                    $this->queue,
                    false, // passive
                    true,  // durable
                    false, // exclusive
                    false, // auto_delete
                    false  // nowait
                );

                // Привязываем очередь к exchange
                $this->channel->queue_bind(
                    $this->queue,
                    $this->exchange,
                    'sms' // routing_key
                );

                \Yii::info("Канал RabbitMQ создан. Exchange: {$this->exchange}, Queue: {$this->queue}", 'rabbitmq');

            } catch (\Exception $e) {
                throw new InvalidConfigException(
                    'Не удалось создать канал RabbitMQ: ' . $e->getMessage()
                );
            }
        }

        return $this->channel;
    }

    public function sendMessage(array $data, string $routingKey = 'sms'): bool
    {
        try {
            $channel = $this->getChannel();

            $messageBody = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            // Для версии 2.x используем delivery_mode = 2 для persistent сообщений
            $message = new AMQPMessage(
                $messageBody,
                [
                    'content_type' => 'application/json',
                    'delivery_mode' => 2, // persistent сообщение
                    'timestamp' => time(),
                ]
            );

            $channel->basic_publish(
                $message,
                $this->exchange,
                $routingKey
            );

            \Yii::info("Сообщение отправлено в RabbitMQ. Routing key: {$routingKey}", 'rabbitmq');
            \Yii::debug("Тело сообщения: {$messageBody}", 'rabbitmq');

            return true;
        } catch (\Exception $e) {
            \Yii::error("Ошибка отправки в RabbitMQ: " . $e->getMessage(), 'rabbitmq');
            \Yii::error("Stack trace: " . $e->getTraceAsString(), 'rabbitmq');
            return false;
        }
    }

    public function testConnection(): bool
    {
        try {
            $connection = $this->getConnection();
            $channel = $connection->channel();
            $channel->close();
            return true;
        } catch (\Exception $e) {
            \Yii::error("Тест соединения RabbitMQ провален: " . $e->getMessage(), 'rabbitmq');
            return false;
        }
    }

    public function getQueueInfo(): ?array
    {
        try {
            $channel = $this->getChannel();

            $queueInfo = $channel->queue_declare(
                $this->queue,
                true,
                true,
                false,
                false,
            );

            return [
                'queue_name' => $queueInfo[0],
                'message_count' => $queueInfo[1],
                'consumer_count' => $queueInfo[2],
            ];
        } catch (\Exception $e) {
            \Yii::error("Ошибка получения информации об очереди: " . $e->getMessage(), 'rabbitmq');
            return null;
        }
    }

    public function close(): void
    {
        try {
            if ($this->channel !== null) {
                $this->channel->close();
            }

            if ($this->connection !== null) {
                $this->connection->close();
            }
        } catch (\Exception $e) {
            \Yii::error("Ошибка при закрытии соединения RabbitMQ: " . $e->getMessage(), 'rabbitmq');
        }
    }

    public function __destruct()
    {
        $this->close();
    }
}