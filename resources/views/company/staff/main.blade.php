<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="{{ asset('css/staff-style.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @stack('styles')
    <title>@yield('title', 'Staff')</title>
</head>

<body>

    <!-- Sidebar -->
    <div class="sidebar">

        <div class="content">
            <ul>
                <li>
                    <a href="#" class="logo">
                        <img src="{{ asset('images/logo.png') }}" alt="Hash Logo">
                        <span>Hash Restaurant</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs(['staff-dashboard', 'login']) ? 'active' : '' }}">
                    <a href="{{ route('staff-dashboard') }}">
                        <i class='bx bxs-dashboard'></i>
                        <span>Dasbor</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs(['customer-order', 'customer-order-create']) ? 'active' : '' }}">
                    <a href="{{ route('customer-order') }}">
                        <i class='bx bxs-spreadsheet'></i>
                        <span>Pesanan</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs(['customer-reservation']) ? 'active' : '' }}">
                    <a href="{{ route('customer-reservation') }}">
                        <i class='bx bxs-book'></i>
                        <span>Reservasi</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class='bx bxs-message-alt-error'></i>
                        <span>Keluhan</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class='bx bxs-dollar-circle'></i>
                        <span>Kas Kecil</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class='bx bxs-dashboard'></i>
                        <span>Lainnya</span>
                    </a>
                </li>
            </ul>
            <ul>
                <li class="logout">
                    <form action="{{ route('logout') }}" method="POST" id="logout-form">

                        @csrf

                        <button type="button" id="logout-button">
                            <i class='bx bx-log-out-circle'></i>
                            <span>Keluar</span>
                        </button>

                        <input type="hidden" name="_token" value="{{ csrf_token() }}">

                    </form>
                </li>
            </ul>
        </div>

    </div>

    <div class="topbar">

        <div class="content">

            <div class="menu-button">
                <i class='bx bx-menu'></i>
            </div>

            <div class="user">
                @if (Auth::user()->photo)
                    <img src="{{ asset(Auth::user()->photo) }}" alt="Foto pengguna" class="user-profile" id="profile-menu">
                @else
                    <i class='bx bxs-user-circle' id="profile-menu"></i>
                @endif
                <ul class="toggle-profile">
                    <li><a href="{{ route('staff-profile-show', Auth::user()->id) }}"><i class='bx bxs-user-detail'></i><span>Ubah Profil</span></a></li>
                    <li><a href="#"><i class='bx bxs-key'></i><span>Ganti Kata Sandi</span></a></li>
                    <li class="logout">
                        <form action="{{ route('logout') }}" method="POST" id="logout-form">

                            @csrf

                            <button type="button" id="logout-button-topbar">
                                <i class='bx bx-log-out-circle'></i>
                                <span>Keluar</span>
                            </button>

                            <input type="hidden" name="_token" value="{{ csrf_token() }}">

                        </form>
                    </li>
                </ul>
            </div>

        </div>

    </div>

    @yield('content')

    <script src="{{ asset('js/staff.js') }}"></script>
    @stack('scripts')

</body>

</html>