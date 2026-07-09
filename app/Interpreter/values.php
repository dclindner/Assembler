<?php

class Number {
    public function __construct(public int $value)
    {
    }

    public function __toString()
    {
        return (string)$this->value;
    }
}
