@extends('layouts.app')

@section('title', $activeThread ? $activeThread->subject . ' - Forum Diskusi' : 'Forum Diskusi')

@section('content')
@php
    $formOrigin = old('_form', '');
    $threadErrors = $errors->getBag('createThread');
    $replyErrors = $errors->getBag('replyThread');
    $selectedModalCategory = $formOrigin === 'create_thread'
        ? old('category', $activeCategorySlug !== '' ? $activeCategorySlug : 'general-updates')
        : ($activeCategorySlug !== '' ? $activeCategorySlug : 'general-updates');
    $subscribeChecked = $formOrigin === 'create_thread' ? (bool) old('subscribe') : true;
@endphp
<div class="vt-page-header">
    <div>
        <h1 class="fw-bold mb-0">Forum Diskusi</h1>
        <p class="vt-page-subtitle">Ruang koordinasi remediasi, verifikasi patch, dan eskalasi SLA antar peran.</p>
    </div>
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#createThreadModal">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Buat Topik Baru</span>
    </button>
</div>

<div class="row g-4">
    <div class="col-lg-4 col-xl-3">
        <div class="card vt-card vt-sticky">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Kategori Subforum</h2>
            </div>
            <nav aria-label="Kategori subforum" class="card-body p-2 vt-subforum-nav">
                @php $isAllActive = ($activeCategorySlug === '' && $activeThread === null); @endphp
                <a href="{{ route('forum.index') }}"
                   class="vt-subforum-link {{ $isAllActive ? 'active' : '' }}"
                   @if ($isAllActive) aria-current="page" @endif>
                    <div class="d-flex align-items-start gap-2 min-w-0">
                        <i class="bi bi-collection vt-subforum-icon" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <span class="vt-subforum-name">Semua Kategori</span>
                            <span class="vt-subforum-desc">Ringkasan seluruh topik lintas subforum.</span>
                        </div>
                    </div>
                    <span class="vt-subforum-count">{{ (int) $counts['all'] }}</span>
                </a>

                @foreach ($categories as $slug => $cat)
                    @php $isCatActive = ($activeCategorySlug === $slug); @endphp
                    <a href="{{ route('forum.index', ['category' => $slug]) }}"
                       class="vt-subforum-link {{ $isCatActive ? 'active' : '' }}"
                       @if ($isCatActive && $activeThread === null) aria-current="page" @endif>
                        <div class="d-flex align-items-start gap-2 min-w-0">
                            <i class="bi {{ $cat['icon'] }} vt-subforum-icon" aria-hidden="true"></i>
                            <div class="min-w-0">
                                <span class="vt-subforum-name">{{ $cat['name'] }}</span>
                                <span class="vt-subforum-desc">{{ $cat['description'] }}</span>
                            </div>
                        </div>
                        <span class="vt-subforum-count">{{ (int) ($counts[$slug] ?? 0) }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    <div class="col-lg-8 col-xl-9">
        @if ($activeThread !== null)
            @php
                $starter = $activeThread->user;
                $starterName = $starter?->name ?? 'Pengguna Internal';
                $starterEmail = $starter?->email ?? '-';
                $starterRole = $starter?->role ?? 'developer';
                $catName = $activeCategory['name'] ?? 'General Updates';
            @endphp
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <nav aria-label="Jejak navigasi forum">
                    <ol class="vt-breadcrumb">
                        <li><a href="{{ route('forum.index') }}">Forum Diskusi</a></li>
                        <li aria-hidden="true">/</li>
                        <li><a href="{{ route('forum.index', ['category' => $activeCategorySlug]) }}">{{ $catName }}</a></li>
                        <li aria-hidden="true">/</li>
                        <li aria-current="page">Topik #{{ $activeThread->id }}</li>
                    </ol>
                </nav>
                <a href="{{ route('forum.index', ['category' => $activeCategorySlug]) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Kembali ke Subforum</span>
                </a>
            </div>

            <article class="card vt-card mb-4">
                <div class="card-header vt-card-header">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                        <div>
                            <div class="mb-2">
                                {{ \App\Support\UiHelper::forumCategoryBadge($activeCategorySlug, $catName) }}
                            </div>
                            <h2 class="vt-forum-subject">{{ $activeThread->subject }}</h2>
                        </div>

                        <form method="post" action="{{ route('forum.subscribe.toggle', $activeThread->id) }}" class="m-0">
                            @csrf
                            <button type="submit"
                                    class="btn btn-sm vt-subscribe-btn {{ $isSubscribed ? 'is-subscribed' : '' }}"
                                    aria-pressed="{{ $isSubscribed ? 'true' : 'false' }}">
                                <i class="bi {{ $isSubscribed ? 'bi-bell-fill' : 'bi-bell' }}" aria-hidden="true"></i>
                                <span>{{ $isSubscribed ? 'Mengikuti Topik' : 'Ikuti Topik' }}</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card-body">
                    @if ($isSubscribed)
                        <div class="vt-subscribe-banner is-active mb-3" role="status">
                            <i class="bi bi-bell-fill" aria-hidden="true"></i>
                            <span><strong>Notifikasi topik aktif:</strong> Anda mengikuti diskusi ini dan akan menerima penanda pembaruan saat ada balasan baru.</span>
                        </div>
                    @else
                        <div class="vt-subscribe-banner mb-3" role="status">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <span>Klik <strong>Ikuti Topik</strong> untuk mengaktifkan indikator pembaruan pada diskusi ini.</span>
                        </div>
                    @endif

                    <div class="vt-forum-header">
                        <div class="d-flex align-items-start gap-3">
                            <span class="vt-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($starterName, 0, 1)) }}</span>
                            <div>
                                <div class="vt-forum-author">
                                    <span class="vt-forum-author-name">{{ $starterName }}</span>
                                    {{ \App\Support\UiHelper::roleBadge($starterRole) }}
                                    <span class="vt-forum-email">{{ $starterEmail }}</span>
                                </div>
                                <div class="small text-secondary mt-1">Pembuka topik</div>
                            </div>
                        </div>
                        <time class="vt-forum-time vt-mono" datetime="{{ $activeThread->created_at?->format('Y-m-d H:i:s') }}">
                            {{ \App\Support\UiHelper::fmtForumTime($activeThread->created_at) }}
                        </time>
                    </div>

                    <div class="vt-forum-body">{!! nl2br(e($activeThread->message)) !!}</div>
                </div>
            </article>

            <section aria-labelledby="repliesHeading" class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 class="h6 fw-bold mb-0" id="repliesHeading">Daftar Balasan ({{ $replies->count() }})</h3>
                </div>

                @if ($replies->isEmpty())
                    <div class="card vt-card">
                        <div class="card-body vt-empty-state">
                            <div class="vt-empty-icon"><i class="bi bi-chat-square-dots" aria-hidden="true"></i></div>
                            <div class="fw-semibold text-body mb-1">Belum ada balasan pada topik ini</div>
                            <p class="small mb-0">Tulis tanggapan pertama melalui formulir balasan di bawah.</p>
                        </div>
                    </div>
                @else
                    <div class="vt-reply-list">
                        @foreach ($replies as $reply)
                            @php
                                $rAuthor = $reply->user;
                                $rName = $rAuthor?->name ?? 'Pengguna Internal';
                                $rEmail = $rAuthor?->email ?? '-';
                                $rRole = $rAuthor?->role ?? 'developer';
                            @endphp
                            <article class="vt-reply-card">
                                <div class="vt-forum-header">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="vt-avatar vt-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($rName, 0, 1)) }}</span>
                                        <div class="vt-forum-author">
                                            <span class="vt-forum-author-name">{{ $rName }}</span>
                                            {{ \App\Support\UiHelper::roleBadge($rRole) }}
                                            <span class="vt-forum-email">{{ $rEmail }}</span>
                                        </div>
                                    </div>
                                    <time class="vt-forum-time vt-mono" datetime="{{ $reply->created_at?->format('Y-m-d H:i:s') }}">
                                        {{ \App\Support\UiHelper::fmtForumTime($reply->created_at) }}
                                    </time>
                                </div>
                                <div class="vt-forum-body">{!! nl2br(e($reply->message)) !!}</div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="replyFormHeading">
                <div class="card vt-card">
                    <div class="card-header vt-card-header">
                        <h3 class="vt-card-title" id="replyFormHeading">Kirim Balasan</h3>
                    </div>
                    <div class="card-body">
                        <form method="post" action="{{ route('forum.replies.store', $activeThread->id) }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="replyMessage" class="form-label small fw-semibold">Isi Pesan Balasan <span class="text-danger">*</span></label>
                                <textarea id="replyMessage"
                                          name="message"
                                          rows="4"
                                          maxlength="3000"
                                          class="form-control {{ $replyErrors->has('message') ? 'is-invalid' : '' }}"
                                          placeholder="Tulis pembaruan hasil verifikasi, kendala perbaikan, atau tindak lanjut..."
                                          required>{{ $formOrigin === 'reply_thread' ? old('message', '') : '' }}</textarea>
                                @if ($replyErrors->has('message'))
                                    <div class="invalid-feedback d-block">{{ $replyErrors->first('message') }}</div>
                                @endif
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-reply" aria-hidden="true"></i>
                                    <span>Kirim Balasan</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        @else
            <div class="card vt-card mb-3">
                <div class="card-header vt-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="vt-card-title">{{ $activeCategory ? $activeCategory['name'] : 'Semua Topik Diskusi' }}</h2>
                        <p class="vt-card-subtitle">{{ $activeCategory ? $activeCategory['description'] : 'Menampilkan topik terbaru dari seluruh kategori subforum.' }}</p>
                    </div>
                    <span class="badge st-open">{{ $threads->count() }} topik</span>
                </div>
            </div>

            @if ($threads->isEmpty())
                <div class="card vt-card">
                    <div class="card-body vt-empty-state">
                        <div class="vt-empty-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></div>
                        <h3 class="h6 fw-semibold text-body mb-1">Belum ada topik pada kategori ini</h3>
                        <p class="small mb-3">Mulai diskusi baru untuk mengoordinasikan perbaikan atau eskalasi tiket.</p>
                        <button type="button"
                                class="btn btn-sm btn-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#createThreadModal">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>Buat Topik Pertama</span>
                        </button>
                    </div>
                </div>
            @else
                <div class="vt-thread-list">
                    @foreach ($threads as $t)
                        @php
                            $author = $t->user;
                            $authorName = $author?->name ?? 'Pengguna Internal';
                            $authorEmail = $author?->email ?? '-';
                            $authorRole = $author?->role ?? 'developer';
                            $catSlug = (string) ($t->category ?? 'general-updates');
                            $catInfo = $categories[$catSlug] ?? $categories['general-updates'];
                            $userFollows = $t->subscriptions->contains('user_id', $user->id);
                            $excerpt = mb_strimwidth((string) $t->message, 0, 175, '...');
                        @endphp
                        <article class="vt-thread-card">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    {{ \App\Support\UiHelper::forumCategoryBadge($catSlug, $catInfo['name']) }}
                                    @if ($userFollows)
                                        <span class="vt-sub-pill" title="Anda mengikuti pembaruan topik ini">
                                            <i class="bi bi-bell-fill" aria-hidden="true"></i>
                                            <span>Mengikuti</span>
                                        </span>
                                    @endif
                                </div>
                                <time class="vt-forum-time vt-mono" datetime="{{ $t->updated_at?->format('Y-m-d H:i:s') }}">
                                    Aktif {{ \App\Support\UiHelper::fmtForumTime($t->updated_at) }}
                                </time>
                            </div>

                            <h3 class="vt-thread-title">
                                <a href="{{ route('forum.index', ['thread' => $t->id]) }}">{{ $t->subject }}</a>
                            </h3>

                            <p class="vt-thread-excerpt">{{ $excerpt }}</p>

                            <div class="vt-thread-meta">
                                <div class="vt-forum-author">
                                    <span class="vt-avatar vt-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($authorName, 0, 1)) }}</span>
                                    <span class="vt-forum-author-name">{{ $authorName }}</span>
                                    {{ \App\Support\UiHelper::roleBadge($authorRole) }}
                                    <span class="vt-forum-email">{{ $authorEmail }}</span>
                                </div>
                                <a href="{{ route('forum.index', ['thread' => $t->id]) }}" class="vt-thread-stat text-decoration-none">
                                    <i class="bi bi-chat-square-text" aria-hidden="true"></i>
                                    <span>{{ (int) $t->replies_count }} balasan</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>

<div class="modal fade"
     id="createThreadModal"
     tabindex="-1"
     aria-labelledby="createThreadModalLabel"
     aria-hidden="true"
     data-open-on-load="{{ $threadErrors->any() ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="post" action="{{ route('forum.threads.store') }}" novalidate>
                @csrf
                <input type="hidden" name="return_category" value="{{ $activeCategorySlug }}">

                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="createThreadModalLabel">Buat Topik Diskusi Baru</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup formulir topik baru"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="threadCategory" class="form-label small fw-semibold">Kategori Subforum <span class="text-danger">*</span></label>
                        <select id="threadCategory"
                                name="category"
                                class="form-select {{ $threadErrors->has('category') ? 'is-invalid' : '' }}"
                                required>
                            @foreach ($categories as $slug => $cat)
                                <option value="{{ $slug }}" @selected($selectedModalCategory === $slug)>
                                    {{ $cat['name'] }}
                                </option>
                            @endforeach
                        </select>
                        @if ($threadErrors->has('category'))
                            <div class="invalid-feedback d-block">{{ $threadErrors->first('category') }}</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="threadSubject" class="form-label small fw-semibold">Subjek Topik <span class="text-danger">*</span></label>
                        <input type="text"
                               id="threadSubject"
                               name="subject"
                               maxlength="150"
                               class="form-control {{ $threadErrors->has('subject') ? 'is-invalid' : '' }}"
                               value="{{ $formOrigin === 'create_thread' ? old('subject', '') : '' }}"
                               placeholder="Contoh: Koordinasi verifikasi patch VT-0002 di staging"
                               required>
                        @if ($threadErrors->has('subject'))
                            <div class="invalid-feedback d-block">{{ $threadErrors->first('subject') }}</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="threadMessage" class="form-label small fw-semibold">Pesan Pembuka <span class="text-danger">*</span></label>
                        <textarea id="threadMessage"
                                  name="message"
                                  rows="4"
                                  maxlength="3000"
                                  class="form-control {{ $threadErrors->has('message') ? 'is-invalid' : '' }}"
                                  placeholder="Jelaskan konteks teknis, tautan PR terkait, atau keputusan yang dibutuhkan..."
                                  required>{{ $formOrigin === 'create_thread' ? old('message', '') : '' }}</textarea>
                        @if ($threadErrors->has('message'))
                            <div class="invalid-feedback d-block">{{ $threadErrors->first('message') }}</div>
                        @endif
                    </div>

                    <div class="form-check">
                        <input class="form-check-input"
                               type="checkbox"
                               id="threadSubscribe"
                               name="subscribe"
                               value="1"
                               @checked($subscribeChecked)>
                        <label class="form-check-label small" for="threadSubscribe">
                            Ikuti topik ini (aktifkan indikator lonceng saat ada balasan baru)
                        </label>
                    </div>
                </div>

                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-send" aria-hidden="true"></i>
                        <span>Publikasikan Topik</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
