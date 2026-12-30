<nav class="nav flex-column flex-grow-1">
    <div class="ms-nav-heading mt-0">Overview</div>
    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
        <i class="bi bi-speedometer2 me-2"></i>Dashboard
    </a>

    @if (auth()->user()->hasPermission('artisans.view') || auth()->user()->hasPermission('training.view'))
        <div class="ms-nav-heading">Artisan Development</div>
        @if (auth()->user()->hasPermission('artisans.view'))
            <a class="nav-link {{ request()->routeIs('admin.artisans.*') ? 'active' : '' }}" href="{{ route('admin.artisans.index') }}">
                <i class="bi bi-people me-2"></i>Artisans
            </a>
            <a class="nav-link {{ request()->routeIs('admin.skills.*') ? 'active' : '' }}" href="{{ route('admin.skills.index') }}">
                <i class="bi bi-stars me-2"></i>Skills
            </a>
        @endif
        @if (auth()->user()->hasPermission('training.view'))
            <a class="nav-link {{ request()->routeIs('admin.training.programmes.*') || request()->routeIs('admin.training.sessions.*') ? 'active' : '' }}" href="{{ route('admin.training.programmes.index') }}">
                <i class="bi bi-mortarboard me-2"></i>Training Programmes
            </a>
        @endif
        @if (auth()->user()->hasPermission('reports.operational'))
            <a class="nav-link {{ request()->routeIs('admin.training.report') ? 'active' : '' }}" href="{{ route('admin.training.report') }}">
                <i class="bi bi-graph-up me-2"></i>Training Report
            </a>
        @endif
    @endif

    @if (auth()->user()->hasPermission('inventory.view') || auth()->user()->hasPermission('production.view'))
        <div class="ms-nav-heading">Operations</div>
        @if (auth()->user()->hasPermission('inventory.view'))
            <a class="nav-link {{ request()->routeIs('admin.inventory.items.*') ? 'active' : '' }}" href="{{ route('admin.inventory.items.index') }}">
                <i class="bi bi-box-seam me-2"></i>Stock Items
            </a>
            <a class="nav-link {{ request()->routeIs('admin.inventory.movements.*') ? 'active' : '' }}" href="{{ route('admin.inventory.movements.index') }}">
                <i class="bi bi-arrow-left-right me-2"></i>Stock Movements
            </a>
            <a class="nav-link {{ request()->routeIs('admin.inventory.locations.*') ? 'active' : '' }}" href="{{ route('admin.inventory.locations.index') }}">
                <i class="bi bi-geo-alt me-2"></i>Stock Locations
            </a>
            <a class="nav-link {{ request()->routeIs('admin.inventory.reports.*') ? 'active' : '' }}" href="{{ route('admin.inventory.reports.index') }}">
                <i class="bi bi-clipboard-data me-2"></i>Inventory Reports
            </a>
        @endif
        @if (auth()->user()->hasPermission('production.view'))
            <a class="nav-link {{ request()->routeIs('admin.production.*') ? 'active' : '' }}" href="{{ route('admin.production.orders.index') }}">
                <i class="bi bi-clipboard-check me-2"></i>Production Orders
            </a>
        @endif
    @endif

    @if (auth()->user()->hasPermission('catalogue.view') || auth()->user()->hasPermission('orders.view'))
        <div class="ms-nav-heading">Commerce</div>
        @if (auth()->user()->hasPermission('catalogue.view'))
            <a class="nav-link {{ request()->routeIs('admin.catalogue.*') ? 'active' : '' }}" href="{{ route('admin.catalogue.products.index') }}">
                <i class="bi bi-bag me-2"></i>Products
            </a>
        @endif
        @if (auth()->user()->hasPermission('orders.view'))
            <a class="nav-link {{ request()->routeIs('admin.sales.customers.*') ? 'active' : '' }}" href="{{ route('admin.sales.customers.index') }}">
                <i class="bi bi-person-lines-fill me-2"></i>Customers
            </a>
            <a class="nav-link {{ request()->routeIs('admin.sales.orders.*') ? 'active' : '' }}" href="{{ route('admin.sales.orders.index') }}">
                <i class="bi bi-receipt me-2"></i>Orders &amp; Sales
            </a>
        @endif
    @endif

    @if (auth()->user()->hasPermission('payments.prepare') || auth()->user()->hasPermission('finance.view'))
        <div class="ms-nav-heading">Finance</div>
        @if (auth()->user()->hasPermission('payments.prepare'))
            <a class="nav-link {{ request()->routeIs('admin.finance.payments.*') ? 'active' : '' }}" href="{{ route('admin.finance.payments.index') }}">
                <i class="bi bi-cash-stack me-2"></i>Artisan Payments
            </a>
        @endif
        @if (auth()->user()->hasPermission('finance.view'))
            <a class="nav-link {{ request()->routeIs('admin.finance.expenses.*') ? 'active' : '' }}" href="{{ route('admin.finance.expenses.index') }}">
                <i class="bi bi-wallet2 me-2"></i>Expenses
            </a>
            <a class="nav-link {{ request()->routeIs('admin.finance.summary') ? 'active' : '' }}" href="{{ route('admin.finance.summary') }}">
                <i class="bi bi-calculator me-2"></i>Costing &amp; Summary
            </a>
        @endif
    @endif

    @if (auth()->user()->hasPermission('partnerships.view'))
        <div class="ms-nav-heading">Partnerships &amp; Funding</div>
        <a class="nav-link {{ request()->routeIs('admin.partnerships.partners.*') ? 'active' : '' }}" href="{{ route('admin.partnerships.partners.index') }}">
            <i class="bi bi-building me-2"></i>Partners
        </a>
        <a class="nav-link {{ request()->routeIs('admin.funding.opportunities.*') ? 'active' : '' }}" href="{{ route('admin.funding.opportunities.index') }}">
            <i class="bi bi-search-heart me-2"></i>Opportunities
        </a>
        <a class="nav-link {{ request()->routeIs('admin.funding.applications.*') ? 'active' : '' }}" href="{{ route('admin.funding.applications.index') }}">
            <i class="bi bi-file-earmark-text me-2"></i>Applications
        </a>
        <a class="nav-link {{ request()->routeIs('admin.funding.projects.*') ? 'active' : '' }}" href="{{ route('admin.funding.projects.index') }}">
            <i class="bi bi-kanban me-2"></i>Funded Projects
        </a>
    @endif

    @if (auth()->user()->hasPermission('cms.manage'))
        <div class="ms-nav-heading">Website Content</div>
        <a class="nav-link {{ request()->routeIs('admin.cms.pages.*') ? 'active' : '' }}" href="{{ route('admin.cms.pages.index') }}">
            <i class="bi bi-file-earmark-richtext me-2"></i>Pages
        </a>
        <a class="nav-link {{ request()->routeIs('admin.cms.posts.*') ? 'active' : '' }}" href="{{ route('admin.cms.posts.index') }}">
            <i class="bi bi-journal-bookmark me-2"></i>Journal Stories
        </a>
        <a class="nav-link {{ request()->routeIs('admin.cms.enquiries.*') ? 'active' : '' }}" href="{{ route('admin.cms.enquiries.index') }}">
            <i class="bi bi-envelope-paper me-2"></i>Enquiries
        </a>
    @endif

    @if (auth()->user()->hasPermission('users.manage') || auth()->user()->hasPermission('roles.manage') || auth()->user()->hasPermission('settings.manage') || auth()->user()->hasPermission('audit.view'))
        <div class="ms-nav-heading">Administration</div>
        @if (auth()->user()->hasPermission('users.manage'))
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                <i class="bi bi-person-gear me-2"></i>Users
            </a>
        @endif
        @if (auth()->user()->hasPermission('roles.manage'))
            <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
                <i class="bi bi-shield-lock me-2"></i>Roles &amp; Permissions
            </a>
        @endif
        @if (auth()->user()->hasPermission('settings.manage'))
            <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">
                <i class="bi bi-sliders me-2"></i>System Settings
            </a>
        @endif
        @if (auth()->user()->hasPermission('audit.view'))
            <a class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">
                <i class="bi bi-journal-text me-2"></i>Audit Logs
            </a>
        @endif
    @endif
</nav>
