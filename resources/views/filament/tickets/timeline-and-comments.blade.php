@php
    $ticket = $getRecord();
    $authUser = auth()->user();
    $isItStaff = $authUser && $authUser->isItStaff();
@endphp

<div class="uhs-timeline-root" style="display: flex; flex-direction: column; gap: 1.5rem; margin-top: 1rem;">
    <style>
        .uhs-tl-card {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .dark .uhs-tl-card {
            border-color: #1e293b;
            background: #0f172a;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
        }
        .uhs-tl-heading {
            margin: 0 0 1rem 0;
            font-size: 0.9375rem;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .dark .uhs-tl-heading { color: #f8fafc; }
        .uhs-tl-title { font-size: 0.875rem; font-weight: 700; color: #0f172a; }
        .dark .uhs-tl-title { color: #f8fafc; }
        .uhs-tl-meta { font-size: 0.75rem; color: #64748b; }
        .dark .uhs-tl-meta { color: #94a3b8; }
        .uhs-tl-body { margin-top: 4px; font-size: 0.8125rem; color: #475569; }
        .dark .uhs-tl-body { color: #cbd5e1; }
        .uhs-tl-actor { font-weight: 600; color: #334155; }
        .dark .uhs-tl-actor { color: #e2e8f0; }
        .uhs-tl-comment-box {
            margin-top: 6px;
            font-size: 0.8125rem;
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }
        .dark .uhs-tl-comment-box {
            background: #1e293b;
            border-color: #334155;
            color: #e2e8f0;
        }
        .uhs-tl-dot {
            position: absolute;
            left: -1.9375rem;
            top: 0.25rem;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            background: #059669;
            box-shadow: 0 0 0 1px #059669;
        }
        .dark .uhs-tl-dot {
            border-color: #0f172a;
        }
        .uhs-comment-public {
            border-radius: 8px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .dark .uhs-comment-public {
            border-color: #334155;
            background: #1e293b;
        }
        .uhs-comment-internal {
            border-radius: 8px;
            padding: 12px 14px;
            border: 1px solid #fde68a;
            background: #fffbeb;
        }
        .dark .uhs-comment-internal {
            border-color: rgba(245, 158, 11, 0.35);
            background: rgba(120, 53, 15, 0.25);
        }
        .uhs-comment-text { font-size: 0.8125rem; color: #334155; white-space: pre-wrap; line-height: 1.5; }
        .dark .uhs-comment-text { color: #e2e8f0; }
    </style>

    <!-- Chronological Activity Timeline -->
    <div class="uhs-tl-card">
        <h3 class="uhs-tl-heading">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px; max-width: 18px; max-height: 18px; display: inline-block;">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Complaint Lifecycle &amp; Audit Timeline</span>
        </h3>

        <div style="position: relative; padding-left: 1.5rem; border-left: 2px solid #a7f3d0; display: flex; flex-direction: column; gap: 1.25rem;">
            @foreach($ticket->statusHistories as $history)
                @if($history->is_visible_to_complainant || $isItStaff)
                    <div style="position: relative;">
                        <!-- Dot on line -->
                        <div class="uhs-tl-dot"></div>

                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 4px;">
                            <span class="uhs-tl-title">
                                {{ $history->action_label }}
                            </span>
                            <span class="uhs-tl-meta">
                                {{ $history->created_at->format('d M Y, h:i A') }} ({{ $history->created_at->diffForHumans() }})
                            </span>
                        </div>

                        <div class="uhs-tl-body">
                            <span class="uhs-tl-actor">
                                {{ $history->changedBy?->name ?? 'System' }}
                                @if($history->changedBy)
                                    <span class="uhs-tl-meta" style="font-weight: normal;">({{ $history->changedBy->designation }})</span>
                                @endif
                            </span>
                            @if($history->comment)
                                <div class="uhs-tl-comment-box">
                                    {{ $history->comment }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    <!-- Communication & Comments Thread -->
    <div class="uhs-tl-card">
        <h3 class="uhs-tl-heading">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px; max-width: 18px; max-height: 18px; display: inline-block;">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <span>Communication &amp; Technical Notes</span>
        </h3>

        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            @php
                $commentsQuery = $ticket->comments();
                if (!$isItStaff) {
                    $commentsQuery->where('is_internal', false);
                }
                $comments = $commentsQuery->get();
            @endphp

            @forelse($comments as $comment)
                <div class="{{ $comment->is_internal ? 'uhs-comment-internal' : 'uhs-comment-public' }}">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="uhs-tl-title" style="font-size: 0.8125rem;">
                                {{ $comment->user?->name ?? 'User' }}
                            </span>
                            <span class="uhs-tl-meta">
                                ({{ $comment->user?->designation }})
                            </span>
                            @if($comment->is_internal)
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; background: #fef3c7; color: #92400e;">
                                    Confidential Internal Note
                                </span>
                            @else
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; background: #e0f2fe; color: #0369a1;">
                                    Public Update
                                </span>
                            @endif
                        </div>
                        <span class="uhs-tl-meta">
                            {{ $comment->created_at->format('d M Y, h:i A') }}
                        </span>
                    </div>

                    <div class="uhs-comment-text">
                        {{ $comment->comment }}
                    </div>
                </div>
            @empty
                <p style="margin: 0; font-size: 0.8125rem; color: #94a3b8; font-style: italic;">No comments or technical notes recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
