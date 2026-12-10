<?php

namespace MSP\AdminTheme\Http\Controllers;

use App\Repositories\OrderQueueRepository;
use App\Support\AdminMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use MSP\AdminTheme\Support\RoleSwitches;
use Webkul\User\Repositories\AdminRepository;
use Webkul\User\Repositories\RoleRepository;

/**
 * The studio roles page: roles on the left, the picked role's permissions as twelve plain-language switches. Saving
 * posts to the existing role update route, so its grant and last-owner guards still apply; a role with every
 * permission is shown locked.
 */
class RoleSwitchController extends Controller
{
    /**
     * Create the controller.
     */
    public function __construct(
        protected RoleRepository $roleRepository,
        protected AdminRepository $adminRepository,
        protected OrderQueueRepository $orderQueueRepository,
        protected AdminMenu $adminMenu
    ) {}

    /**
     * Show the roles with one open: the picked one or the first.
     */
    public function index(Request $request): View
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $data = $request->validate(['role' => ['nullable', 'integer', 'min:1']]);

        $roles = $this->roleRepository->orderBy('id')->all();
        $role = $roles->firstWhere('id', $data['role'] ?? null) ?? $roles->first();
        $permissions = (array) ($role?->permissions ?? []);

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'settings',
            'pageView' => 'roles',
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
            'roleSwitches' => [
                'roles' => $roles,
                'members' => $this->adminRepository->all(['id', 'role_id'])->countBy('role_id'),
                'role' => $role,
                'switches' => RoleSwitches::forPermissions($permissions),
                'outside' => RoleSwitches::outside($permissions),
                'editable' => $role && $role->permission_type !== 'all' && bouncer()->hasPermission('settings.roles.edit') && bouncer()->canGrantRole($role),
            ],
        ]);
    }
}
