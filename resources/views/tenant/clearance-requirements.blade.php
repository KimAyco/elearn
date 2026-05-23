@extends('layouts.app')

@section('content')
<div class="app-shell tenant-ui-mock">
    @include('tenant.partials.sidebar')

    <div class="main-content">
        @include('tenant.partials.topbar-user')

        <main class="page-body" style="padding: 1.5rem;">
            <div style="max-width: 1200px; margin: 0 auto;">
                {{-- Back Button --}}
                <a href="/tenant/clearances" style="display: inline-flex; align-items: center; gap: 0.5rem; color: #64748b; text-decoration: none; margin-bottom: 1rem; font-size: 0.95rem; transition: color 0.2s;">
                    <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to Clearances
                </a>

                {{-- Success Message --}}
                @if(session('status'))
                <div style="background: linear-gradient(135deg, #dcfce7 0%, #f0fdf4 100%); border-left: 4px solid #22c55e; padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                    <svg style="width: 20px; height: 20px; color: #22c55e; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span style="color: #166534; font-weight: 500;">{{ session('status') }}</span>
                </div>
                @endif

                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
                    <div>
                        <h1 style="font-size: 1.75rem; font-weight: 700; color: #0f172a; margin: 0 0 0.25rem 0;">Clearance Requirements</h1>
                        <p style="color: #64748b; font-size: 0.95rem; margin: 0;">Configure what clearances students must complete</p>
                    </div>
                </div>

                {{-- Add New Requirement Form --}}
                <div class="card" style="padding: 1.5rem; margin-bottom: 1.5rem; background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 100%); border-left: 4px solid #0ea5e9;">
                    <h2 style="font-size: 1.125rem; font-weight: 600; margin: 0 0 1rem 0; color: #0f172a;">Add New Requirement</h2>
                    
                    <form method="POST" action="/tenant/clearances/requirements">
                        @csrf
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="label">Requirement Name</label>
                                <input type="text" name="name" class="input" required placeholder="e.g., Tuition Fee Payment">
                            </div>
                            <div>
                                <label class="label">Code (lowercase, no spaces)</label>
                                <input type="text" name="code" class="input" required placeholder="e.g., tuition_payment" pattern="[a-z0-9_]+">
                            </div>
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <label class="label">Description</label>
                            <textarea name="description" class="input" rows="2" placeholder="Brief explanation of this requirement"></textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label class="label">Requirement Type</label>
                                <select name="requirement_type" class="input" required>
                                    <option value="payment">Payment</option>
                                    <option value="document">Document</option>
                                    <option value="approval">Approval</option>
                                    <option value="confirmation">Confirmation</option>
                                </select>
                            </div>
                            <div>
                                <label class="label">Responsible Office</label>
                                <input type="text" name="responsible_office" class="input" placeholder="e.g., Cashier, Library, Clinic">
                            </div>
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 500; color: #475569; margin-bottom: 0.5rem; display: block;">Blocking Rules</label>
                            <div style="display: flex; gap: 1.5rem;">
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                    <input type="checkbox" name="blocks_exam" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                    <span style="color: #475569;">Blocks Exam</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                    <input type="checkbox" name="blocks_laboratory" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                    <span style="color: #475569;">Blocks Laboratory</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                    <input type="checkbox" name="blocks_enrollment" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                    <span style="color: #475569;">Blocks Enrollment</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Add Requirement</button>
                    </form>
                </div>

                {{-- Existing Requirements --}}
                <div class="card" style="overflow: hidden;">
                    <div style="padding: 1.25rem; background: linear-gradient(to right, #f8fafc, #ffffff); border-bottom: 1px solid #e2e8f0;">
                        <h2 style="font-size: 1.125rem; font-weight: 600; margin: 0; color: #0f172a;">Current Requirements</h2>
                    </div>

                    <div style="padding: 1.5rem;">
                        @forelse($requirements as $requirement)
                        <div style="padding: 1.25rem; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 1rem; background: #ffffff;">
                            <div style="display: flex; justify-content: space-between; align-items: start; gap: 1.5rem;">
                                <div style="flex: 1;">
                                    <h3 style="font-size: 1.125rem; font-weight: 600; color: #0f172a; margin: 0 0 0.5rem 0;">{{ $requirement->name }}</h3>
                                    @if($requirement->description)
                                    <p style="color: #64748b; font-size: 0.95rem; margin: 0 0 0.75rem 0;">{{ $requirement->description }}</p>
                                    @endif
                                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                                        <span style="padding: 4px 10px; background: #f1f5f9; color: #475569; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">
                                            {{ $requirement->requirement_type }}
                                        </span>
                                        @if($requirement->responsible_office)
                                        <span style="padding: 4px 10px; background: #f0f9ff; color: #0369a1; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                            📍 {{ $requirement->responsible_office }}
                                        </span>
                                        @endif
                                        @if($requirement->blocks_exam)
                                        <span style="padding: 4px 10px; background: #fef2f2; color: #dc2626; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                            🚫 Blocks Exam
                                        </span>
                                        @endif
                                        @if($requirement->blocks_laboratory)
                                        <span style="padding: 4px 10px; background: #fff7ed; color: #ea580c; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                            🔬 Blocks Lab
                                        </span>
                                        @endif
                                        @if($requirement->blocks_enrollment)
                                        <span style="padding: 4px 10px; background: #fef9c3; color: #ca8a04; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                            📋 Blocks Enrollment
                                        </span>
                                        @endif
                                        <span style="padding: 4px 10px; background: {{ $requirement->is_active ? '#dcfce7' : '#f1f5f9' }}; color: {{ $requirement->is_active ? '#16a34a' : '#64748b' }}; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                            {{ $requirement->is_active ? '✓ Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                                    <button 
                                        onclick="editRequirement({{ $requirement->id }})" 
                                        class="btn btn-sm" 
                                        style="background: var(--accent); color: white; padding: 8px 16px; font-weight: 500; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer; white-space: nowrap;">
                                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Edit
                                    </button>
                                    <button 
                                        onclick="toggleRequirement({{ $requirement->id }}, {{ $requirement->is_active ? 'false' : 'true' }})" 
                                        class="btn btn-sm" 
                                        style="background: {{ $requirement->is_active ? '#64748b' : '#22c55e' }}; color: white; padding: 8px 16px; font-weight: 500; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer; white-space: nowrap;">
                                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            @if($requirement->is_active)
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                            @else
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            @endif
                                        </svg>
                                        {{ $requirement->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                    <button 
                                        onclick="deleteRequirement({{ $requirement->id }}, '{{ addslashes($requirement->name) }}')" 
                                        class="btn btn-sm" 
                                        style="background: #ef4444; color: white; padding: 8px 16px; font-weight: 500; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer; white-space: nowrap;">
                                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div style="text-align: center; padding: 3rem; color: #94a3b8;">
                            <svg style="width: 48px; height: 48px; margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            <div style="font-size: 1rem;">No clearance requirements yet</div>
                            <div style="font-size: 0.875rem; margin-top: 0.5rem;">Add your first requirement using the form above</div>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

{{-- Edit Modal --}}
<div id="edit-requirement-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 12px; padding: 2rem; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto;">
        <h2 style="font-size: 1.5rem; font-weight: 700; margin: 0 0 1.5rem 0; color: #0f172a;">Edit Requirement</h2>
        
        <form id="edit-requirement-form" method="POST">
            @csrf
            <input type="hidden" id="edit-requirement-id" name="requirement_id">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label class="label">Requirement Name</label>
                    <input type="text" id="edit-name" name="name" class="input" required>
                </div>
                <div>
                    <label class="label">Code</label>
                    <input type="text" id="edit-code" name="code" class="input" required pattern="[a-z0-9_]+" readonly style="background: #f1f5f9; cursor: not-allowed;">
                </div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label class="label">Description</label>
                <textarea id="edit-description" name="description" class="input" rows="2"></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label class="label">Requirement Type</label>
                    <select id="edit-type" name="requirement_type" class="input" required>
                        <option value="payment">Payment</option>
                        <option value="document">Document</option>
                        <option value="approval">Approval</option>
                        <option value="confirmation">Confirmation</option>
                    </select>
                </div>
                <div>
                    <label class="label">Responsible Office</label>
                    <input type="text" id="edit-office" name="responsible_office" class="input">
                </div>
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="font-weight: 500; color: #475569; margin-bottom: 0.5rem; display: block;">Blocking Rules</label>
                <div style="display: flex; gap: 1.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="edit-blocks-exam" name="blocks_exam" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                        <span style="color: #475569;">Blocks Exam</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="edit-blocks-lab" name="blocks_laboratory" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                        <span style="color: #475569;">Blocks Laboratory</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="edit-blocks-enrollment" name="blocks_enrollment" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                        <span style="color: #475569;">Blocks Enrollment</span>
                    </label>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
const requirements = @json($requirements);

function editRequirement(id) {
    const requirement = requirements.find(r => r.id === id);
    if (!requirement) return;

    document.getElementById('edit-requirement-id').value = requirement.id;
    document.getElementById('edit-name').value = requirement.name;
    document.getElementById('edit-code').value = requirement.code;
    document.getElementById('edit-description').value = requirement.description || '';
    document.getElementById('edit-type').value = requirement.requirement_type;
    document.getElementById('edit-office').value = requirement.responsible_office || '';
    document.getElementById('edit-blocks-exam').checked = requirement.blocks_exam;
    document.getElementById('edit-blocks-lab').checked = requirement.blocks_laboratory;
    document.getElementById('edit-blocks-enrollment').checked = requirement.blocks_enrollment;

    document.getElementById('edit-requirement-form').action = `/tenant/clearances/requirements/${id}/update`;
    document.getElementById('edit-requirement-modal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('edit-requirement-modal').style.display = 'none';
}

function toggleRequirement(id, activate) {
    if (!confirm(`Are you sure you want to ${activate ? 'activate' : 'deactivate'} this requirement?`)) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `/tenant/clearances/requirements/${id}/toggle`;
    
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = '{{ csrf_token() }}';
    form.appendChild(csrf);

    const activeInput = document.createElement('input');
    activeInput.type = 'hidden';
    activeInput.name = 'is_active';
    activeInput.value = activate ? '1' : '0';
    form.appendChild(activeInput);

    document.body.appendChild(form);
    form.submit();
}

function deleteRequirement(id, name) {
    if (!confirm(`Are you sure you want to delete "${name}"?\n\nThis action cannot be undone.`)) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `/tenant/clearances/requirements/${id}/delete`;
    
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = '{{ csrf_token() }}';
    form.appendChild(csrf);

    document.body.appendChild(form);
    form.submit();
}

// Close modal when clicking outside
document.getElementById('edit-requirement-modal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeEditModal();
    }
});
</script>
@endsection
