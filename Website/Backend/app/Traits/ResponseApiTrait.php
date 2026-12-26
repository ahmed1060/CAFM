<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

trait ResponseApiTrait
{
    /**
     * Throw validation exception.
     *
     * @param string $message
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function throwValidationException(string $message): void
    {
        throw ValidationException::withMessages(['message' => $message]);
    }

    /**
     * Response Resource function
     *
     * @param mixed      $resource
     * @param array|null $additional
     * @param int    $status
     *
     * @return mixed
     */
    public function responseResource(object $resource, array $additional = null, $status = 200)
    {
        if ($additional) {
            $resource->additional($additional);
        }

        // P1-36: honour the status the caller asks for (201 on create).
        return $resource->response()
            ->setStatusCode((int) $status);
    }

    /**
     * Show message.
     *
     * @param string       $message
     * @param string $key
     * @param int    $status
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function showMessage(string $message, int $status = 200, string $key = 'message'): JsonResponse
    {
        return new JsonResponse([$key => $message], $status);
    }

    /**
     * The standard reply, {data}, for an address whose values used to stand alone
     * (docs/v2/API-STANDARDS.md, decision D22). The old fields stay beside it while an app
     * build that reads them is in use.
     *
     * @param array $values
     * @param mixed $data   what goes under data, when it isn't the values themselves
     * @param int   $status
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function responseWithData(array $values, mixed $data = null, int $status = 200): JsonResponse
    {
        return new JsonResponse([...$values, 'data' => $data ?? $values], $status);
    }

    /**
     * Response Normal array
     *
     * @param array|null $data
     * @param int    $status
     *
     * @return mixed
     */
    public function responseData(array $data = null, int $status = 200)
    {
        return response()->json($data, $status);
    }
}
