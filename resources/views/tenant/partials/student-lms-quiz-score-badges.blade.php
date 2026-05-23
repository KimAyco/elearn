@php
    $qAtt = ($studentQuizAttemptsByQuizId ?? [])[(int) ($quiz->id ?? 0)] ?? null;
    $qShowScore = (bool) ($quiz->show_score_to_students ?? true);
@endphp
@if($qAtt)
    @if($qAtt->status === 'graded')
        @if($qShowScore && $qAtt->max_score !== null)
            <span class="mdl-tag" style="background:#ecfdf5;color:#047857;font-weight:700;">Score {{ $qAtt->score }}/{{ $qAtt->max_score }}</span>
        @else
            <span class="mdl-tag" style="background:#f1f5f9;color:#475569;">Graded</span>
        @endif
    @elseif($qAtt->status === 'submitted')
        <span class="mdl-tag" style="background:#fef3c7;color:#92400e;">Awaiting grade</span>
    @elseif($qAtt->status === 'in_progress')
        <span class="mdl-tag" style="background:#f1f5f9;color:#64748b;">In progress</span>
    @endif
@endif
