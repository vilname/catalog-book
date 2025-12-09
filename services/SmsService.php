<?php

declare(strict_types=1);

namespace app\services;

use Yii;
use yii\base\Component;
use app\components\RabbitMQ;

class SmsService extends Component
{
    private RabbitMQ $rabbitMQ;

    public function sendSms(string $phone, string $message, array $additionalData = []): bool
    {
        $data = [
            'phone' => $this->normalizePhone($phone),
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'service' => 'smspilot',
            'additional' => $additionalData,
        ];

        // В режиме эмуляции не отправляем в RabbitMQ, а просто логируем
        if (Yii::$app->params['smspilot']['emulationMode'] ?? true) {
            Yii::info("SMS эмуляция: {$phone} - {$message}", 'sms');
            return true;
        }

        return $this->getRabbitMQ()->sendMessage($data, 'sms');
    }

    public function sendNewBookNotification(string $phone, string $bookTitle, string $authorName): bool
    {
        $message = "Новая книга от {$authorName}: \"{$bookTitle}\". " .
            "Подробнее в каталоге книг.";

        return $this->sendSms($phone, $message, [
            'type' => 'new_book',
            'book_title' => $bookTitle,
            'author_name' => $authorName,
        ]);
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        if (strpos($phone, '+') !== 0 && strlen($phone) === 10) {
            $phone = '+7' . $phone;
        }

        return $phone;
    }

    private function getRabbitMQ(): RabbitMQ
    {
        if ($this->rabbitMQ === null) {
            $this->rabbitMQ = Yii::createObject([
                'class' => RabbitMQ::class,
                'host' => Yii::$app->params['rabbitmq']['host'] ?? 'localhost',
                'port' => Yii::$app->params['rabbitmq']['port'] ?? 5672,
                'user' => Yii::$app->params['rabbitmq']['user'] ?? 'admin',
                'password' => Yii::$app->params['rabbitmq']['password'] ?? 'admin123',
                'vhost' => Yii::$app->params['rabbitmq']['vhost'] ?? '/',
                'exchange' => Yii::$app->params['rabbitmq']['exchange'] ?? 'sms_exchange',
                'queue' => Yii::$app->params['rabbitmq']['queue'] ?? 'sms_queue',
            ]);
        }

        return $this->rabbitMQ;
    }
}