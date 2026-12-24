@extends('front.layout')

@section('title', 'Actualités')
@section('body_class', 'starter-page-page inner-page')

@push('styles')
<style>
    .tab a { color: black !important; }
  </style>
@endpush

@section('content')


<main class="main">

    <!-- =====================================================
         BANDEAU ACTUALITÉS
         ===================================================== -->
    <section class="actualities-banner">

      <img
        src="{{ asset('front/assets/img/back29.png') }}"
        alt=""
        class="actualities-banner__image"
      >

      <div class="container actualities-banner__content">

        <!-- PARTIE GAUCHE -->
        <div class="actualities-banner__text">

          <div class="actualities-banner__label">
            <span class="actualities-banner__label-icon"></span>
            <span>ASENIM</span>
            <span class="actualities-banner__label-line"></span>
          </div>

          <h1>Actualités & événements</h1>

          <p>
            Toute l'actualité de l'association<br>
            et de ses membres diplômés
          </p>

        </div>

        <!-- PARTIE DROITE : VALEURS -->
        <div class="actualities-banner__values">

          <div class="actualities-banner__value actualities-banner__value--standard">
            <div class="actualities-banner__icon">
              <i class="bi bi-calendar2-week-fill"></i>
            </div>
            <span>Rendez-vous</span>
          </div>

          <div class="actualities-banner__value actualities-banner__value--standard">
            <div class="actualities-banner__icon">
              <i class="bi bi-megaphone-fill"></i>
            </div>
            <span>Evènements</span>
          </div>

          <div class="actualities-banner__value actualities-banner__value--search">
            <div class="actualities-banner__icon actualities-banner__search-trigger" aria-hidden="true">
              <i class="bi bi-search"></i>
            </div>
            <form class="actualities-banner__search-form" role="search" action="{{ route('front.news') }}" method="get">
              <input class="actualities-banner__search-input" type="search" name="q" value="{{ request('q') }}"
                     placeholder="Rechercher..." aria-label="Rechercher" autocomplete="off">
            </form>
          </div>

        </div>

      </div>

    </section>

    <!-- =====================================================
         SECTION ACTUALITÉS — alimentée par l'administration
    ===================================================== -->
    <section id="Act" class="actualites-section">
      <div class="actualites-container" id="news-region" data-news-region aria-live="polite">

        @if (request('q'))
          <div class="front-search-summary">
            <p>
              @php $found = $counts['news'] + $counts['event']; @endphp
              {{ $found }} {{ $found > 1 ? 'résultats' : 'résultat' }} pour « <strong>{{ request('q') }}</strong> »
            </p>
            <a href="{{ route('front.news') }}">Effacer la recherche <i class="bi bi-x-lg"></i></a>
          </div>
        @endif

        {{-- À la une : les 3 publications les plus récentes (actualité / événement en alternance) --}}
        @if ($featured->isNotEmpty())
          <div class="actualites-featured-frame">
            <div class="actualites-frame-heading">
              <h2>À la une</h2>
              <span class="actualites-frame-heading__line" aria-hidden="true"></span>
            </div>
            <div class="actualites-grid actualites-grid--featured">
              @foreach ($featured as $item)
                @include('front.news.partials.card', ['item' => $item])
              @endforeach
            </div>
          </div>
        @endif

        {{-- Liste filtrée : boutons Actualités / Événements --}}
        <div class="actualites-other-frame" id="liste">
          <div class="news-toolbar">
          <nav class="news-type-switch" aria-label="Filtrer par type de publication">
            @foreach (['news' => ['Actualités', 'bi-newspaper'], 'event' => ['Événements', 'bi-calendar-event']] as $key => [$label, $icon])
              <a href="{{ route('front.news', array_filter(['type' => $key === 'event' ? 'event' : null, 'q' => request('q')])) }}#liste"
                 class="news-type-switch__btn is-{{ $key }} {{ $type === $key ? 'is-active' : '' }}"
                 @if ($type === $key) aria-current="page" @endif>
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                <span>{{ $label }}</span>
                <span class="news-type-switch__count">{{ $counts[$key] }}</span>
              </a>
            @endforeach
          </nav>

          {{-- Recherche dans le type affiché : s'ouvre en cliquant sur la loupe (ouverte si une recherche est active) --}}
          <div class="news-search-wrap {{ request('q') ? 'is-open' : '' }}" data-search-wrap>
          <button type="button" class="news-search-toggle" data-search-toggle aria-controls="news-search-form"
                  aria-expanded="{{ request('q') ? 'true' : 'false' }}" aria-label="Ouvrir la recherche" title="Rechercher">
            <i class="bi bi-search" aria-hidden="true"></i>
          </button>
          <form class="news-search" id="news-search-form" action="{{ route('front.news') }}#liste" method="get" role="search">
            @if ($type === 'event')<input type="hidden" name="type" value="event">@endif
            <label for="news-search-input" class="visually-hidden">Rechercher {{ $type === 'event' ? 'un événement' : 'une actualité' }}</label>
            <input id="news-search-input" type="search" name="q" value="{{ request('q') }}" autocomplete="off"
                   placeholder="Rechercher {{ $type === 'event' ? 'un événement' : 'une actualité' }}…">
            @if (request('q'))
              <a href="{{ route('front.news', $type === 'event' ? ['type' => 'event'] : []) }}#liste" class="news-search__clear" aria-label="Effacer la recherche"><i class="bi bi-x-lg"></i></a>
            @endif
            <button type="submit">Rechercher</button>
          </form>
          </div>
          </div>

          @if ($news->isEmpty())
            <div class="front-empty">
              <i class="bi {{ $type === 'event' ? 'bi-calendar-event' : 'bi-newspaper' }}" aria-hidden="true"></i>
              @if (request('q'))
                <h2>{{ $type === 'event' ? 'Aucun événement trouvé' : 'Aucune actualité trouvée' }}</h2>
                <p>Essayez avec un autre mot-clé ou consultez l’autre catégorie.</p>
              @else
                <h2>{{ $type === 'event' ? 'Aucun événement pour le moment' : 'Aucune actualité pour le moment' }}</h2>
                <p>Revenez bientôt : les prochaines publications de l’ASENIM seront affichées ici.</p>
              @endif
            </div>
          @else
            <div class="actualites-grid actualites-grid--others" id="actualitesGrid">
              @foreach ($news as $item)
                @include('front.news.partials.card', ['item' => $item])
              @endforeach
            </div>
          @endif
        </div>

        @if ($news->lastPage() > 1)
          @php
            $current = $news->currentPage();
            $last = $news->lastPage();
            $pages = collect([1, $current - 1, $current, $current + 1, $last])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
          @endphp
          <nav class="actualites-pagination" aria-label="Pagination des {{ $type === 'event' ? 'événements' : 'actualités' }}">
            @if ($news->onFirstPage())
              <span class="page-arrow is-disabled" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
            @else
              <a class="page-arrow" href="{{ $news->previousPageUrl() }}" aria-label="Page précédente"><i class="bi bi-chevron-left"></i></a>
            @endif

            @foreach ($pages as $i => $p)
              @if ($i > 0 && $p - $pages[$i - 1] > 1)
                <span class="page-dots">…</span>
              @endif
              <a class="page-number {{ $p === $current ? 'active' : '' }}" href="{{ $news->url($p) }}" @if ($p === $current) aria-current="page" @endif>{{ $p }}</a>
            @endforeach

            @if ($news->hasMorePages())
              <a class="page-arrow" href="{{ $news->nextPageUrl() }}" aria-label="Page suivante"><i class="bi bi-chevron-right"></i></a>
            @else
              <span class="page-arrow is-disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
            @endif
          </nav>
        @endif
      </div>
    </section>
  </main>
@endsection


@push('scripts')
<script src="{{ asset('front/assets/js/news-list.js') }}?v={{ filemtime(public_path('front/assets/js/news-list.js')) }}"></script>
@endpush
