<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Erro de fluxo de autenticação cuja mensagem foi escrita para o usuário.
 * Exceções técnicas devem continuar sendo registradas no log e nunca expostas.
 */
class FirebaseAuthFlowException extends RuntimeException
{
}
