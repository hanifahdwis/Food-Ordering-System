@extends('company.staff.main')

@section('title', 'Antrean Pesanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff-order-queue.css') }}">
@endpush

@section('content')

    <section>

        <div class="order-queue-page">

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

                @if ($errors->has('status'))
                    <div class="error-message left-red">
                        <i class='bx bxs-error-circle'></i>
                        <div class="text">
                            <span>Gagal</span>
                            <span class="message">{{ $errors->first('status') }}</span>
                        </div>
                    </div>
                @endif

                {{-- Small toast used by staff.js after a status change --}}
                <div class="queue-toast" id="queue-toast" role="status" aria-live="polite" hidden></div>

                <div class="queue-header">
                    <div>
                        <h1>Antrean Pesanan</h1>
                        <p>Pesanan paling lama ada di urutan pertama.</p>
                    </div>
                    <a href="{{ route('customer-order-create') }}" class="queue-header__action">
                        <i class='bx bxs-plus-circle'></i><span>Kelola Meja</span>
                    </a>
                </div>

                <div class="queue-summary">
                    <div class="queue-summary__item queue-summary__item--pending">
                        <i class='bx bxs-time-five'></i>
                        <div>
                            <span class="queue-summary__label">Menunggu disiapkan</span>
                            <span class="queue-summary__value" data-summary="pending">{{ $summary['pending'] }}</span>
                        </div>
                    </div>
                    <div class="queue-summary__item queue-summary__item--done">
                        <i class='bx bxs-check-circle'></i>
                        <div>
                            <span class="queue-summary__label">Selesai hari ini ({{ now()->locale('id')->translatedFormat('j M') }})</span>
                            <span class="queue-summary__value" data-summary="completed_today">{{ $summary['completed_today'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="queue-grid" id="order-queue">
                    @foreach ($customerOrder as $order)
                        <article class="order-card" data-order-card data-order-id="{{ $order->id }}">

                            <header class="order-card__head">
                                <div class="order-card__table">
                                    <span class="order-card__table-label">Meja</span>
                                    <span class="order-card__table-number">{{ $order->diningTable?->table_name ?? '-' }}</span>
                                </div>
                                <span class="badge {{ $order->order_status->badgeClass() }}" data-status-badge>
                                    {{ $order->order_status->label() }}
                                </span>
                            </header>

                            <div class="order-card__meta">
                                <span title="{{ $order->created_at?->format('d M Y H:i') }}">
                                    <i class='bx bx-time'></i> {{ $order->created_at?->locale('id')->diffForHumans() }}
                                </span>
                                @if ($order->customer_contact)
                                    <span class="contact"><i class='bx bxs-phone'></i> {{ $order->customer_contact }}</span>
                                @endif
                            </div>

                            <ul class="order-card__items">
                                @foreach ($order->orderDetails as $detail)
                                    <li>
                                        <span class="qty">{{ $detail->quantity }}x</span>
                                        <span class="name">{{ $detail->foodMenu?->name ?? 'Menu dihapus' }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <footer class="order-card__foot">
                                <div class="order-card__info">
                                    <span class="total">RM {{ number_format($order->order_total_price, 2) }}</span>
                                    <span class="paid {{ $order->isPaid ? 'paid--yes' : 'paid--no' }}">
                                        {{ $order->isPaid ? 'Lunas' : 'Belum bayar' }}
                                    </span>
                                </div>

                                {{-- Works without JavaScript too; staff.js turns it into a fetch() call --}}
                                <form action="{{ route('update-order', $order) }}" method="POST" class="order-card__form" data-complete-form>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Enums\OrderStatusEnum::Completed->value }}">

                                    <button type="submit" class="btn btn--done" data-complete-button>
                                        <i class='bx bx-check'></i><span>Tandai Selesai</span>
                                    </button>

                                    <div class="order-card__confirm" data-confirm hidden>
                                        <span>Yakin sudah selesai?</span>
                                        <button type="button" class="btn btn--yes" data-confirm-yes>Ya</button>
                                        <button type="button" class="btn btn--no" data-confirm-no>Batal</button>
                                    </div>
                                </form>
                            </footer>

                        </article>
                    @endforeach
                </div>

                <div class="queue-empty" id="queue-empty" @if ($customerOrder->isNotEmpty()) hidden @endif>
                    <i class='bx bx-party'></i>
                    <h3>Tidak ada pesanan dalam antrean</h3>
                    <p>Semua pesanan sudah selesai. Pesanan baru akan muncul di sini.</p>
                </div>

                <div class="queue-pagination">
                    {{ $customerOrder->links('company.partials.paginator') }}
                </div>

            </main>

        </div>

    </section>

@endsection