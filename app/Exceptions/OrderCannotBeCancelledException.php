<?php

namespace App\Exceptions;

use RuntimeException;

class OrderCannotBeCancelledException extends RuntimeException
{
    public function __construct(string $message = 'Este pedido já foi cancelado e não pode ser cancelado novamente.')
    {
        parent::__construct($message);
    }
}
