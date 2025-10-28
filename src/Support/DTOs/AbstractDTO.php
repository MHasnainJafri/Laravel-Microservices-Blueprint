<?php

namespace CompanyName\Microservices\Support\DTOs;

abstract class AbstractDTO
{
    public function toArray(): array
    {
        $reflection = new \ReflectionClass($this);
        $properties = $reflection->getProperties(\ReflectionProperty::IS_PUBLIC);
        
        $array = [];
        foreach ($properties as $property) {
            $value = $property->getValue($this);
            
            if ($value instanceof self) {
                $array[$property->getName()] = $value->toArray();
            } elseif (is_array($value)) {
                $array[$property->getName()] = array_map(
                    fn($item) => $item instanceof self ? $item->toArray() : $item,
                    $value
                );
            } else {
                $array[$property->getName()] = $value;
            }
        }
        
        return $array;
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    public static function fromArray(array $data): static
    {
        $reflection = new \ReflectionClass(static::class);
        $instance = $reflection->newInstanceWithoutConstructor();
        
        foreach ($data as $key => $value) {
            if ($reflection->hasProperty($key)) {
                $property = $reflection->getProperty($key);
                $property->setAccessible(true);
                $property->setValue($instance, $value);
            }
        }
        
        return $instance;
    }

    public function __toString(): string
    {
        return $this->toJson();
    }
}
