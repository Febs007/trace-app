@auth
    <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">
            <div class="sidebar-brand mb-4">
                <a href="">
                    <img src="{{ asset('img/logo/logo-trace.png') }}" alt="Elevate Logo" class="logo-img"
                        style="width: 70% !important; margin: 0 auto; ">

                </a>
            </div>
            <div class="sidebar-brand sidebar-brand-sm mb-4">
                <a href="">
                    <img src="{{ asset('img/logo/logo-trace.png') }}" alt="Elevate Logo" class="logo-img"
                        style="width: 50pt !important; margin-top:20px;">

                </a>
            </div>
            <ul class="sidebar-menu mt-4 py-4">
                <li class="menu-header">Dashboard</li>
                <li class="{{ Request::is('home') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('home') }}"><i class="fas fa-fire"></i><span>Dashboard</span></a>
                </li>
                @if (Auth::user()->role == 'diskominfo' || Auth::user()->role == 'auditor')
                    {{-- <li class="menu-header">Hak Akses</li>
                    <li class="{{ Request::is('hakakses') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('hakakses') }}"><i class="fas fa-user-shield"></i> <span>Hak
                                Akses</span></a>
                    </li> --}}
                    <li class="menu-header">Manajemen Konfigurasi (CMDB)</li>
                    <li class="{{ Request::is('configuration-items*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('configuration-items.index') }}"><i class="fas fa-server"></i>
                            <span>Configuration Items</span></a>
                    </li>
                    <li class="{{ Request::is('pemetaan-aset*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('assets.index') }}"><i class="fas fa-project-diagram"></i>
                            <span>Pemetaan Aset</span></a>
                    </li>
                    <li class="{{ Request::is('inventarisasi-aset*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('inventarisasi-aset.index') }}"><i class="fas fa-boxes"></i>
                            <span>Inventarisasi Aset</span></a>
                    </li>
                    <li class="menu-header">Perubahan & Perbaikan</li>

                    <li class="{{ Request::is('change-managements*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('change_managements.index') }}"><i
                                class="fas fa-exchange-alt"></i>
                            <span>Manajemen Perubahan</span></a>
                    </li>

                    <li class="{{ Request::is('change-calendar*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('change_calendar.index') }}"><i class="fas fa-calendar-alt"></i>
                            <span>Kalender</span></a>
                    </li>


                    <li
                        class="dropdown {{ Request::is('patch-management*') || Request::is('patch-jobs*') ? 'active' : '' }}">
                        <a href="#" class="nav-link has-dropdown" data-toggle="dropdown"><i
                                class="fas fa-download"></i> <span>Manajemen Patch</span></a>
                        <ul class="dropdown-menu">
                            <li class="{{ Request::is('patch-management') ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route('patch-jobs.dashboard') }}">Dashboard Patch</a>
                            </li>
                            <li
                                class="{{ Request::is('patch-jobs*') && !Request::is('patch-management/compliance-report*') ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route('patch-jobs.index') }}">Patch Jobs</a>
                            </li>
                            <li class="{{ Request::is('patch-management/compliance-report*') ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route('patch-jobs.compliance-report') }}"> Laporan
                                    Kepatuhan</a>
                            </li>
                        </ul>
                    </li>
                    <li class="menu-header">Pengguna & Akses</li>
                    <li class="{{ Request::is('users*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('users.index') }}"><i class="fas fa-users"></i>
                            <span>Manajemen Pengguna</span></a>
                    </li>
                @endif

                @if (Auth::user()->role == 'admin dinas')
                    <li class="{{ Request::is('configuration-items*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('configuration-items.index') }}"><i class="fas fa-server"></i>
                            <span>Configuration Items</span></a>
                    </li>
                    <li class="{{ Request::is('change-managements*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('change_managements.index') }}"><i
                                class="fas fa-exchange-alt"></i>
                            <span>Manajemen Perubahan</span></a>
                    </li>
                    <li class="{{ Request::is('change-calendar*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('change_calendar.index') }}"><i class="fas fa-calendar-alt"></i>
                            <span>Kalender Perubahan</span></a>
                    </li>
                @endif

                @if (Auth::user()->role == 'opd')
                    <li class="{{ Request::is('configuration-items*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('configuration-items.index') }}"><i class="fas fa-server"></i>
                            <span>Configuration Items</span></a>
                    </li>
                    <li class="{{ Request::is('change-calendar*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('change_calendar.index') }}"><i class="fas fa-calendar-alt"></i>
                            <span>Kalender Perubahan</span></a>
                    </li>
                @else
                @endif
                <!-- profile ganti password -->
                {{-- <li class="menu-header">Profile</li>
                <li class="{{ Request::is('profile/edit') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('profile/edit') }}"><i class="far fa-user"></i>
                        <span>Profile</span></a>
                </li>
                <li class="{{ Request::is('profile/change-password') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('profile/change-password') }}"><i class="fas fa-key"></i> <span>Ganti
                            Password</span></a>
                </li> --}}
                {{-- <li class="menu-header">Starter</li> --}}
                {{-- <li class="{{ Request::is('blank-page') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('blank-page') }}"><i class="far fa-square"></i> <span>Blank
                            Page</span></a>
                </li>
                <li class="menu-header">Examples</li>
                <li class="{{ Request::is('table-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('table-example') }}"><i class="fas fa-table"></i> <span>Table
                            Example</span></a>
                </li>
                <li class="{{ Request::is('clock-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('clock-example') }}"><i class="fas fa-clock"></i> <span>Clock
                            Example</span></a>
                </li>
                <li class="{{ Request::is('chart-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('chart-example') }}"><i class="fas fa-chart-bar"></i> <span>Chart
                            Example</span></a>
                </li>
                <li class="{{ Request::is('form-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('form-example') }}"><i class="fas fa-file-alt"></i> <span>Form
                            Example</span></a>
                </li>
                <li class="{{ Request::is('map-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('map-example') }}"><i class="fas fa-map"></i> <span>Map
                            Example</span></a>
                </li>
                <li class="{{ Request::is('calendar-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('calendar-example') }}"><i class="fas fa-calendar"></i> <span>Calendar
                            Example</span></a>
                </li>
                <li class="{{ Request::is('gallery-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('gallery-example') }}"><i class="fas fa-images"></i> <span>Gallery
                            Example</span></a>
                </li>
                <li class="{{ Request::is('todo-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('todo-example') }}"><i class="fas fa-list"></i> <span>Todo
                            Example</span></a>
                </li>
                <li class="{{ Request::is('contact-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('contact-example') }}"><i class="fas fa-envelope"></i> <span>Contact
                            Example</span></a>
                </li>
                <li class="{{ Request::is('faq-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('faq-example') }}"><i class="fas fa-question-circle"></i> <span>FAQ
                            Example</span></a>
                </li>
                <li class="{{ Request::is('news-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('news-example') }}"><i class="fas fa-newspaper"></i> <span>News
                            Example</span></a>
                </li>
                <li class="{{ Request::is('about-example') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('about-example') }}"><i class="fas fa-info-circle"></i> <span>About
                            Example</span></a>
                </li> --}}
            </ul>
        </aside>
    </div>
@endauth
