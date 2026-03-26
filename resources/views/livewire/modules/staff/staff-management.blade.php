<div class="smp-page-content">
    <x-panel.page-header title="Staff Management" subtitle="Manage staff profiles, types, departments, and permission visibility.">
        <x-slot:action>
            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                {{ $staffUsers->total() }} staff records
            </div>
        </x-slot:action>
    </x-panel.page-header>

    @if (session('staff_message'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-700 dark:border-emerald-900/40 dark:bg-emerald-950/30 dark:text-emerald-400">
            {{ session('staff_message') }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-8 space-y-4">
            <div class="smp-card !py-3">
                <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                    <div class="relative flex-1">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 15.803a7.5 7.5 0 0 0 10.607 0z"/>
                        </svg>
                        <input
                            wire:model.live.debounce.300ms="search"
                            type="text"
                            placeholder="Search staff by name, email or phone"
                            class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-400"
                        >
                    </div>
                </div>
            </div>

            <div class="smp-card !p-0 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                                <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-400">Staff</th>
                                <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-400">Department</th>
                                <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-400">Type</th>
                                <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-400">Permission Visibility</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($staffUsers as $user)
                                @php $profile = $user->staffProfile; @endphp
                                <tr
                                    wire:key="staff-{{ $user->id }}"
                                    wire:click="selectUser({{ $user->id }})"
                                    class="cursor-pointer hover:bg-teal-50/50 dark:hover:bg-teal-950/20 transition-colors {{ $selectedUserId === $user->id ? 'bg-teal-50/70 dark:bg-teal-950/30' : '' }}"
                                >
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $user->name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $user->email }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $profile?->department?->name ?? 'Not set' }}</td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $profile?->staffType?->name ?? 'Not set' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ strtoupper(str_replace('_', ' ', $profile?->permission_visibility ?? 'role_only')) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-slate-400">No staff users found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($staffUsers->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        {{ $staffUsers->links() }}
                    </div>
                @endif
            </div>
        </div>

        <div class="xl:col-span-4 space-y-4">
            <div class="smp-card">
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 mb-3">Staff Profile</p>

                @if (!$selectedUser)
                    <p class="text-xs text-slate-400">Select a staff member from the list to manage profile, type, department and permission visibility.</p>
                @else
                    <div class="space-y-3">
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Staff Member</label>
                            <div class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $selectedUser->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $selectedUser->email }}</div>
                        </div>

                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Department</label>
                            <select wire:model="departmentId" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <option value="">Select department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Staff Type</label>
                            <select wire:model="staffTypeId" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <option value="">Select type</option>
                                @foreach ($staffTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Employee Code</label>
                            <input wire:model="employeeCode" type="text" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900" placeholder="EMP-001">
                        </div>

                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Designation</label>
                            <input wire:model="designation" type="text" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900" placeholder="Senior Coordinator">
                        </div>

                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Joined On</label>
                            <input wire:model="joinedOn" type="date" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                        </div>

                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Permission Visibility</label>
                            <select wire:model.live="permissionVisibility" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <option value="role_only">Role only</option>
                                <option value="all">All direct and role permissions</option>
                                <option value="custom">Custom selected permissions</option>
                                <option value="hidden">Hidden</option>
                            </select>
                        </div>

                        @if ($permissionVisibility === 'custom')
                            <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-2.5">
                                <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">Visible Permissions</p>
                                <div class="max-h-40 overflow-y-auto space-y-1.5">
                                    @forelse ($permissionOptions as $permissionName)
                                        <label class="flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-300">
                                            <input type="checkbox" value="{{ $permissionName }}" wire:model="customVisiblePermissions" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500/40">
                                            <span>{{ $permissionName }}</span>
                                        </label>
                                    @empty
                                        <p class="text-[11px] text-slate-400">No permissions seeded yet.</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        <button
                            wire:click="saveProfile"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-teal-600 hover:bg-teal-700 text-white"
                        >
                            Save Staff Profile
                        </button>

                        @if ($selectedPermissions->isNotEmpty())
                            <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-2.5">
                                <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">Effective Visible Permissions</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($selectedPermissions as $permission)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-400">{{ $permission }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="smp-card">
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 mb-3">Quick Setup</p>

                <div class="space-y-3">
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">Add Department</label>
                        <div class="flex gap-2">
                            <input wire:model="newDepartmentName" type="text" class="flex-1 px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900" placeholder="HR">
                            <button wire:click="createDepartment" class="px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800">Add</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">Add Staff Type</label>
                        <div class="flex gap-2">
                            <input wire:model="newStaffTypeName" type="text" class="flex-1 px-2.5 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900" placeholder="Contract">
                            <button wire:click="createStaffType" class="px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800">Add</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
