<?php

namespace App\Console\Commands;

use App\Domain\Admin\AuditLogger;
use App\Domain\Identity\Actions\AssignRole;
use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Owners can change plans and prices, payment keys and ads. Like the admin
 * role itself, this can only be granted from the server's command line.
 */
class MakeOwnerCommand extends Command
{
    protected $signature = 'keymaster:make-owner {username} {--revoke : Remove the Owner role instead}';

    protected $description = 'Grant (or revoke) the Owner role for an existing administrator';

    public function handle(AssignRole $roles, AuditLogger $audit): int
    {
        $user = User::query()->where('username', strtolower((string) $this->argument('username')))->first();

        if ($user === null) {
            $this->components->error('No user with that username.');

            return self::FAILURE;
        }

        if (! $user->hasRole(RoleName::Admin)) {
            $this->components->error('Only administrators can be Owners. Create one with keymaster:create-admin.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $user->roles()->detach(Role::query()->where('name', RoleName::Owner->value)->value('id'));
            $user->flushPermissionCache();
            $audit->record('owner.revoked_from_cli', $user);
            $this->components->info("{$user->username} is no longer an Owner.");

            return self::SUCCESS;
        }

        $roles->handle($user, RoleName::Owner);
        $audit->record('owner.granted_from_cli', $user);
        $this->components->info("{$user->username} is now an Owner.");

        return self::SUCCESS;
    }
}
