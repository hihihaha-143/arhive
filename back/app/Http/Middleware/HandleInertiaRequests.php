<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'requests_new_count' => fn () => $request->user()
                ? \App\Models\ArchiveRequest::query()->where('status', 'new')->count()
                : 0,
            'auth' => [
                'user' => fn () => $request->user()?->only('id', 'name', 'login', 'is_admin'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'import_report' => fn () => $request->session()->get('import_report'),
            ],
        ];
    }
}
