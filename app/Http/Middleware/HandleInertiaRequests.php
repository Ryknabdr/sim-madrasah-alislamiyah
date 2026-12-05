<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn (): array => $this->resolveAuthProps($request),
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
                'warning' => fn (): mixed => $request->session()->get('warning'),
                'info' => fn (): mixed => $request->session()->get('info'),
            ],
            // Phase 0 safe defaults; CORE-TSK-03 and ACD-TSK-07 wire DB-backed settings and active period.
            'school' => [
                'name' => 'MA Al-Islamiyah Danawarih',
                'npsn' => '20364512',
                'checkInTime' => '07:00',
                'checkOutTime' => '14:00',
            ],
            'activePeriod' => null,
        ];
    }

    /**
     * @return array{
     *     user: array{
     *         id: int,
     *         name: string,
     *         username: string|null,
     *         email: string,
     *         phone: string|null,
     *         role: string|null,
     *         initials: string,
     *     }|null,
     *     role: string|null,
     *     permissions: list<string>,
     * }
     */
    private function resolveAuthProps(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [
                'user' => null,
                'role' => null,
                'permissions' => [],
            ];
        }

        $user->loadMissing(['roles.permissions', 'permissions']);
        $role = $user->primaryRole();

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $role,
                'initials' => $user->initials(),
            ],
            'role' => $role,
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
        ];
    }
}
