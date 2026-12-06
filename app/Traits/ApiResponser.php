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

    /** Convierte una excepción en la respuesta de error correspondiente. */
    protected function exceptionResponse(\Throwable $e)
    {
        if ($e instanceof \Illuminate\Validation\ValidationException || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
            throw $e;
        }
        if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return $this->errorResponse(['message' => 'El registro solicitado no existe.'], 404);
        }
        if ($e instanceof \DomainException) { // regla de negocio: el mensaje es para la persona
            return $this->errorResponse(['message' => $e->getMessage()], 422);
        }

        return $this->errorResponse(['message' => 'Se ha producido un error inesperado, por favor, inténtelo de nuevo más tarde.', 'error' => $e->getMessage()], 500);
    }

    protected function paginated($paginator, ?callable $map = null): array
    {
        $items = collect($paginator->items());

        return [
            'data' => $map ? $items->map($map)->values() : $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
