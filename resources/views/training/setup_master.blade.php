@extends('layouts.app')

@section('title', 'HG13: Quiz, OJT Criteria & Handout Setup Master')
@section('program_code', 'HG13')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header Card -->
    <div class="card mb-4 shadow-sm border-0" style="background: linear-gradient(135deg, #0a0c12 0%, #1e293b 100%); border-radius: 10px; border-left: 5px solid #ff9f43 !important;">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap" style="gap: 15px;">
            <div>
                <div class="d-flex align-items-center mb-1" style="gap: 10px;">
                    <span class="badge" style="background-color: #ff9f43; color: #000000; font-weight: 800; font-size: 11px; padding: 4px 10px; border-radius: 4px; letter-spacing: 0.5px;">
                        CODE: HG13
                    </span>
                    <span class="text-white-50 small font-weight-bold" style="letter-spacing: 0.5px;">MASTER SETUP MODULE</span>
                </div>
                <h4 class="font-weight-extrabold text-white mb-1" style="letter-spacing: 0.3px;">
                    <i class="bi bi-gear-wide-connected text-warning mr-2"></i>QUIZ-OJT OBSERVATION CRITERIA & TRAINING MATERIAL SETUP
                </h4>
                <p class="text-slate-300 mb-0 small" style="color: #cbd5e1; font-size: 12px;">
                    Search and select an OJT Topic or Training Session below to setup Online Quiz questions, OJT Observation Criteria, and Training Handouts.
                </p>
            </div>
            <div class="d-flex align-items-center" style="gap: 10px;">
                <a href="{{ route('training.topics.index') }}" class="btn btn-outline-light btn-sm font-weight-bold px-3" style="border-radius: 6px; font-size: 11.5px;">
                    <i class="bi bi-journal-text mr-1"></i> Open HG03 Topic Master
                </a>
            </div>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 8px; background: #ffffff;">
        <div class="card-body p-3">
            <form action="{{ route('training.setup.master') }}" method="GET" class="row align-items-center" style="gap: 10px 0;">
                <div class="col-md-6 col-lg-7">
                    <div class="position-relative">
                        <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm pr-4 pl-3"
                               style="height: 36px; border-color: #94a3b8; border-radius: 6px; font-size: 12px; font-weight: 600;"
                               placeholder="Search by Topic Title, Topic No (TOPIC-...), OJT CODE NO. (OJT-...), or Department...">
                        <i class="bi bi-search text-muted position-absolute" style="right: 12px; top: 10px; pointer-events: none;"></i>
                    </div>
                </div>

                <div class="col-md-4 col-lg-3">
                    <select name="filter" onchange="this.form.submit()" class="form-control form-control-sm font-weight-bold" style="height: 36px; border-color: #94a3b8; border-radius: 6px; font-size: 12px;">
                        <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Filter: All Topics ({{ $topics->count() }})</option>
                        <option value="ojt" {{ $filter === 'ojt' ? 'selected' : '' }}>Filter: OJT Observation Topics</option>
                        <option value="configured" {{ $filter === 'configured' ? 'selected' : '' }}>Filter: Configured Setup</option>
                        <option value="pending" {{ $filter === 'pending' ? 'selected' : '' }}>Filter: Pending Setup</option>
                    </select>
                </div>

                <div class="col-md-2 col-lg-2 text-right">
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold w-100" style="height: 36px; border-radius: 6px; background-color: #004085; border-color: #004085;">
                        <i class="bi bi-filter mr-1"></i> Apply Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Topics Grid -->
    <div class="row">
        @forelse($topics as $t)
            <div class="col-md-6 col-lg-6 mb-3">
                <div class="card h-100 border-0 shadow-sm topic-card" style="border-radius: 8px; border-left: 4px solid #004085 !important; transition: all 0.2s ease;">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2" style="gap: 10px;">
                                <div>
                                    <span class="badge badge-primary font-monospace font-weight-extrabold mr-1" style="font-size: 10.5px; padding: 3px 8px; background-color: #004085;">
                                        {{ $t->topic_no }}
                                    </span>
                                    @if($t->ojt_code)
                                        <span class="badge font-monospace font-weight-extrabold" style="font-size: 10.5px; padding: 3px 8px; background-color: #ff9f43; color: #000000;">
                                            {{ $t->ojt_code }}
                                        </span>
                                    @endif
                                </div>
                                @if($t->is_fully_configured)
                                    <span class="badge badge-success font-weight-bold" style="font-size: 9.5px; padding: 2px 7px;">
                                        <i class="bi bi-check-circle-fill mr-1"></i> CONFIG CONFIGURED
                                    </span>
                                @else
                                    <span class="badge badge-secondary font-weight-bold" style="font-size: 9.5px; padding: 2px 7px; background-color: #94a3b8;">
                                        <i class="bi bi-clock-history mr-1"></i> PENDING SETUP
                                    </span>
                                @endif
                            </div>

                            <h6 class="font-weight-extrabold text-slate-900 text-uppercase mb-2" style="font-size: 13px; line-height: 1.4; color: #0f172a;">
                                {{ $t->topic_title }}
                            </h6>

                            <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 6px; font-size: 11px;">
                                <span class="badge" style="background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-weight: 700;">
                                    Dept: {{ $t->department ?? 'N/A' }}
                                </span>
                                @if(!empty($t->ojt_code) || strcasecmp((string)($t->eva_ojob ?? ''), '1') === 0)
                                    <span class="badge" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fcd34d; font-weight: 700;">
                                        <i class="bi bi-patch-check-fill mr-1"></i> OJT OBSERVATION ENABLED
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Statistics Badges & Setup Action -->
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center flex-wrap" style="border-color: #e2e8f0 !important; gap: 8px;">
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <span class="badge {{ $t->quiz_count > 0 ? 'badge-success' : 'badge-light' }} font-weight-bold" style="font-size: 10px; padding: 3px 6px;">
                                    <i class="bi bi-question-circle-fill mr-1"></i> Quiz: {{ $t->quiz_count }} Qs
                                </span>
                                <span class="badge {{ $t->handouts_count > 0 ? 'badge-info' : 'badge-light' }} font-weight-bold" style="font-size: 10px; padding: 3px 6px;">
                                    <i class="bi bi-file-earmark-pdf-fill mr-1"></i> Handouts: {{ $t->handouts_count }}
                                </span>
                                <span class="badge {{ $t->checklist_count > 0 ? 'badge-warning' : 'badge-light' }} font-weight-bold" style="font-size: 10px; padding: 3px 6px;">
                                    <i class="bi bi-card-checklist mr-1"></i> OJT Criteria: {{ $t->checklist_count }}
                                </span>
                            </div>

                            <a href="{{ route('training.setup', ['trs' => $t->topic_no, 'ref' => 'hg13']) }}" class="btn btn-sm btn-primary font-weight-bold px-3 ml-auto" style="background-color: #004085; border-color: #004085; font-size: 11px; border-radius: 5px;">
                                <i class="bi bi-gear-fill mr-1"></i> SELECT & SETUP (HG13)
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 py-5 text-center">
                <div class="p-5 bg-white rounded shadow-sm">
                    <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                    <h5 class="font-weight-bold text-slate-800 mt-3 mb-1">No Matching OJT Topics Found</h5>
                    <p class="text-muted small">Try searching with a different Topic Title, OJT CODE NO., or clear the filter.</p>
                    <a href="{{ route('training.setup.master') }}" class="btn btn-outline-secondary btn-sm font-weight-bold px-4 mt-2">
                        Reset Filters
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Free Scroll Directory Footer -->
    <div class="d-flex justify-content-between align-items-center mt-3 mb-4 p-3 bg-light rounded border border-secondary" style="height: 50px;">
        <span class="text-secondary font-weight-bold" style="font-size: 11.5px;">
            <i class="bi bi-card-checklist mr-1 text-primary"></i> Free Scroll Training Catalog
        </span>
        <span class="badge badge-primary px-3 py-1 font-monospace" style="font-size: 11.5px; font-weight: 800;">
            TOTAL: {{ count($topics) }} TOPICS
        </span>
    </div>
</div>

<style>
    .topic-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08) !important;
    }
</style>
@endsection
