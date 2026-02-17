<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use InvalidArgumentException;


abstract class Controller
{
    protected array $responseMessage;
    protected string $jsonErrorMessage;

    /**
     * @param string $key
     * @return string
     */
    protected function getResponseMessage(string $key): string
    {
        return $this->responseMessage[$key];
    }

    /**
     * @param array $response
     * @param string|null $to
     * @return bool
     */
    protected function isError(array $response, string $to = null): bool
    {
        if (!$response['success']) {
            $redirect = $to ? redirect()->to($to) : redirect()->back();
            $redirect = $redirect->with("failed", $response["message"])->withInput();
            $this->setErrorResponse($redirect);
            return true;
        }

        return false;
    }

    /**
     * @param RedirectResponse $response
     * @return void
     */
    protected function setErrorResponse(RedirectResponse $response): void
    {
        $this->response = $response;
    }

    /**
     * @return RedirectResponse
     */
    protected function getErrorResponse(): RedirectResponse
    {
        return $this->response;
    }

    /**
     * Check if response has error and prepare JSON error response
     * @param array $response
     * @return bool
     */
    protected function isJsonError(array $response): bool
    {
        if (!$response['success']) {
            $this->setJsonErrorResponse($response['message']);
            return true;
        }

        return false;
    }

    /**
     * @param string $message
     * @return void
     */
    protected function setJsonErrorResponse(string $message): void
    {
        $this->jsonErrorMessage = $message;
    }

    /**
     * @return \Illuminate\Http\JsonResponse
     */
    protected function getJsonErrorResponse(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->jsonErrorMessage
        ]);
    }

    /**
     * @deprecated
     * @param array $response
     * @param string|RedirectResponse $toOrRedirectResponse
     * @param RedirectResponse|null $redirectResponse
     * @param Closure|null $callback
     * @return RedirectResponse
     */
    protected function redirect(
        array                   $response,
        string|RedirectResponse $toOrRedirectResponse,
        RedirectResponse        $redirectResponse = null,
        Closure                 $callback = null
    ): RedirectResponse
    {

        if ($toOrRedirectResponse instanceof RedirectResponse) {
            $to = null;
            $redirectResponse = $toOrRedirectResponse;
        } else {
            $to = $toOrRedirectResponse;
        }


        if ($this->isError($response, $to)) return $this->getErrorResponse();

        if (!$redirectResponse) {
            throw new InvalidArgumentException("Since toRedirectResponse is route for error response, redirectResponse became required");
        }

        if ($callback instanceof Closure) {
            $callback();
        }

        return $redirectResponse;
    }
}
