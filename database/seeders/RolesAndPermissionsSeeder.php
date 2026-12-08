<?php

namespace Database\Seeders;

use App\Domain\Identity\Actions\AssignRole;
use App\Enums\Permission as PermissionName;
use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Reference data required in every environment. Safe to run repeatedly:
 * it upserts roles and permissions and re-syncs their links.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionName::cases() as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission->value],
                ['label' => $permission->label()],
            );
        }

        $ids = Permission::query()->pluck('id', 'name');

        foreach (RoleName::cases() as $roleName) {
            $role = Role::query()->updateOrCreate(
                ['name' => $roleName->value],
                ['label' => $roleName->label()],
            );

            $role->permissions()->sync(array_map(
                fn (PermissionName $p) => $ids[$p->value],
                PermissionName::forRole($roleName),
            ));
        }

        $this->ensureAnOwner();
    }

    /**
     * Payment keys and prices need an Owner. If there is none yet, the
     * first administrator (the one created with keymaster:create-admin)
     * becomes the Owner. Later Owners are added with keymaster:make-owner.
     */
    private function ensureAnOwner(): void
    {
        $owner = Role::query()->where('name', RoleName::Owner->value)->firstOrFail();

        if ($owner->users()->exists()) {
            return;
        }

        $firstAdmin = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::Admin->value))
            ->orderBy('id')
            ->first();

        if ($firstAdmin !== null) {
            app(AssignRole::class)->handle($firstAdmin, RoleName::Owner);
        }
    }
}
