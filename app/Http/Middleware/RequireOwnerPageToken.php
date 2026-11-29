<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;

class RequireOwnerPageToken extends PreventRequestForgery
{
    protected function hasValidOrigin($request)
    {
        // A same-origin document can belong to a previous sign-in.
        return ! $this->requiresPageToken($request) && parent::hasValidOrigin($request);
    }

    protected function getTokenFromRequest($request)
    {
        if (! $this->requiresPageToken($request)) {
            return parent::getTokenFromRequest($request);
        }

        // Forms and Livewire send the token rendered with the page. The current
        // XSRF cookie does not establish which sign-in rendered the old page.
        $data = $request->isJson() ? $request->json()->all() : $request->request->all();

        return $data['_token'] ?? $request->header('X-CSRF-TOKEN');
    }

    private function requiresPageToken(Request $request): bool
    {
        return $request->routeIs('logout', 'monitors.*', '*livewire.update');
    }
}
