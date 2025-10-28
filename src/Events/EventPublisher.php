<?php

namespace CompanyName\Microservices\Events;

use CompanyName\Microservices\Events\Contracts\DomainEvent;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Channel\AMQPChannel;

class EventPublisher
{
    private AMQPStreamConnection $connection;
    private AMQPChannel $channel;
    private string $exchangeName;

    public function __construct(
        string $host = 'rabbitmq',
        int $port = 5672,
        string $user = 'guest',
        string $password = 'guest',
        string $exchangeName = 'microservices.events'
    ) {
        $this->exchangeName = $exchangeName;
        $this->connection = new AMQPStreamConnection($host, $port, $user, $password);
        $this->channel = $this->connection->channel();
        
        // Declare exchange
        $this->channel->exchange_declare(
            $this->exchangeName,
            'topic',
            false,
            true, // durable
            false
        );
    }

    public function publish(DomainEvent $event): void
    {
        try {
            $routingKey = $this->getRoutingKey($event);
            $message = new AMQPMessage(
                json_encode($event->toArray()),
                [
                    'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                    'content_type' => 'application/json',
                    'correlation_id' => $event->getCorrelationId(),
                    'timestamp' => time(),
                ]
            );

            $this->channel->basic_publish($message, $this->exchangeName, $routingKey);

            Log::info('Event published successfully', [
                'event_name' => $event->getEventName(),
                'routing_key' => $routingKey,
                'correlation_id' => $event->getCorrelationId(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to publish event', [
                'event_name' => $event->getEventName(),
                'error' => $e->getMessage(),
                'correlation_id' => $event->getCorrelationId(),
            ]);

            throw $e;
        }
    }

    public function publishBatch(array $events): void
    {
        foreach ($events as $event) {
            $this->publish($event);
        }
    }

    private function getRoutingKey(DomainEvent $event): string
    {
        $eventName = $event->getEventName();
        $parts = explode('\\', $eventName);
        $className = end($parts);
        
        // Convert CamelCase to snake_case
        $routingKey = strtolower(preg_replace('/([a-z])([A-Z])/', '$1.$2', $className));
        
        return "events.{$routingKey}";
    }

    public function __destruct()
    {
        if (isset($this->channel)) {
            $this->channel->close();
        }
        if (isset($this->connection)) {
            $this->connection->close();
        }
    }
}
