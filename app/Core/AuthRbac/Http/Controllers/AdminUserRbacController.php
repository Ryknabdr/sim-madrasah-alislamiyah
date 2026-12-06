<?php

namespace App\Core\AuthRbac\Http\Controllers;

use App\Core\AuthRbac\Actions\ResetUserPasswordAction;
use App\Core\AuthRbac\Actions\UpsertUserRbacAction;
use App\Core\AuthRbac\Enums\InternalRole;
use App\Core\AuthRbac\Enums\PasswordResetStatus;
use App\Core\AuthRbac\Http\Requests\ResetUserPasswordRequest;
use App\Core\AuthRbac\Http\Requests\StoreUserRbacRequest;
use App\Core\AuthRbac\Http\Requests\ToggleUserActiveRequest;
use App\Core\AuthRbac\Http\Requests\UpdateUserRbacRequest;
use App\Core\AuthRbac\Models\PasswordResetRequest;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserRbacController extends Controller
{
    private const ALLOWED_PER_PAGE = [5, 10, 25];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $rawRole = trim((string) $request->query('role', ''));
        $role = in_array($rawRole, InternalRole::values(), true) ? $rawRole : '';
        $rawStatus = trim((string) $request->query('status', ''));
        $status = in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : '';

        $requestedPerPage = (int) $request->query('per_page', 10);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 10;

        $paginator = User::query()
            ->with(['roles:id,name'])
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';

                $builder->where(function (Builder $nested) use ($like): void {
                    $nested
                        ->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(username, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like]);
                });
            })
            ->when($role !== '', function (Builder $builder) use ($role): void {
                $builder->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', $role));
            })
            ->when($status === 'active', fn (Builder $builder) => $builder->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $builder) => $builder->where('is_active', false))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $totals = User::query()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active_count')
            ->first();

        $totalUsers = (int) ($totals?->total_count ?? 0);
        $activeUsers = (int) ($totals?->active_count ?? 0);

        $pendingResetQuery = PasswordResetRequest::query()
            ->where('status', PasswordResetStatus::Pending);

        $pendingResetsCount = (clone $pendingResetQuery)->count();
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $pendingResetRequests = $pendingResetQuery
            ->with(['user:id,name,username,email,phone,is_active', 'user.roles:id,name'])
            ->latest()
            ->limit(25)
            ->get()
            ->map(function (PasswordResetRequest $resetRequest) use ($timezone): array {
                $matchedUser = $resetRequest->user;
                $matchedRoleKey = $matchedUser?->primaryRole();
                $matchedRoleEnum = $matchedRoleKey !== null ? InternalRole::tryFrom($matchedRoleKey) : null;

                return [
                    'id' => $resetRequest->id,
                    'identifier' => $resetRequest->identifier,
                    'note' => $resetRequest->note,
                    'user_id' => $resetRequest->user_id,
                    'status' => $resetRequest->status->value,
                    'created_at' => $resetRequest->created_at?->timezone($timezone)->format('d M Y, H:i'),
                    'user' => $matchedUser === null ? null : [
                        'id' => $matchedUser->id,
                        'name' => $matchedUser->name,
                        'username' => $matchedUser->username,
                        'email' => $matchedUser->email,
                        'role' => $matchedRoleKey,
                        'role_label' => $matchedRoleEnum?->label() ?? 'Belum Ditugaskan',
                        'is_active' => $matchedUser->is_active,
                    ],
                ];
            })
            ->values()
            ->all();

        $roleOptions = array_map(
            fn (InternalRole $item): array => [
                'value' => $item->value,
                'label' => $item->label(),
            ],
            InternalRole::cases(),
        );

        return Inertia::render('Core/UsersRbac', [
            'users' => [
                'data' => $paginator
                    ->getCollection()
                    ->map(fn (User $account): array => $account->toAccountPayload())
                    ->values()
                    ->all(),
                'meta' => [
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                ],
            ],
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'per_page' => $perPage,
            ],
            'summary' => [
                'total' => $totalUsers,
                'active' => $activeUsers,
                'inactive' => max(0, $totalUsers - $activeUsers),
                'pending_resets' => $pendingResetsCount,
            ],
            'pendingResetRequests' => $pendingResetRequests,
            'roleOptions' => $roleOptions,
        ]);
    }

    public function store(StoreUserRbacRequest $request, UpsertUserRbacAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_if($actor === null, 403);

        /** @var array{name: string, username: string|null, email: string, phone: string|null, role: string, is_active?: bool, password: string} $validated */
        $validated = $request->validated();

        $created = $action->create($validated, $actor);

        return redirect()
            ->back(fallback: route('admin.users.index'))
            ->with('success', "Akun {$created->name} berhasil ditambahkan dan tercatat di Audit Log.");
    }

    public function update(UpdateUserRbacRequest $request, User $user, UpsertUserRbacAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_if($actor === null, 403);

        /** @var array{name: string, username: string|null, email: string, phone: string|null, role: string, is_active?: bool, reason: string|null} $validated */
        $validated = $request->validated();

        $updated = $action->update($user, $validated, $actor);

        return redirect()
            ->back(fallback: route('admin.users.index'))
            ->with('success', "Data dan peran RBAC {$updated->name} berhasil diperbarui.");
    }

    public function resetPassword(
        ResetUserPasswordRequest $request,
        User $user,
        ResetUserPasswordAction $action,
    ): RedirectResponse {
        $actor = $request->user();
        abort_if($actor === null, 403);

        /** @var array{password: string, reason: string|null, reset_request_id: int|null} $validated */
        $validated = $request->validated();

        $resolvedCount = $action->handle(
            targetUser: $user,
            newPassword: $validated['password'],
            actor: $actor,
            reason: $validated['reason'] ?? null,
            resetRequestId: isset($validated['reset_request_id']) ? (int) $validated['reset_request_id'] : null,
        );

        $suffix = $resolvedCount > 0
            ? " ({$resolvedCount} permintaan bantuan sandi otomatis ditandai selesai)."
            : '.';

        return redirect()
            ->back(fallback: route('admin.users.index'))
            ->with('success', "Kata sandi {$user->name} berhasil direset dan dicatat di Audit Log{$suffix}");
    }

    public function toggleActive(
        ToggleUserActiveRequest $request,
        User $user,
        UpsertUserRbacAction $action,
    ): RedirectResponse {
        $actor = $request->user();
        abort_if($actor === null, 403);

        /** @var string|null $reason */
        $reason = $request->validated('reason');

        $updated = $action->toggleActive($user, $actor, $reason);
        $statusWord = $updated->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->back(fallback: route('admin.users.index'))
            ->with('success', "Akun {$updated->name} berhasil {$statusWord}.");
    }

    public function resolveResetRequest(
        ToggleUserActiveRequest $request,
        PasswordResetRequest $passwordResetRequest,
        ResetUserPasswordAction $action,
    ): RedirectResponse {
        $actor = $request->user();
        abort_if($actor === null, 403);

        /** @var string|null $reason */
        $reason = $request->validated('reason');

        $action->resolvePendingRequest($passwordResetRequest, $actor, $reason);

        return redirect()
            ->back(fallback: route('admin.users.index'))
            ->with('success', "Permintaan bantuan sandi untuk {$passwordResetRequest->identifier} telah ditandai selesai.");
    }
}
