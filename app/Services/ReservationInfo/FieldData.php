<?php

namespace App\Services\ReservationInfo;

use ReflectionClass;
use ReflectionProperty;

abstract class FieldData
{
    public function __construct(array $info)
    {
        foreach ($info as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function getPropertyData()
    {
        $reflect = new ReflectionClass($this);
        $props = $reflect->getProperties(ReflectionProperty::IS_PUBLIC | ReflectionProperty::IS_PROTECTED);
        $response = [];
        foreach ($props as $prop) {
            $name = $prop->getName();
            $response[$name] = $this->$name;
        }
        return $response;
    }
}
