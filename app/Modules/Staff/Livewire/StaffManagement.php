<?php

declare(strict_types=1);

namespace App\Modules\Staff\Livewire;

use App\Models\User;
use App\Modules\Staff\Models\StaffDepartment;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Staff\Models\StaffType;
use App\Support\ModuleRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;

#[Layout('panel.layouts.app')]
#[Title('Staff Management')]
class StaffManagement extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $selectedUserId = null;
    public ?int $departmentId = null;
    public ?int $staffTypeId = null;

    public string $employeeCode = '';
    public string $designation = '';
    public string $joinedOn = '';

    public string $permissionVisibility = 'role_only';

    /** @var string[] */
    public array $customVisiblePermissions = [];

    public string $newDepartmentName = '';
    public string $newStaffTypeName = '';

    public function mount(): void
    {
        if (! ModuleRegistry::isEnabled('staff')) {
            abort(404);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function selectUser(int $userId): void
    {
        $this->selectedUserId = $userId;

        $profile = StaffProfile::where('user_id', $userId)->first();

        $this->departmentId = $profile?->department_id;
        $this->staffTypeId = $profile?->staff_type_id;
        $this->employeeCode = $profile?->employee_code ?? '';
        $this->designation = $profile?->designation ?? '';
        $this->joinedOn = $profile?->joined_on?->format('Y-m-d') ?? '';
        $this->permissionVisibility = $profile?->permission_visibility ?? 'role_only';
        $this->customVisiblePermissions = array_values($profile?->visible_permissions ?? []);
    }

    public function saveProfile(): void
    {
        $this->validate([
            'selectedUserId' => 'required|exists:users,id',
            'departmentId' => 'nullable|exists:staff_departments,id',
            'staffTypeId' => 'nullable|exists:staff_types,id',
            'employeeCode' => 'nullable|string|max:50',
            'designation' => 'nullable|string|max:100',
            'joinedOn' => 'nullable|date',
            'permissionVisibility' => 'required|in:all,role_only,custom,hidden',
            'customVisiblePermissions' => 'array',
            'customVisiblePermissions.*' => 'string',
        ]);

        $existingId = StaffProfile::where('user_id', $this->selectedUserId)->value('id');

        $employeeCodeRule = 'nullable|string|max:50|unique:staff_profiles,employee_code';
        if ($existingId) {
            $employeeCodeRule .= ',' . $existingId;
        }

        $this->validate([
            'employeeCode' => $employeeCodeRule,
        ]);

        $allPermissionNames = Permission::query()->pluck('name')->all();
        $safePermissions = array_values(array_intersect($this->customVisiblePermissions, $allPermissionNames));

        StaffProfile::updateOrCreate(
            ['user_id' => $this->selectedUserId],
            [
                'department_id' => $this->departmentId,
                'staff_type_id' => $this->staffTypeId,
                'employee_code' => $this->employeeCode !== '' ? $this->employeeCode : null,
                'designation' => $this->designation !== '' ? $this->designation : null,
                'joined_on' => $this->joinedOn !== '' ? $this->joinedOn : null,
                'permission_visibility' => $this->permissionVisibility,
                'visible_permissions' => $this->permissionVisibility === 'custom' ? $safePermissions : null,
            ]
        );

        session()->flash('staff_message', 'Staff profile updated successfully.');
    }

    public function createDepartment(): void
    {
        $this->validate([
            'newDepartmentName' => 'required|string|max:100|unique:staff_departments,name',
        ]);

        $name = trim($this->newDepartmentName);

        StaffDepartment::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'is_active' => true,
        ]);

        $this->newDepartmentName = '';
        session()->flash('staff_message', 'Department created.');
    }

    public function createStaffType(): void
    {
        $this->validate([
            'newStaffTypeName' => 'required|string|max:100|unique:staff_types,name',
        ]);

        $name = trim($this->newStaffTypeName);

        StaffType::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'is_active' => true,
        ]);

        $this->newStaffTypeName = '';
        session()->flash('staff_message', 'Staff type created.');
    }

    /** @return array<int, string> */
    public function permissionPreviewFor(User $user): array
    {
        $profile = $user->staffProfile;

        if (! $profile) {
            return [];
        }

        $all = $user->getAllPermissions()->pluck('name')->sort()->values()->all();

        return match ($profile->permission_visibility) {
            'all' => $all,
            'role_only' => $user->getPermissionsViaRoles()->pluck('name')->sort()->values()->all(),
            'custom' => array_values(array_intersect($all, $profile->visible_permissions ?? [])),
            default => [],
        };
    }

    public function render(): \Illuminate\View\View
    {
        $staffUsers = User::query()
            ->where(fn ($q) => $q->whereNull('role_type')->orWhere('role_type', 'staff'))
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($q): void {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%')
                        ->orWhere('phone', 'like', '%' . $this->search . '%');
                });
            })
            ->with(['staffProfile.department', 'staffProfile.staffType'])
            ->orderBy('name')
            ->paginate(12);

        $departments = StaffDepartment::query()->where('is_active', true)->orderBy('name')->get();
        $staffTypes = StaffType::query()->where('is_active', true)->orderBy('name')->get();
        $permissionOptions = Permission::query()->orderBy('name')->pluck('name');

        $selectedUser = null;
        $selectedPermissions = collect();

        if ($this->selectedUserId) {
            $selectedUser = User::with(['staffProfile.department', 'staffProfile.staffType'])->find($this->selectedUserId);

            if ($selectedUser) {
                $selectedPermissions = collect($this->permissionPreviewFor($selectedUser));
            }
        }

        return view('livewire.modules.staff.staff-management', [
            'staffUsers' => $staffUsers,
            'departments' => $departments,
            'staffTypes' => $staffTypes,
            'permissionOptions' => $permissionOptions,
            'selectedUser' => $selectedUser,
            'selectedPermissions' => $selectedPermissions,
        ]);
    }
}
