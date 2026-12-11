<?php

namespace MSP\AdminTheme\Http\Controllers;

use App\Repositories\OrderQueueRepository;
use App\Support\AdminMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\User\Repositories\AdminRepository;
use Webkul\User\Repositories\RoleRepository;

/**
 * The studio team page: who can sign in to the admin, with which role, and an invite for a new team member. A new
 * member gets an unusable random password and an email link to set their own; role and status changes use the
 * existing user update route, which keeps its last-owner guards.
 */
class TeamController extends Controller
{
    /**
     * Create the controller.
     */
    public function __construct(
        protected AdminRepository $adminRepository,
        protected RoleRepository $roleRepository,
        protected OrderQueueRepository $orderQueueRepository,
        protected AdminMenu $adminMenu
    ) {}

    /**
     * Show the team with the roles the signed-in admin may give.
     */
    public function index(): View
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $roles = $this->roleRepository->orderBy('id')->all();

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'settings',
            'pageView' => 'team',
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
            'team' => [
                'members' => $this->adminRepository->with('role')->orderBy('name')->all(),
                'roles' => $roles,
                'grantable' => $roles->filter(fn ($role) => bouncer()->canGrantRole($role))->values(),
                'me' => auth()->guard('admin')->id(),
                'can' => [
                    'create' => bouncer()->hasPermission('settings.users.create'),
                    'edit' => bouncer()->hasPermission('settings.users.edit'),
                    'roles' => bouncer()->hasPermission('settings.roles'),
                ],
            ],
        ]);
    }

    /**
     * Add a team member and email them a link to set their own password.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')],
            'role_id' => ['bail', 'required', 'integer', 'exists:roles,id', function ($attribute, $value, $fail) {
                if (! bouncer()->canGrantRole($this->roleRepository->find($value))) {
                    $fail(trans('admin::app.settings.users.role-not-grantable'));
                }
            }],
        ]);

        DB::transaction(function () use ($data): void {
            Event::dispatch('user.admin.create.before');

            $admin = $this->adminRepository->create($data + [
                'password' => bcrypt(Str::random(40)),
                'api_token' => Str::random(80),
                'status' => 1,
            ]);

            Event::dispatch('user.admin.create.after', $admin);
        });

        $sent = $this->sendInvite($data['email']);

        return back()->with($sent ? 'success' : 'warning', trans($sent ? 'msp-admin-theme::app.team.invited' : 'msp-admin-theme::app.team.invite-failed', ['email' => $data['email']]));
    }

    /**
     * Change only a member's role and active switch. The signed-in admin cannot change themselves, may only give
     * roles they could grant, and the last admin with full access keeps it and stays active.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $member = $this->adminRepository->with('role')->findOrFail($id);

        abort_unless(bouncer()->canGrantRole($member->role), 403, trans('admin::app.settings.users.user-not-manageable'));

        $data = $request->validate([
            'role_id' => ['bail', 'required', 'integer', 'exists:roles,id', function ($attribute, $value, $fail) {
                if (! bouncer()->canGrantRole($this->roleRepository->find($value))) {
                    $fail(trans('admin::app.settings.users.role-not-grantable'));
                }
            }],
            'status' => ['required', 'boolean'],
        ]);

        $data['role_id'] = (int) $data['role_id'];
        $data['status'] = (bool) $data['status'];

        if ($member->id === auth()->guard('admin')->id()) {
            return back()->with('warning', trans('msp-admin-theme::app.team.not-yourself'));
        }

        $losesAll = $member->role->permission_type === 'all'
            && $member->status
            && ($data['role_id'] !== $member->role_id || ! $data['status']);

        if ($losesAll && $this->adminRepository->countAdminsWithAllAccessAndActiveStatus() <= 1) {
            return back()->with('warning', trans('msp-admin-theme::app.team.last-owner'));
        }

        DB::transaction(function () use ($id, $data): void {
            Event::dispatch('user.admin.update.before', $id);

            $admin = $this->adminRepository->update($data, $id);

            Event::dispatch('user.admin.update.after', $admin);
        });

        return back()->with('success', trans('msp-admin-theme::app.team.saved'));
    }

    /**
     * Send a team member the set-your-password email again.
     */
    public function invite(int $id): RedirectResponse
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $member = $this->adminRepository->with('role')->findOrFail($id);

        abort_unless(bouncer()->canGrantRole($member->role), 403, trans('admin::app.settings.users.user-not-manageable'));

        $sent = $this->sendInvite($member->email);

        return back()->with($sent ? 'success' : 'warning', trans($sent ? 'msp-admin-theme::app.team.invited' : 'msp-admin-theme::app.team.invite-failed', ['email' => $member->email]));
    }

    /**
     * Email a password link through the admin password broker; true when it was sent.
     */
    protected function sendInvite(string $email): bool
    {
        return Password::broker('admins')->sendResetLink(['email' => $email]) === Password::RESET_LINK_SENT;
    }
}
