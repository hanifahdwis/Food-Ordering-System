@extends('main')

@section('title', 'Menu')

@section('content')

    <div class="menu-page">

        <section>

            <main>

                <div class="page">

                    @if ($menu->isEmpty())

                        <div class="container-empty">
                            <i class='bx bxs-error-alt'></i>
                            <div class="text">
                                @if (!empty($keyword))
                                    <span class="top">No menu found for "{{ $keyword }}".</span>
                                    <span class="bottom"><a href="{{ route('menu') }}">See all menu</a></span>
                                @else
                                    <span class="top">Sorry, no menu available at the moment.</span>
                                    <span class="bottom">Please check back later!</span>
                                @endif
                            </div>
                        </div>
                    @else
                        @php
                            // Only show category tabs that actually have items (matters for search results)
                            $tabs = $category->filter(fn ($c) => $menu->contains('category_id', $c->id));
                        @endphp

                        <div class="menu-wrapper" x-data="{ active: 'all' }">

                            <div class="menu-header">
                                <h1>{{ !empty($keyword) ? 'Results for "' . $keyword . '"' : 'Menu' }}</h1>
                                <span class="menu-count">{{ $menu->count() }} items</span>
                            </div>

                            @if ($tabs->isNotEmpty())
                                <div class="category-tabs" role="tablist">
                                    <button type="button" role="tab" :aria-selected="active === 'all'"
                                        :class="{ active: active === 'all' }" @click="active = 'all'">All</button>
                                    @foreach ($tabs as $tab)
                                        <button type="button" role="tab"
                                            :aria-selected="active === '{{ $tab->id }}'"
                                            :class="{ active: active === '{{ $tab->id }}' }"
                                            @click="active = '{{ $tab->id }}'">{{ $tab->name }}</button>
                                    @endforeach
                                </div>
                            @endif

                            <div class="food-grid">
                                @foreach ($menu as $item)
                                    <article class="food-card" x-data="{ added: false }"
                                        x-show="active === 'all' || active === '{{ $item->category_id }}'"
                                        x-transition.opacity.duration.200ms>
                                        <div class="food-card-image">
                                            <img src="{{ asset($item->image) }}" alt="{{ $item->name }}" loading="lazy">
                                            @if ($item->foodCategory)
                                                <span class="badge">{{ $item->foodCategory->name }}</span>
                                            @endif
                                        </div>
                                        <div class="food-card-body">
                                            <h2>{{ $item->name }}</h2>
                                            <div class="food-card-footer">
                                                <span class="price">RM {{ number_format($item->price, 2) }}</span>
                                                <button type="button" class="add-btn" :class="{ added }"
                                                    aria-label="Add {{ $item->name }} to cart"
                                                    @click="$store.cart.add({{ $item->id }}); added = true; setTimeout(() => added = false, 1200)">
                                                    <i class='bx' :class="added ? 'bx-check' : 'bx-plus'"></i>
                                                    <span x-text="added ? 'Added' : 'Add'"></span>
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                        </div>

                    @endif

                </div>

            </main>

        </section>

    </div>

@endsection
