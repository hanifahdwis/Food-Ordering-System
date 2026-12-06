@extends('company.staff.main')

@section('title', 'Kelola Meja')

@section('content')

    <section>

        <div class="customer-order-create">

            <main>

                @if (session('success-message'))
                    <div class="success-message left-green">
                        <i class='bx bxs-check-circle'></i>
                        <div class="text">
                            <span>Berhasil</span>
                            <span class="message">{{ session('success-message') }}</span>
                        </div>
                    </div>
                @endif

                <div class="content">

                    <div class="header">
                        <h1>Tambah Nomor Meja</h1>
                    </div>

                    <form action="{{ route('customer-order.store') }}" method="POST">

                        @csrf

                        <div class="create-section">

                            <div class="header">
                                <h4>Detail Meja</h4>
                            </div>

                            <span class="star">Nomor Meja</span>
                            <input type="text" name="table_number" placeholder="Masukkan nomor meja, contoh: 12" required>
                            @foreach ($errors->get('validation-error-message') as $error)
                                <div class="validation-error-message">{{ $error }}</div>
                            @endforeach

                        </div>

                        <div class="button-section">
                            <input type="submit" value="Tambah Meja">
                            <a href="{{ route('customer-order') }}"><span>Batal</span></a>
                        </div>

                        <input type="hidden" name="_token" value="{{ csrf_token() }}" />

                    </form>

                    <div class="dining-table-section">

                        <div class="table-top">
                            <h3>Daftar Meja</h3>
                        </div>

                        <table>

                            <thead>
                                <tr>
                                    <th><input type="checkbox"></th>
                                    <th>Nomor Meja</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($diningTable as $table)
                                    <tr>
                                        <td><input type="checkbox"></td>
                                        <td>{{ $table->table_name }}</td>
                                        <td>
                                            @if ($table->isOccupied)
                                                Terisi
                                            @else
                                                Kosong
                                            @endif
                                        </td>
                                        <td><a href="#"><i class='bx bxs-pencil'></i><span>Ubah</span></a></td>
                                    </tr>
                                @endforeach
                            </tbody>

                        </table>

                    </div>

                </div>

            </main>

        </div>

    </section>

@endsection