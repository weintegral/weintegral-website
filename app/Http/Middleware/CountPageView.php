<?php

namespace App\Http\Middleware;

use App\Support\PageViews;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records a Page view after the response has been sent, so counting
 * never slows a page down or breaks it.
 */
class CountPageView
{
    public function __construct(private PageViews $pageViews) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $this->pageViews->shouldCount($request, $response)) {
            return;
        }

        try {
            $this->pageViews->record();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
