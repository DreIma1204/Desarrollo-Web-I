<?php

namespace App\Exceptions;

use App\Models\Document;
use App\Models\Folder;
use App\Services\ActivityLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    private const AUDITED_FORBIDDEN_ROUTES = [
        'folders.store',
        'folders.rename',
        'folders.move',
        'documents.store',
        'documents.rename',
        'documents.move',
        'documents.versions.store',
        'documents.versions.restore',
        'documents.lock',
        'documents.unlock',
        'documents.shares.revoke',
        'trash.documents.destroy',
        'trash.folders.destroy',
        'trash.documents.restore',
        'trash.folders.restore',
        'trash.documents.force-delete',
        'trash.folders.force-delete',
    ];

    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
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
     */
    public function register(): void
    {
        $this->renderable(function (Throwable $exception, Request $request) {
            $routeName = $request->route()?->getName();

            if (
                ! $request->user()
                || ! in_array($routeName, self::AUDITED_FORBIDDEN_ROUTES, true)
                || ! $this->isForbidden($exception)
            ) {
                return null;
            }

            $target = $request->route('document');

            if (! $target instanceof Model) {
                $target = $request->route('folder');
            }

            app(ActivityLogger::class)->log(
                'unauthorized_document_action',
                'Intento no autorizado de '.$request->method().' en la operación '.$routeName.'.',
                $target instanceof Document || $target instanceof Folder ? $target : null
            );

            return null;
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }

    private function isForbidden(Throwable $exception): bool
    {
        return $exception instanceof AuthorizationException
            || $exception instanceof AccessDeniedHttpException
            || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 403);
    }
}
