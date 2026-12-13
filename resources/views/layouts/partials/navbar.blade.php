@php
    $user = auth()->user();
@endphp
<header class="vt-topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button"
                class="vt-topbar-btn d-lg-none"
                id="mobileMenuBtn"
                aria-controls="appSidebar"
                aria-expanded="false">
            <i class="bi bi-list fs-5" aria-hidden="true"></i>
            <span>Menu</span>
        </button>

        <button type="button"
                class="vt-topbar-btn vt-topbar-icon-btn d-none d-lg-inline-flex"
                id="desktopSidebarBtn"
                aria-controls="appSidebar"
                aria-expanded="true"
                aria-label="Ciutkan atau bentangkan sidebar">
            <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
        </button>
    </div>

    <div class="d-flex align-items-center gap-2">
        @if (($sidebarStats['overdue'] ?? 0) > 0)
            <a href="{{ route('vulnerabilities.index', ['sla' => 'overdue']) }}" class="vt-topbar-alert" title="Lihat tiket melewati SLA">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                <span>{{ (int) $sidebarStats['overdue'] }} Overdue</span>
            </a>
        @endif

        <a href="{{ route('guide') }}" class="vt-topbar-btn" title="Bantuan &amp; Panduan">
            <i class="bi bi-question-circle" aria-hidden="true"></i>
            <span class="d-none d-sm-inline">Panduan</span>
        </a>

        @if ($user && $user->hasRole('admin', 'analyst') && ! request()->routeIs('vulnerabilities.create'))
            <a href="{{ route('vulnerabilities.create') }}" class="btn btn-primary btn-sm vt-btn-primary">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Tiket Baru</span>
            </a>
        @endif

        @if ($user)
            <div class="dropdown">
                <button class="vt-user-trigger dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        aria-label="Menu akun {{ $user->name }}">
                    <span class="vt-avatar vt-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="d-none d-sm-inline text-start lh-sm">
                        <span class="d-block fw-semibold vt-user-trigger-name">{{ $user->name }}</span>
                        <span class="d-block vt-user-trigger-role">{{ $user->roleLabel() }}</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end vt-dropdown-menu">
                    <li class="px-3 py-2">
                        <div class="fw-semibold small">{{ $user->name }}</div>
                        <div class="small text-secondary">{{ $user->email }}</div>
                        <div class="mt-2">{{ \App\Support\UiHelper::roleBadge($user->role) }}</div>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a href="{{ route('forum.index') }}" class="dropdown-item small py-2">
                            <i class="bi bi-chat-left-text me-2" aria-hidden="true"></i>Forum Diskusi
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('guide') }}" class="dropdown-item small py-2">
                            <i class="bi bi-question-circle me-2" aria-hidden="true"></i>Bantuan &amp; Panduan
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="post" class="m-0">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger fw-medium small py-2">
                                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        @endif
    </div>
</header>
