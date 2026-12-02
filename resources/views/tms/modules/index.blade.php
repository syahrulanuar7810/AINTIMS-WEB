@extends('layouts.app')

@section('title', 'TMS: Training Module Catalogue')

@section('content')
<style>
    body {
        background: #f3f4f6 !important;
        color: #0f172a !important;
    }
    .sap-container {
        margin-bottom: 30px;
    }
    .module-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(15,23,42,0.05);
        transition: border-color 0.2s, box-shadow 0.2s;
        margin-bottom: 12px;
    }
    .module-card:hover {
        border-color: #94a3b8;
        box-shadow: 0 4px 12px rgba(15,23,42,0.08);
    }
    .status-badge {
        font-size: 0.65rem;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 20px;
    }
    .status-active { background: #dcfce7; color: #15803d; }
    .status-inactive { background: #fee2e2; color: #dc2626; }
    .type-badge {
        font-size: 0.65rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 4px;
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
    }
</style>

<div class="row justify-content-center">
    <div class="col-md-11">
        @include('layouts.user_profile_panel', [
            'code' => 'TM01',
            'title' => 'TRAINING MODULE CATALOGUE',
            'buttons' => '
                <button type="button" class="sap-btn sap-btn-primary" data-toggle="modal" data-target="#createModal">
                    <i class="bi bi-plus-circle"></i> Create Module
                </button>
                <a href="' . route('tms.compliance') . '" class="sap-btn"><i class="bi bi-speedometer2"></i> Compliance Dashboard</a>
                <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
            '
        ])

        {{-- Makluman Berjaya / Ralat --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill mr-2"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill mr-2"></i> Please correct the errors in the form below.
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            </div>
        @endif

        {{-- Grid Utama --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-collection-play-fill mr-2"></i> Available Modules ({{ $modules->count() }})
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" style="font-size: 0.85rem;">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 120px;">Code</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Sub Type</th>
                                <th class="text-center">Passing %</th>
                                <th class="text-center">TEE Required</th>
                                <th class="text-center">Status</th>
                                <th class="text-right" style="width: 180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($modules as $m)
                                <tr>
                                    <td class="font-weight-bold text-dark">{{ $m->code }}</td>
                                    <td class="font-weight-bold text-primary">{{ $m->title }}</td>
                                    <td>{{ $m->category }}</td>
                                    <td>
                                        <span class="type-badge">{{ $m->sub_type_label }}</span>
                                    </td>
                                    <td class="text-center font-weight-bold">{{ $m->passing_score }}%</td>
                                    <td class="text-center">
                                        @if($m->tee_required)
                                            <span class="text-success"><i class="bi bi-check-circle-fill"></i> Yes</span>
                                        @else
                                            <span class="text-muted"><i class="bi bi-dash-circle"></i> No</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="status-badge {{ $m->is_active ? 'status-active' : 'status-inactive' }}">
                                            {{ $m->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                    onclick="editModule({{ json_encode($m) }})">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <form action="{{ route('tms.modules.toggle_active', $m->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-power"></i> Toggle
                                                </button>
                                            </form>
                                            <form action="{{ route('tms.modules.destroy', $m->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this module?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-archive-fill h1 d-block mb-3"></i>
                                        No training modules found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- ══ MODAL CIPTA ══ --}}
<div class="modal fade" id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('tms.modules.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="createModalLabel"><i class="bi bi-plus-circle mr-2"></i> Create Training Module</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body px-4">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Module Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. GMP-01" required value="{{ old('code') }}">
                        @error('code') <small class="text-danger font-weight-bold">{{ $message }}</small> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Module Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Basic GMP & Personal Hygiene" required value="{{ old('title') }}">
                        @error('title') <small class="text-danger font-weight-bold">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-control" required>
                            <option value="INTERNAL">INTERNAL (In-house)</option>
                            <option value="EXTERNAL">EXTERNAL (Third party)</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Sub Type <span class="text-danger">*</span></label>
                        <select name="sub_type" class="form-control" required>
                            <option value="TECHNICAL_OJT">Technical On-the-Job Training (OJT)</option>
                            <option value="COMPULSORY_GMP">Compulsory GMP Training</option>
                            <option value="EXTERNAL_THIRD_PARTY">External Third-Party Course</option>
                            <option value="EXTERNAL_GENERAL">External General Course</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-bold small">Passing Score (%) <span class="text-danger">*</span></label>
                        <input type="number" name="passing_score" class="form-control" min="0" max="100" required value="{{ old('passing_score', 80) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-bold small">Max Re-sits allowed <span class="text-danger">*</span></label>
                        <input type="number" name="max_resits" class="form-control" min="1" required value="{{ old('max_resits', 2) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-bold small">Re-sit Window (Days) <span class="text-danger">*</span></label>
                        <input type="number" name="resit_window_days" class="form-control" min="1" required value="{{ old('resit_window_days', 7) }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">TEE Required? <span class="text-danger">*</span></label>
                        <select name="tee_required" class="form-control" required>
                            <option value="1">Yes (Require 6-month evaluation)</option>
                            <option value="0">No (Attendance & assessment only)</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">TEE Due Days (Post-completion) <span class="text-danger">*</span></label>
                        <input type="number" name="tee_due_days" class="form-control" min="1" required value="{{ old('tee_due_days', 60) }}">
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold small">Description / Objective</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Objective, outline or details of this module...">{{ old('description') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Module</button>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL SUNTING ══ --}}
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="editForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold" id="editModalLabel"><i class="bi bi-pencil mr-2"></i> Edit Training Module</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body px-4">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Module Code</label>
                        <input type="text" id="edit_code" class="form-control bg-light" readonly>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Module Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Category <span class="text-danger">*</span></label>
                        <select name="category" id="edit_category" class="form-control" required>
                            <option value="INTERNAL">INTERNAL (In-house)</option>
                            <option value="EXTERNAL">EXTERNAL (Third party)</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">Sub Type <span class="text-danger">*</span></label>
                        <select name="sub_type" id="edit_sub_type" class="form-control" required>
                            <option value="TECHNICAL_OJT">Technical On-the-Job Training (OJT)</option>
                            <option value="COMPULSORY_GMP">Compulsory GMP Training</option>
                            <option value="EXTERNAL_THIRD_PARTY">External Third-Party Course</option>
                            <option value="EXTERNAL_GENERAL">External General Course</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-bold small">Passing Score (%) <span class="text-danger">*</span></label>
                        <input type="number" name="passing_score" id="edit_passing_score" class="form-control" min="0" max="100" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-bold small">Max Re-sits allowed <span class="text-danger">*</span></label>
                        <input type="number" name="max_resits" id="edit_max_resits" class="form-control" min="1" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-bold small">Re-sit Window (Days) <span class="text-danger">*</span></label>
                        <input type="number" name="resit_window_days" id="edit_resit_window_days" class="form-control" min="1" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">TEE Required? <span class="text-danger">*</span></label>
                        <select name="tee_required" id="edit_tee_required" class="form-control" required>
                            <option value="1">Yes (Require 6-month evaluation)</option>
                            <option value="0">No (Attendance & assessment only)</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-bold small">TEE Due Days (Post-completion) <span class="text-danger">*</span></label>
                        <input type="number" name="tee_due_days" id="edit_tee_due_days" class="form-control" min="1" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold small">Description / Objective</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-info text-white"><i class="bi bi-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function editModule(module) {
    $('#editForm').attr('action', '/tms/modules/' + module.id);
    $('#edit_code').val(module.code);
    $('#edit_title').val(module.title);
    $('#edit_category').val(module.category);
    $('#edit_sub_type').val(module.sub_type);
    $('#edit_passing_score').val(module.passing_score);
    $('#edit_max_resits').val(module.max_resits);
    $('#edit_resit_window_days').val(module.resit_window_days);
    $('#edit_tee_required').val(module.tee_required ? "1" : "0");
    $('#edit_tee_due_days').val(module.tee_due_days);
    $('#edit_description').val(module.description);
    $('#editModal').modal('show');
}
</script>
@endsection
