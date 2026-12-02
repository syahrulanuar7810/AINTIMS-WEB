@extends('layouts.app')

@section('title', 'Supervisor / Trainer Dashboard — Access Level 03')
@section('program_code', 'HG15')

@php
    $requestedTab = request()->query('tab');
    $pendingTeeInList = ($teeEvaluationsList ?? collect())->filter(function($eval) {
        $st = strtoupper(trim((string)($eval->status ?? '')));
        return !in_array($st, ['EVALUATED', 'VERIFIED BY TND']);
    })->count();

    $initialTab = 'tab-roster';
    if ($requestedTab === 'tab-tee' || $requestedTab === 'tee') {
        if ($pendingTeeInList > 0 || ($pendingTeeCount ?? 0) > 0) {
            $initialTab = 'tab-tee';
        } else {
            $initialTab = 'tab-roster';
        }
    } elseif ($requestedTab && in_array($requestedTab, ['tab-roster', 'tab-ojt', 'tab-quiz', 'tab-personal'])) {
        $initialTab = $requestedTab;
    }
@endphp

@section('styles')
    @include('supervisor.partials.styles')
@endsection

@section('content')
<div class="sup-db-wrapper">
    @include('supervisor.partials.user_header')
    @include('supervisor.partials.hub_navigation', ['initialTab' => $initialTab])
</div>

@include('supervisor.partials.modals')
@endsection

@section('scripts')
    @include('supervisor.partials.scripts', ['initialTab' => $initialTab])
@endsection
