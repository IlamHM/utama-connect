@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>{{ __('Dashboard Overview') }}</h2>
                @if (session('status'))
                    <div class="alert alert-success m-0 py-2" role="alert">
                        {{ session('status') }}
                    </div>
                @endif
            </div>

            <h4 class="mb-3 text-secondary">{{ __('Content Metrics') }}</h4>
            <div class="row mb-4">
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card h-100 border-start border-primary border-4 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted uppercase font-weight-bold">{{ __('Total Feeds') }}</h6>
                            <h2 class="card-title mb-0 font-weight-bold">{{ $totalFeeds ?? 0 }}</h2>
                            <small class="text-muted">{{ __('Feeds posted') }}</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card h-100 border-start border-info border-4 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted uppercase font-weight-bold">{{ __('Total Forums') }}</h6>
                            <h2 class="card-title mb-0 font-weight-bold">{{ $totalForums ?? 0 }}</h2>
                            <small class="text-muted">{{ __('Forums posted') }}</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card h-100 border-start border-secondary border-4 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted uppercase font-weight-bold">{{ __('Sentiment Tags') }}</h6>
                            <h2 class="card-title mb-0 font-weight-bold">{{ $totalSentimentTags ?? 0 }}</h2>
                            <small class="text-muted">{{ __('Added to content') }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <h4 class="mb-3 text-secondary">{{ __('Sentiment Analysis') }}</h4>
            <div class="row mb-4">
                <div class="col-lg-4">
                    <div class="card h-80 shadow-sm mb-3">
                        <div class="card-body d-flex align-items-center justify-content-center" style="position: relative; max-height: 255px;">
                            <canvas id="sentimentChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card h-80 shadow-sm mb-3">
                        <div class="card-body" style="position: relative; max-height: 255px;">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-12">
                    <div class="row h-100 mt-2">
                        <div class="col-md-4 mb-3">
                            <div class="card border-start border-success border-4 shadow-sm bg-success-subtle">
                                <div class="card-body text-success-emphasis d-flex justify-content-between align-items-center">
                                    <h6 class="card-subtitle m-0 font-weight-bold">{{ __('Positive Sentiment') }}</h6>
                                    <h2 class="card-title mb-0 font-weight-bold">{{ $sentimentPositive ?? 0 }}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-start border-warning border-4 shadow-sm bg-warning-subtle">
                                <div class="card-body text-warning-emphasis d-flex justify-content-between align-items-center">
                                    <h6 class="card-subtitle m-0 font-weight-bold">{{ __('Neutral Sentiment') }}</h6>
                                    <h2 class="card-title mb-0 font-weight-bold">{{ $sentimentNeutral ?? 0 }}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-start border-danger border-4 shadow-sm bg-danger-subtle">
                                <div class="card-body text-danger-emphasis d-flex justify-content-between align-items-center">
                                    <h6 class="card-subtitle m-0 font-weight-bold">{{ __('Negative Sentiment') }}</h6>
                                    <h2 class="card-title mb-0 font-weight-bold">{{ $sentimentNegative ?? 0 }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Top Tags (hasil NLP) --}}
            <h4 class="mb-3 text-secondary">{{ __('Top Tags (Hasil NLP)') }}</h4>
            <div class="row mb-4">
                <div class="col-lg-6 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body" style="position: relative; height: 300px;">
                            <canvas id="tagsChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-3 text-muted font-weight-bold">Tag Paling Sering Muncul</h6>
                            @if (empty($topTags))
                                <p class="text-muted mb-0">Belum ada tags dari analisis NLP.</p>
                            @else
                                @foreach ($topTags as $tag => $count)
                                    <span class="badge rounded-pill text-bg-primary me-1 mb-1" style="font-size: 0.9rem;">
                                        {{ $tag }} <span class="ms-1 opacity-75">{{ $count }}</span>
                                    </span>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Konten terbaru + komentar negatif (pintasan moderasi) --}}
            <h4 class="mb-3 text-secondary">{{ __('Konten Terbaru & Komentar Negatif') }}</h4>
            <div class="row mb-4">
                <div class="col-lg-7 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-3 text-muted font-weight-bold">Konten Terbaru</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead>
                                        <tr><th>Judul</th><th>Tipe</th><th>Sentiment</th><th>Penulis</th></tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($recentContents ?? [] as $item)
                                        <tr>
                                            <td class="text-truncate" style="max-width: 220px;">{{ $item->title }}</td>
                                            <td><span class="badge text-bg-light text-uppercase">{{ $item->content_type }}</span></td>
                                            <td>
                                                @if (strtolower($item->sentiment ?? '') === 'positive')
                                                    <span class="badge text-bg-success">positive</span>
                                                @elseif (strtolower($item->sentiment ?? '') === 'negative')
                                                    <span class="badge text-bg-danger">negative</span>
                                                @elseif (strtolower($item->sentiment ?? '') === 'neutral')
                                                    <span class="badge text-bg-warning text-dark">neutral</span>
                                                @else
                                                    <span class="badge text-bg-light">-</span>
                                                @endif
                                            </td>
                                            <td class="text-nowrap text-muted">{{ $item->user?->name ?? '-' }}</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">Belum ada konten.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="card-subtitle m-0 text-muted font-weight-bold">Komentar Negatif Terbaru</h6>
                                @role('Admin')
                                <a href="{{ route('moderation.index') }}" class="btn btn-sm btn-outline-danger">Moderasi</a>
                                @endrole
                            </div>
                            @if (($negativeComments ?? collect())->isEmpty())
                                <p class="text-muted mb-0">Tidak ada komentar negatif. 🎉</p>
                            @else
                                @foreach ($negativeComments as $comment)
                                    <div class="border-bottom pb-2 mb-2">
                                        <div class="d-flex justify-content-between">
                                            <small class="fw-semibold">{{ $comment->user?->name ?? '-' }}</small>
                                            <small class="text-muted">{{ $comment->created_at?->format('d M H:i') }}</small>
                                        </div>
                                        <div class="small text-muted">di "{{ $comment->content?->title ?? '-' }}"</div>
                                        <div class="small">{{ Str::limit(strip_tags($comment->comment), 100) }}</div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <h4 class="mb-3 text-secondary">{{ __('User Activity') }}</h4>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted font-weight-bold">{{ __('Total Users') }}</h6>
                                    <h2 class="card-title mb-0 font-weight-bold">{{ $totalUsers ?? 0 }}</h2>
                                </div>
                                <span class="fs-1 text-muted">👥</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted font-weight-bold">{{ __('Active Users') }}</h6>
                                    <h2 class="card-title mb-0 text-success font-weight-bold">{{ $activeUsers ?? 0 }}</h2>
                                </div>
                                <span class="fs-1 text-success">🟢</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted font-weight-bold">{{ __('Users Logged In') }}</h6>
                                    <h2 class="card-title mb-0 text-info font-weight-bold">{{ $loggedInUsers ?? 0 }}</h2>
                                </div>
                                <span class="fs-1 text-info">🔑</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const COLORS = { positive: '#198754', neutral: '#ffc107', negative: '#dc3545' };

        // ---- Doughnut: distribusi sentimen ----
        const ctxDonut = document.getElementById('sentimentChart')?.getContext('2d');
        if (ctxDonut) {
            new Chart(ctxDonut, {
                type: 'doughnut',
                data: {
                    labels: ['Positive', 'Neutral', 'Negative'],
                    datasets: [{
                        data: [
                            {{ $sentimentPositive ?? 0 }},
                            {{ $sentimentNeutral ?? 0 }},
                            {{ $sentimentNegative ?? 0 }}
                        ],
                        backgroundColor: [COLORS.positive, COLORS.neutral, COLORS.negative],
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'Distribusi Sentimen Konten' },
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        // ---- Line: tren konten & sentimen 30 hari ----
        const trend = @json($trend ?? []);
        const ctxTrend = document.getElementById('trendChart')?.getContext('2d');
        if (ctxTrend && Object.keys(trend).length > 0) {
            const labels = Object.keys(trend);
            new Chart(ctxTrend, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Positive', data: labels.map(d => trend[d].positive), borderColor: COLORS.positive, backgroundColor: COLORS.positive + '33', fill: true, tension: 0.3 },
                        { label: 'Neutral',  data: labels.map(d => trend[d].neutral),  borderColor: COLORS.neutral,  backgroundColor: COLORS.neutral + '33',  fill: true, tension: 0.3 },
                        { label: 'Negative', data: labels.map(d => trend[d].negative), borderColor: COLORS.negative, backgroundColor: COLORS.negative + '33', fill: true, tension: 0.3 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'Tren Sentimen Konten (30 Hari Terakhir)' },
                        legend: { position: 'bottom' }
                    },
                    scales: {
                        x: { ticks: { maxTicksLimit: 10 } },
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }

        // ---- Bar: top-10 tags hasil NLP ----
        const topTags = @json($topTags ?? []);
        const ctxTags = document.getElementById('tagsChart')?.getContext('2d');
        if (ctxTags && Object.keys(topTags).length > 0) {
            new Chart(ctxTags, {
                type: 'bar',
                data: {
                    labels: Object.keys(topTags),
                    datasets: [{
                        label: 'Jumlah kemunculan',
                        data: Object.values(topTags),
                        backgroundColor: '#4F46E5CC',
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'Top 10 Tag (Hasil NLP)' },
                        legend: { display: false }
                    },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }
    });
</script>
@endsection