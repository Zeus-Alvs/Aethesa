<?php

namespace App\Exceptions;

use RuntimeException;

class EmptyCartException extends RuntimeException
{
    public function __construct(string $message = 'Não é possível finalizar o pedido com o carrinho vazio.')
    {
        parent::__construct($message);
    }
}
