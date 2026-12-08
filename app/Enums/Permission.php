<?php

namespace App\Enums;

/**
 * Permission names used in Gates and policies. The `permissions` table is
 * seeded from this list by RolesAndPermissionsSeeder.
 */
enum Permission: string
{
    // Student area
    case Practice = 'practice.use';
    case ClassesJoin = 'classes.join';

    // Teacher area
    case TeacherAccess = 'teacher.access';
    case ClassesManage = 'classes.manage';
    case AssignmentsManage = 'assignments.manage';
    case CompetitionsManage = 'competitions.manage';
    case ReportsDownload = 'reports.download';

    // Admin area
    case AdminAccess = 'admin.access';
    case UsersManage = 'users.manage';
    case TeachersApprove = 'teachers.approve';
    case ContentManage = 'content.manage';
    case GamificationManage = 'gamification.manage';
    case AttemptsModerate = 'attempts.moderate';
    case MonetisationManage = 'monetisation.manage';
    case AuditView = 'audit.view';

    // Owner only: money and secrets
    case SettingsManage = 'settings.manage';
    case PlansManage = 'plans.manage';

    /** Permissions only the Owner holds (payment keys, ads, plans and prices). */
    public const OWNER_ONLY = [self::SettingsManage, self::PlansManage];

    public function label(): string
    {
        return ucfirst(str_replace(['.', '_'], ' ', $this->value));
    }

    /**
     * @return list<self>
     */
    public static function forRole(RoleName $role): array
    {
        return match ($role) {
            RoleName::Student => [self::Practice, self::ClassesJoin],
            RoleName::Teacher => [
                self::Practice, self::TeacherAccess, self::ClassesManage,
                self::AssignmentsManage, self::CompetitionsManage, self::ReportsDownload,
            ],
            // The Owner-only cases are declared last, so this stays a list.
            RoleName::Admin => array_filter(
                self::cases(),
                fn (self $p) => ! in_array($p, self::OWNER_ONLY, true),
            ),
            RoleName::Owner => self::cases(),
        };
    }
}
