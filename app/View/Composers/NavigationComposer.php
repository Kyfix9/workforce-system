<?php

namespace App\View\Composers;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use Illuminate\View\View;

/**
 * Sidebar links (with counters) and the notification bell for the signed-in user.
 */
class NavigationComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $links = [['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'home']];

        if ($user->isEmployee()) {
            $pending = $user->employee ? $user->employee->leaveRequests()->where('status', LeaveRequest::STATUS_PENDING)->count() : 0;
            $links[] = ['label' => 'My Leave', 'route' => 'employee.leave.index', 'active' => 'employee.leave.index', 'icon' => 'leave', 'count' => $pending, 'tone' => 'neutral'];
            $links[] = ['label' => 'Request Leave', 'route' => 'employee.leave.create', 'active' => 'employee.leave.create', 'icon' => 'plus'];
            $links[] = ['label' => 'My Schedule', 'route' => 'employee.schedule', 'active' => 'employee.schedule', 'icon' => 'calendar'];
        }

        if ($user->isManager()) {
            $links[] = ['label' => 'Leave Requests', 'route' => 'manager.leave.index', 'active' => 'manager.leave.*', 'icon' => 'leave',
                'count' => LeaveRequest::where('status', LeaveRequest::STATUS_PENDING)->count(), 'tone' => 'neutral'];
            $links[] = ['label' => 'Schedule', 'route' => 'manager.assignments.index', 'active' => ['manager.assignments.index', 'manager.assignments.edit'], 'icon' => 'calendar'];
            $links[] = ['label' => 'New Assignment', 'route' => 'manager.assignments.create', 'active' => 'manager.assignments.create', 'icon' => 'plus'];
            $links[] = ['label' => 'Needs Review', 'route' => 'manager.review.index', 'active' => 'manager.review.*', 'icon' => 'alert',
                'count' => ScheduleAssignment::active()->where('needs_review', true)->count(), 'tone' => 'danger'];
        }

        if ($user->isAdministrator()) {
            $links[] = ['label' => 'Employees & Accounts', 'route' => 'admin.employees.index', 'active' => 'admin.employees.*', 'icon' => 'users',
                'count' => Employee::count(), 'tone' => 'muted'];
            $links[] = ['label' => 'Working Locations', 'route' => 'admin.sites.index', 'active' => 'admin.sites.*', 'icon' => 'pin',
                'count' => Site::count(), 'tone' => 'muted'];
        }

        if ($user->hasRole('manager', 'administrator')) {
            $links[] = ['label' => 'Reports', 'route' => 'reports.leave', 'active' => 'reports.*', 'icon' => 'chart'];
        }

        $links[] = ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*', 'icon' => 'bell',
            'count' => $user->unreadNotifications()->count(), 'tone' => 'neutral'];

        $view->with('navLinks', $links)
            ->with('bellUnread', $user->unreadNotifications()->count())
            ->with('bellLatest', $user->notifications()->limit(6)->get());
    }
}
