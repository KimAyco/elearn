<div
    id="ai-setup-modal-overlay"
    class="ai-setup-modal-overlay"
    data-ai-setup-auto-open="{{ ! empty($openAiSetupModal) ? '1' : '0' }}"
    hidden
    aria-hidden="true"
>
    <div class="ai-setup-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="ai-setup-modal-title" tabindex="-1">
        <div class="ai-setup-modal-header">
            <h2 id="ai-setup-modal-title">AI Setup Assistant</h2>
            <button type="button" class="btn sm ghost js-ai-setup-modal-close" aria-label="Close AI setup">Close</button>
        </div>
        <div class="ai-setup-modal-body">
            @include('tenant.partials.ai-setup-wizard-chat-inner', [
                'aiSetupInModal' => true,
                'aiSetupConfigured' => $aiSetupConfigured,
                'isBrandNewSchool' => $isBrandNewSchool,
                'aiSetupDepartmentCount' => $aiSetupDepartmentCount,
                'aiSetupProgramCount' => $aiSetupProgramCount,
                'aiSetupSubjectCount' => $aiSetupSubjectCount,
            ])
        </div>
    </div>
</div>

@include('tenant.partials.ai-setup-wizard-styles')
@include('tenant.partials.ai-setup-wizard-script', [
    'aiSetupInModal' => true,
    'aiSetupConfigured' => $aiSetupConfigured,
])
