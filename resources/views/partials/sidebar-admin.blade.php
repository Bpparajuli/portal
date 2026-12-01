<div class="nav-section">Main</div>
<a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
    <i class="fas fa-chart-pie"></i> <span>Dashboard</span>
</a>

<div class="nav-section">Management</div>
<a href="{{ route('admin.students.index') }}"
    class="nav-link {{ request()->routeIs('admin.students.*') ? 'active' : '' }}">
    <i class="fas fa-user-graduate"></i> <span>Students</span>
</a>

<a href="{{ route('admin.applications.index') }}"
    class="nav-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }}">
    <i class="fas fa-file-alt"></i> <span>Applications</span>
</a>

<a href="{{ route('admin.application-status.index') }}"
    class="nav-link {{ request()->routeIs('admin.application-status.*') ? 'active' : '' }}">
    <i class="fas fa-tags"></i> <span>Application Status</span>
</a>

<a href="{{ route('admin.universities.index') }}"
    class="nav-link {{ request()->routeIs('admin.universities.*') ? 'active' : '' }}">
    <i class="fas fa-university"></i> <span>Universities</span>
</a>

<a href="{{ route('admin.courses.index') }}"
    class="nav-link {{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">
    <i class="fas fa-book"></i> <span>Courses</span>
</a>

<a href="{{ route('admin.exports.index') }}"
    class="nav-link {{ request()->routeIs('admin.exports.*') ? 'active' : '' }}">
    <i class="fas fa-download"></i> <span>Export Data</span>
</a>

<a href="{{ route('admin.revenues.index') }}"
    class="nav-link {{ request()->routeIs('admin.revenues.*') ? 'active' : '' }}">
    <i class="fas fa-coins"></i> <span>Revenue</span>
</a>

<a href="{{ route('crm.university-payments.index') }}"
    class="nav-link {{ request()->routeIs('crm.university-payments.*') ? 'active' : '' }}">
    <i class="fas fa-building-columns"></i> <span>University Payments</span>
</a>

<div class="nav-section">Communication</div>

<a href="{{ route('mail.index') }}"
    class="nav-link {{ request()->routeIs('mail.*') ? 'active' : '' }}">
    <i class="fas fa-envelope"></i> <span>Mailboxes</span>
</a>

<a href="{{ route('admin.emails.bulk') }}"
    class="nav-link {{ request()->routeIs('admin.emails.bulk*') ? 'active' : '' }}">
    <i class="fas fa-users"></i> <span>Bulk Email</span>
</a>

<a href="{{ route('admin.chat') }}" class="nav-link {{ request()->routeIs('admin.chat') ? 'active' : '' }}">
    <i class="fas fa-comments"></i> <span>Chat</span>
</a>

<a href="{{ route('admin.notifications.index') }}"
    class="nav-link {{ request()->routeIs('admin.notifications.index') ? 'active' : '' }}">
    <i class="fas fa-bell"></i> <span>Notifications</span>
</a>

<a href="{{ route('admin.notifications.routing') }}"
    class="nav-link {{ request()->routeIs('admin.notifications.routing*') ? 'active' : '' }}">
    <i class="fas fa-random"></i> <span>Notification Routing</span>
</a>

<a href="{{ route('admin.enquiries.index') }}"
    class="nav-link {{ request()->routeIs('admin.enquiries.*') ? 'active' : '' }}">
    <i class="fas fa-question-circle"></i> <span>Enquiries</span>
</a>


{{-- THREE PILLARS --}}
<div class="nav-section">Administration</div>

<a href="{{ route('admin.settings.index') }}"
    class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
    <i class="fas fa-cogs"></i>
    <span>Settings</span>
</a>

<a href="{{ route('admin.css.index') }}" class="nav-link {{ request()->routeIs('admin.css.*') ? 'active' : '' }}">
    <i class="fas fa-palette"></i>
    <span>Design & CSS</span>
</a>

<a href="{{ route('admin.content.index') }}"
    class="nav-link {{ request()->routeIs('admin.content.*') ? 'active' : '' }}">
    <i class="fas fa-edit"></i>
    <span>Content</span>
</a>

<div class="nav-section">System</div>

<a href="{{ route('admin.activities.index') }}"
    class="nav-link {{ request()->routeIs('admin.activities.*') ? 'active' : '' }}">
    <i class="fas fa-history"></i> <span>Activity Log</span>
</a>

<a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
    <i class="fas fa-users-cog"></i>
    <span>Users</span>
</a>

<a href="{{ route('admin.users.waiting') }}"
    class="nav-link {{ request()->routeIs('admin.users.waiting') ? 'active' : '' }}">
    <i class="fas fa-clock"></i>
    <span>Waiting List</span>
</a>

<a href="{{ route('admin.trash.index') }}" class="nav-link {{ request()->routeIs('admin.trash.*') ? 'active' : '' }}">
    <i class="fas fa-trash-alt"></i>
    <span>Recycle Bin</span>
</a>

<a href="{{ route('admin.backup.index') }}"
    class="nav-link {{ request()->routeIs('admin.backup.*') ? 'active' : '' }}">
    <i class="fas fa-shield-alt"></i>
    <span>Backup</span>
</a>

<a href="{{ route('crm.dashboard') }}" class="nav-link">
    <i class="fas fa-tasks"></i>
    <span>CRM</span>
</a>
