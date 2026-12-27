<?php

namespace App\Modules\Access\Enums;

enum PermissionName: string
{
    case ViewStudents = 'students.view';
    case AddStudents = 'students.create';
    case ManageStudents = 'students.manage';
    case PrintStudentIds = 'students.print-ids';
    case ViewEvents = 'events.view';
    case PlanEvents = 'events.plan';
    case ManageEvents = 'events.manage';
    case ScanAttendance = 'attendance.scan';
    case AwardPoints = 'points.award';
    case RunBooths = 'booths.run';
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';

    public function label(): string
    {
        return match ($this) {
            self::ViewStudents => 'View student profiles',
            self::AddStudents => 'Add and import students',
            self::ManageStudents => 'Edit and delete students',
            self::PrintStudentIds => 'Print student IDs',
            self::ViewEvents => 'View outreaches and bazaars',
            self::PlanEvents => 'Add events, and change ones that are still to come',
            self::ManageEvents => 'Manage events and booths, and undo any scan',
            self::ScanAttendance => 'Scan attendance',
            self::AwardPoints => 'Give points',
            self::RunBooths => 'Run the bazaar booths they are assigned to',
            self::ManageUsers => 'Manage user accounts',
            self::ManageRoles => 'Manage roles and permissions',
        };
    }

    /**
     * What the built-in roles start with. Admins can change this on the Roles
     * page.
     *
     * @return array<string, list<self>>
     */
    public static function roleDefaults(): array
    {
        return [
            'teacher' => [
                self::ViewStudents,
                self::AddStudents,
                self::ViewEvents,
                self::PlanEvents,
                self::ScanAttendance,
                self::AwardPoints,
            ],
            'merchant' => [
                self::RunBooths,
            ],
        ];
    }

    /**
     * @return list<array{name: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $permission): array => ['name' => $permission->value, 'label' => $permission->label()],
            self::cases(),
        );
    }

    /**
     * Add the permissions that another one cannot work without.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    public static function withRequired(array $permissions): array
    {
        $required = [
            [self::ManageStudents, self::AddStudents],
            [self::AddStudents, self::ViewStudents],
            [self::ManageEvents, self::PlanEvents],
            [self::PlanEvents, self::ViewEvents],
        ];

        foreach ($required as [$permission, $needs]) {
            if (in_array($permission->value, $permissions, true)) {
                $permissions[] = $needs->value;
            }
        }

        return array_values(array_unique($permissions));
    }
}
