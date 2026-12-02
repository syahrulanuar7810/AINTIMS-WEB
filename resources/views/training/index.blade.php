@extends('layouts.app')

@section('title', 'HG07 - TRAINING SESSION STATUS / ARRANGEMENT')
@section('program_code', 'HG07')

@section('styles')
    @include('training.status_partials.styles')
@endsection

@section('content')
<div class="sap-container">
    @include('training.status_partials.toolbar')

    <div class="row row-tight ht07-main-row">
        @include('training.status_partials.column_filter')
        @include('training.status_partials.column_form')
        @include('training.status_partials.column_roster')
    </div>
</div>

@include('training.status_partials.modals.qr_modals')
@include('training.status_partials.modals.quiz_builder_modal')
@endsection

@section('scripts')
    @include('training.status_partials.scripts.core')
    @include('training.status_partials.scripts.session_list')
    @include('training.status_partials.scripts.session_details')
    @include('training.status_partials.scripts.roster')
    @include('training.status_partials.scripts.submission')
    @include('training.status_partials.scripts.qr_logic')
@endsection
