@extends('layouts.app')

@section('title', 'Enrollment Requirements - School Portal')

@section('content')
@include('tenant.partials.tenant-mock-ui')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar', ['active' => 'enrollment-requirements', 'sidebarClass' => 'sidebar--edu-mock'])

    <div class="main-content">
        @include('tenant.partials.mock-topbar')

        <main class="page-body">
            @if(session('status'))
                <div class="alert success"><span>{{ session('status') }}</span></div>
            @endif
            @if($errors->any())
                <div class="alert error"><span>{{ $errors->first() }}</span></div>
            @endif

            <div class="card" style="margin-bottom: 1rem; padding: 1rem 1.25rem;">
                <h2 style="margin:0 0 0.35rem;">Enrollment Requirements</h2>
                <p style="margin:0; color:var(--muted); font-size:0.9rem;">
                    Configure required documents shown during public enrollment. Keep separate requirement sets for New Applicants and Transferees.
                </p>
            </div>

            <div class="card" style="margin-bottom:1.25rem; padding: 1.25rem;">
                <h3 style="font-size:1rem; margin:0 0 0.75rem;">Add enrollment requirement</h3>
                <form method="post" action="{{ url('/tenant/enrollment-requirements') }}" style="display:grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 12px;">
                    @csrf
                    <div>
                        <label class="text-sm">Requirement label</label>
                        <input type="text" name="label" class="input" maxlength="160" value="{{ old('label') }}" placeholder="e.g. Certified Copy of Grades (COG)" required>
                    </div>
                    <div>
                        <label class="text-sm">Applicant type</label>
                        <select name="applicant_type" class="input" required>
                            <option value="new_applicant" @selected(old('applicant_type') === 'new_applicant')>New Applicant</option>
                            <option value="transferee" @selected(old('applicant_type') === 'transferee')>Transferee</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm">Sort order</label>
                        <input type="number" name="sort_order" class="input" min="0" step="1" value="{{ old('sort_order') }}" placeholder="Auto">
                    </div>
                    <div style="grid-column:1/-1;">
                        <label class="text-sm">Description (optional)</label>
                        <textarea name="description" class="input" rows="2" maxlength="1000" placeholder="Optional instructions for applicants">{{ old('description') }}</textarea>
                    </div>
                    <div>
                        <label class="text-sm">Status</label>
                        <select name="is_active" class="input">
                            <option value="1" selected>Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div style="grid-column:1/-1;">
                        <button type="submit" class="btn primary sm">Add requirement</button>
                    </div>
                </form>
            </div>

            <div style="display:grid; gap:1rem; grid-template-columns:repeat(2,minmax(280px,1fr));">
                <div class="card" style="padding:1rem 1.25rem;">
                    <h3 style="margin:0 0 0.75rem;">New Applicant Requirements</h3>
                    @forelse($newApplicantRequirements as $req)
                        <form method="post" action="{{ url('/tenant/enrollment-requirements/' . $req->id . '/update') }}" style="display:grid; gap:8px; margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid var(--border);">
                            @csrf
                            <input type="text" name="label" class="input" value="{{ $req->label }}" maxlength="160" required>
                            <input type="hidden" name="applicant_type" value="new_applicant">
                            <textarea name="description" class="input" rows="2" maxlength="1000">{{ $req->description }}</textarea>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                <input type="number" name="sort_order" class="input" min="0" step="1" value="{{ (int) ($req->sort_order ?? 0) }}">
                                <select name="is_active" class="input">
                                    <option value="1" @selected((bool) $req->is_active)>Active</option>
                                    <option value="0" @selected(! (bool) $req->is_active)>Inactive</option>
                                </select>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <button type="submit" class="btn primary sm">Save</button>
                                <button type="submit" formaction="{{ url('/tenant/enrollment-requirements/' . $req->id . '/delete') }}" class="btn sm" style="border:1px solid var(--border);" onclick="return confirm('Remove this requirement from enrollment?')">Remove</button>
                            </div>
                        </form>
                    @empty
                        <p class="text-muted">No requirements for new applicants yet.</p>
                    @endforelse
                </div>

                <div class="card" style="padding:1rem 1.25rem;">
                    <h3 style="margin:0 0 0.75rem;">Transferee Requirements</h3>
                    @forelse($transfereeRequirements as $req)
                        <form method="post" action="{{ url('/tenant/enrollment-requirements/' . $req->id . '/update') }}" style="display:grid; gap:8px; margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid var(--border);">
                            @csrf
                            <input type="text" name="label" class="input" value="{{ $req->label }}" maxlength="160" required>
                            <input type="hidden" name="applicant_type" value="transferee">
                            <textarea name="description" class="input" rows="2" maxlength="1000">{{ $req->description }}</textarea>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                <input type="number" name="sort_order" class="input" min="0" step="1" value="{{ (int) ($req->sort_order ?? 0) }}">
                                <select name="is_active" class="input">
                                    <option value="1" @selected((bool) $req->is_active)>Active</option>
                                    <option value="0" @selected(! (bool) $req->is_active)>Inactive</option>
                                </select>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <button type="submit" class="btn primary sm">Save</button>
                                <button type="submit" formaction="{{ url('/tenant/enrollment-requirements/' . $req->id . '/delete') }}" class="btn sm" style="border:1px solid var(--border);" onclick="return confirm('Remove this requirement from enrollment?')">Remove</button>
                            </div>
                        </form>
                    @empty
                        <p class="text-muted">No transferee requirements yet.</p>
                    @endforelse
                </div>
            </div>
        </main>
    </div>
</div>
@endsection
