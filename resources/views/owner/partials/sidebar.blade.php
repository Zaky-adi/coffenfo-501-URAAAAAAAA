
{{-- OWNER SIDEBAR --}}
<aside class="sidebar owner-sidebar" id="adminSidebar">

    {{-- BRAND --}}
    <div class="sidebar-brand">
        <h4 class="fw-bold mb-0">
            <i class="bi bi-cup-hot-fill me-1"></i>
            Coffenfo
        </h4>
        <small>OWNER PANEL</small>
    </div>

    {{-- CAFE INFORMATION --}}
    <div class="owner-cafe-info">
        <div class="owner-cafe-icon">
            <i class="bi bi-shop"></i>
        </div>

        <div class="min-w-0">
            <div class="owner-cafe-name" id="ownerSidebarCafeName">
                Grind Now Coffee Bar
            </div>
            <small id="ownerSidebarCafeArea">Batam Center</small>
        </div>
    </div>

    {{-- MENU NAVIGATION --}}
    <div class="sidebar-section">

        <small class="sidebar-heading">WORKSPACE</small>

        <nav class="nav flex-column mt-3 gap-2">

            {{-- DASHBOARD --}}
            <a href="{{ route('owner.dashboard') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.dashboard') ? 'active-menu' : '' }}">

                <i class="bi bi-grid"></i>
                <span>Dashboard Overview</span>
            </a>

            {{-- KELOLA CAFE --}}
            <a href="{{ route('owner.kelola') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.kelola') ? 'active-menu' : '' }}">

                <i class="bi bi-shop"></i>
                <span>Kelola Cafe</span>
            </a>

            {{-- BEANS & ROASTING --}}
            <a href="{{ route('owner.kelolabeans') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.kelolabeans') ? 'active-menu' : '' }}">

                <i class="bi bi-fire"></i>
                <span>Kelola Beans & Roasting</span>
            </a>

            {{-- MODERASI REVIEW --}}
            <a href="{{ route('owner.review') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.review') ? 'active-menu' : '' }}">

                <i class="bi bi-shield-check"></i>
                <span>Moderasi Review</span>
            </a>

            {{-- PESANAN MASUK --}}
            <a href="{{ route('owner.pesanan') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.pesanan') ? 'active-menu' : '' }}">

                <i class="bi bi-receipt"></i>
                <span>Pesanan Masuk</span>

                <span class="badge bg-danger rounded-pill ms-auto">
                    5
                </span>
            </a>

            {{-- KATALOG MENU DIGITAL --}}
            <a href="{{ route('owner.menu') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.menu') ? 'active-menu' : '' }}">

                <i class="bi bi-book"></i>
                <span>Katalog Menu Digital</span>
            </a>

            {{-- PENGATURAN --}}
            <a href="{{ route('owner.pengaturan') }}"
               class="nav-link sidebar-link
               {{ request()->routeIs('owner.pengaturan') ? 'active-menu' : '' }}">

                <i class="bi bi-sun"></i>
                <span>Pengaturan</span>
            </a>

        </nav>
    </div>

    {{-- SIDEBAR FOOTER --}}
    <div class="sidebar-footer owner-sidebar-footer">

        <form method="POST" action="{{ route('owner.logout') }}">
            @csrf
            <button type="submit" class="owner-logout-link">
                <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                <span>Keluar</span>
            </button>
        </form>

    </div>

</aside>

{{-- MOBILE OVERLAY --}}
<div class="sidebar-overlay" id="sidebarOverlay"></div>
