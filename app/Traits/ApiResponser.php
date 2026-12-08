<?php

namespace App\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/** Mismo contrato de respuesta que kanri-backend: { data, message, error:false } y { message, error:{...} }. */
trait ApiResponser
{
    protected function successResponse($data = [], string $message = 'Operación completada con éxito.', int $status = 200)
    {
        return response()->json(['data' => $data, 'message' => $message, 'error' => false], $status);
    }

    protected function errorResponse($message, int $code)
    {
        // El detalle técnico nunca sale en la respuesta: los fallos del servidor quedan en el log
        if (is_array($message)) {
            if ($code >= 500) {
                Log::error(request()->method().' '.request()->path(), Arr::only($message, ['error', 'file', 'line', 'trace']));
            }
            $message = Arr::except($message, ['error', 'file', 'line', 'trace']);
        }

        $texto = is_array($message) ? ($message['message'] ?? null) : $message;

        return response()->json(['message' => is_string($texto) ? $texto : 'Ocurrió un error.', 'error' => $message], $code);
    }
}
