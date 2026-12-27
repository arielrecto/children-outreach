<?php

namespace App\Modules\Access\Enums;

enum PermissionName: string
{
    case ViewStudents = 'students.view';
    case ManageStudents = 'students.manage';
    case PrintStudentIds = 'students.print-ids';
    case ViewEvents = 'events.view';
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
            self::ManageStudents => 'Add, edit and delete students',
            self::PrintStudentIds => 'Print student IDs',
            self::ViewEvents => 'View outreaches and bazaars',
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
                self::ViewEvents,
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
     * Add the view permission that a manage permission cannot work without.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    public static function withRequired(array $permissions): array
    {
        if (in_array(self::ManageStudents->value, $permissions, true)) {
            $permissions[] = self::ViewStudents->value;
        }

        if (in_array(self::ManageEvents->value, $permissions, true)) {
            $permissions[] = self::ViewEvents->value;
        }

        return array_values(array_unique($permissions));
    }
}
