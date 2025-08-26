<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
// use Doctrine\DBAL\Query\QueryException as QueryQueryException;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotAcceptableHttpException;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use App\Exceptions\ReservationException;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        // $this->reportable(function (Throwable $e) {
        //     
        // });

        $this->renderable(function (InvalidSignatureException $e, $request) {
            return view('errors.403', ['exception' => $e]);
        });

        $this->renderable(function (Throwable $e, $request) {

            if (!$request->is('api/*')) {
                return;
            }

            $errorCode = null; // 先不傳，有需要前端會告知
            $statusCode = 500;
            $suggestion = null;

            if ($e instanceof NotFoundHttpException) {
                // route 帶入的資源可能不存在應該要出現 找不到資料才對
                $previous = $e->getPrevious();
                if ($previous instanceof ModelNotFoundException) {
                    $e=$previous;
                }
            }
            $message = $e->getMessage();
            $response = ['message' => $message, 'code' => $errorCode, 'exception' => get_class($e)];

            if ($e instanceof ReservationException) {
                $response['message'] = $e->getMessage();
                $statusCode = $e->getStatusCode();
                
                if ($e->getSuggestion()) {
                    $response['suggestion'] = $e->getSuggestion();
                }
                
            } else if ($e instanceof ThrottleRequestsException) {
                $response['message'] = Lang::get('messages.too_many_attempts');
            } else if ($e instanceof ValidationException) {
                if ($message === 'The given data was invalid.') {
                    $response['message'] = "您有漏填欄位或欄位格式錯誤";
                }
                $response['validation'] = $e->errors();
                $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            } else if ($e instanceof QueryException) {
                $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            } else if ($e instanceof ModelNotFoundException) {
                $response['message'] = '找不到資料';
                $statusCode = 404;
            } else if ($e instanceof NotFoundHttpException) {
                $response['message'] = '找不到頁面';
                $previous = $e->getPrevious();
                if ($previous instanceof ModelNotFoundException) {
                    $response['message'] = '找不到資料';
                    $response['exception']= get_class($e);
                    $e=$previous;
                }
                $statusCode = Response::HTTP_NOT_FOUND;
            } else if ($e instanceof HttpException || $e instanceof NotAcceptableHttpException) {
                $statusCode = $e->getStatusCode();
            } else if ($e instanceof AuthorizationException || $e instanceof AuthenticationException) {
                $response['message'] = "系統無法驗證您的身份，請先登入";
                $statusCode = Response::HTTP_UNAUTHORIZED;
            }

            if (!in_array($statusCode, array_keys(Response::$statusTexts))) {
                $statusCode = 500;
            }
            
            return response($response, $statusCode);
        });
    }
}
