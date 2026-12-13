@php
    $currentUser = auth()->user();
    $navItems = [
        [
            'route' => 'dashboard',
            'active' => ['dashboard'],
            'label' => 'Dashboard',
            'icon' => 'bi-grid-1x2',
            'roles' => ['admin', 'analyst', 'developer'],
            'badge' => null,
        ],
        [
            'route' => 'vulnerabilities.index',
            'active' => ['vulnerabilities.index', 'vulnerabilities.show'],
            'label' => 'Kerentanan',
            'icon' => 'bi-bug',
            'roles' => ['admin', 'analyst', 'developer'],
            'badge' => ($sidebarStats['active'] ?? 0) > 0 ? (string) $sidebarStats['active'] : null,
        ],
        [
            'route' => 'vulnerabilities.create',
            'active' => ['vulnerabilities.create'],
            'label' => 'Tiket Baru',
            'icon' => 'bi-plus-square',
            'roles' => ['admin', 'analyst'],
            'badge' => null,
        ],
        [
            'route' => 'forum.index',
            'active' => ['forum.*'],
            'label' => 'Forum Diskusi',
            'icon' => 'bi-chat-left-text',
            'roles' => ['admin', 'analyst', 'developer'],
            'badge' => null,
        ],
        [
            'route' => 'assets.index',
            'active' => ['assets.*'],
            'label' => 'Aset',
            'icon' => 'bi-hdd-network',
            'roles' => ['admin'],
            'badge' => null,
        ],
        [
            'route' => 'audit-logs.index',
            'active' => ['audit-logs.*'],
            'label' => 'Audit Log',
            'icon' => 'bi-journal-text',
            'roles' => ['admin', 'analyst', 'developer'],
            'badge' => null,
        ],
        [
            'route' => 'guide',
            'active' => ['guide'],
            'label' => 'Bantuan & Panduan',
            'icon' => 'bi-question-circle',
            'roles' => ['admin', 'analyst', 'developer'],
            'badge' => null,
        ],
    ];
@endphp
<aside class="vt-sidebar" id="appSidebar" aria-label="Menu samping aplikasi">
    <div class="vt-sidebar-header">
        <a class="vt-brand" href="{{ route('dashboard') }}">
            <span class="vt-logo" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
            <span class="vt-brand-text">Vuln<strong>Track</strong></span>
        </a>
        <button type="button" class="vt-sidebar-close d-lg-none" id="sidebarCloseBtn" aria-label="Tutup menu navigasi">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    @if ($currentUser)
        <div class="vt-sidebar-user">
            <span class="vt-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
            <div class="vt-sidebar-user-meta">
                <div class="vt-sidebar-user-name">{{ $currentUser->name }}</div>
                <div class="vt-sidebar-user-role">{{ $currentUser->roleLabel() }}</div>
            </div>
        </div>
    @endif

    <nav class="vt-sidebar-nav" aria-label="Navigasi utama">
        <ul class="vt-nav-list list-unstyled mb-0">
            @foreach ($navItems as $item)
                @if ($currentUser && $currentUser->hasRole(...$item['roles']))
                    @php
                        $isActive = request()->routeIs(...$item['active']);
                    @endphp
                    <li>
                        <a class="vt-nav-item {{ $isActive ? 'active' : '' }}"
                           href="{{ route($item['route']) }}"
                           @if ($isActive) aria-current="page" @endif>
                            <i class="bi {{ $item['icon'] }} vt-nav-icon" aria-hidden="true"></i>
                            <span class="vt-nav-label">{{ $item['label'] }}</span>
                            @if ($item['badge'] !== null)
                                <span class="vt-nav-badge" title="Tiket aktif">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>

    @if ($currentUser)
        <div class="vt-sidebar-footer">
            <form action="{{ route('logout') }}" method="post" class="m-0">
                @csrf
                <button type="submit" class="vt-sidebar-logout">
                    <i class="bi bi-box-arrow-right vt-nav-icon" aria-hidden="true"></i>
                    <span class="vt-nav-label">Keluar</span>
                </button>
            </form>
        </div>
    @endif
</aside>
