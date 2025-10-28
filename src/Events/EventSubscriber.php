<?php

namespace CompanyName\Microservices\Events;

use CompanyName\Microservices\Events\Contracts\DomainEvent;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;

class EventSubscriber
{
    private AMQPStreamConnection $connection;
    private AMQPChannel $channel;
    private string $exchangeName;
    private string $queueName;
    private array $handlers = [];

    public function __construct(
        string $host = 'rabbitmq',
        int $port = 5672,
        string $user = 'guest',
        string $password = 'guest',
        string $exchangeName = 'microservices.events',
        string $queueName = 'microservices.events.queue'
    ) {
        $this->exchangeName = $exchangeName;
        $this->queueName = $queueName;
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

        // Declare queue
        $this->channel->queue_declare(
            $this->queueName,
            false,
            true, // durable
            false,
            false
        );
    }

    public function subscribe(string $eventName, callable $handler): void
    {
        $this->handlers[$eventName] = $handler;
        
        $routingKey = $this->getRoutingKey($eventName);
        
        // Bind queue to exchange
        $this->channel->queue_bind($this->queueName, $this->exchangeName, $routingKey);
        
        Log::info('Event subscription registered', [
            'event_name' => $eventName,
            'routing_key' => $routingKey,
            'queue_name' => $this->queueName,
        ]);
    }

    public function startListening(): void
    {
        Log::info('Starting event listener', [
            'queue_name' => $this->queueName,
            'handlers_count' => count($this->handlers),
        ]);

        $callback = function (AMQPMessage $message) {
            try {
                $this->handleMessage($message);
            } catch (\Exception $e) {
                Log::error('Error handling message', [
                    'error' => $e->getMessage(),
                    'message_body' => $message->getBody(),
                ]);
                
                // Reject message and requeue
                $message->nack(false, true);
            }
        };

        $this->channel->basic_qos(null, 1, null);
        $this->channel->basic_consume(
            $this->queueName,
            '',
            false,
            false,
            false,
            false,
            $callback
        );

        while ($this->channel->is_consuming()) {
            $this->channel->wait();
        }
    }

    private function handleMessage(AMQPMessage $message): void
    {
        $data = json_decode($message->getBody(), true);
        
        if (!$data) {
            Log::warning('Invalid message format', [
                'message_body' => $message->getBody(),
            ]);
            $message->ack();
            return;
        }

        $eventName = $data['event_name'] ?? null;
        
        if (!$eventName || !isset($this->handlers[$eventName])) {
            Log::warning('No handler found for event', [
                'event_name' => $eventName,
                'available_handlers' => array_keys($this->handlers),
            ]);
            $message->ack();
            return;
        }

        Log::info('Processing event', [
            'event_name' => $eventName,
            'correlation_id' => $data['correlation_id'] ?? null,
        ]);

        try {
            $handler = $this->handlers[$eventName];
            $handler($data);
            
            $message->ack();
            
            Log::info('Event processed successfully', [
                'event_name' => $eventName,
                'correlation_id' => $data['correlation_id'] ?? null,
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error processing event', [
                'event_name' => $eventName,
                'error' => $e->getMessage(),
                'correlation_id' => $data['correlation_id'] ?? null,
            ]);
            
            throw $e;
        }
    }

    private function getRoutingKey(string $eventName): string
    {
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
