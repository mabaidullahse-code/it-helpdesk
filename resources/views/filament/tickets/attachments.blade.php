@php
    $ticket = $getRecord();
    $authUser = auth()->user();
    $isItStaff = $authUser && $authUser->isItStaff();
    $attachments = $ticket->attachments()
        ->when(! $isItStaff, fn ($q) => $q->where('is_internal', false))
        ->latest()
        ->get();
@endphp

<div class="uhs-att-grid">
    <style>
        .uhs-att-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 0.75rem;
        }
        .uhs-att-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 0.9rem;
            border-radius: 0.625rem;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            text-decoration: none !important;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .uhs-att-card:hover {
            border-color: #10b981;
            background: #ecfdf5;
        }
        .dark .uhs-att-card {
            border-color: #334155;
            background: #1e293b;
        }
        .dark .uhs-att-card:hover {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.12);
        }
        .uhs-att-name {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #0f172a;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dark .uhs-att-name {
            color: #f8fafc;
        }
        .uhs-att-meta {
            font-size: 0.6875rem;
            color: #64748b;
            margin-top: 2px;
        }
        .dark .uhs-att-meta {
            color: #94a3b8;
        }
    </style>

    @foreach($attachments as $attachment)
        <a href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer" class="uhs-att-card">
            <div style="display: flex; align-items: center; gap: 0.625rem; min-width: 0; flex: 1;">
                <div style="width: 2rem; height: 2rem; border-radius: 0.5rem; background: rgba(16, 185, 129, 0.14); color: #059669; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                </div>
                <div style="min-width: 0; flex: 1;">
                    <div class="uhs-att-name" title="{{ $attachment->file_name }}">{{ $attachment->file_name }}</div>
                    <div class="uhs-att-meta">
                        {{ $attachment->file_size > 0 ? number_format($attachment->file_size / 1024, 1) . ' KB' : 'Document' }}
                    </div>
                </div>
            </div>
            <span style="font-size: 0.75rem; font-weight: 700; color: #059669; flex-shrink: 0;">Open</span>
        </a>
    @endforeach
</div>
