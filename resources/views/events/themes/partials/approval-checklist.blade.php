@php
    $approvalChecklistItems = method_exists($event, 'getApprovalChecklistItems')
        ? $event->getApprovalChecklistItems()
        : [];
    $variant = $variant ?? 'light';
    $wrapperClass = $wrapperClass ?? '';

    if ($variant === 'dark') {
        $boxClass = 'bg-slate-900 border border-slate-800 rounded-lg p-3.5 space-y-2.5';
        $titleClass = 'text-xs font-bold text-white';
        $labelClass = 'flex items-start gap-2.5 cursor-pointer text-xs text-slate-200 leading-relaxed';
        $checkboxClass = 'approval-checklist-checkbox mt-0.5 w-4 h-4 shrink-0 rounded border-slate-600 bg-slate-950 text-lime-400 focus:ring-lime-400';
    } elseif ($variant === 'minimal') {
        $boxClass = 'bg-gray-50 border border-gray-200 rounded-md p-3 space-y-2.5';
        $titleClass = 'text-[11px] font-semibold text-gray-900 uppercase tracking-wide';
        $labelClass = 'flex items-start gap-2 cursor-pointer text-[11px] text-gray-700 leading-relaxed';
        $checkboxClass = 'approval-checklist-checkbox mt-0.5 w-3.5 h-3.5 shrink-0 rounded border-gray-300 text-black focus:ring-black';
    } else {
        $boxClass = 'bg-slate-50 border border-slate-200 rounded-lg p-3.5 space-y-2.5';
        $titleClass = 'text-xs font-bold text-slate-900';
        $labelClass = 'flex items-start gap-2.5 cursor-pointer text-xs text-slate-700 leading-relaxed';
        $checkboxClass = 'approval-checklist-checkbox mt-0.5 w-4 h-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900';
    }
@endphp

@if(!empty($approvalChecklistItems))
<div class="approval-checklist-group {{ $boxClass }} {{ $wrapperClass }}">
    <div class="{{ $titleClass }}">
        Persetujuan Wajib Peserta ({{ count($approvalChecklistItems) }} poin)
    </div>
    <div class="space-y-2.5">
        @foreach($approvalChecklistItems as $acIdx => $acText)
            <label class="{{ $labelClass }}">
                <input
                    type="checkbox"
                    name="approval_checklist_agreed[{{ $acIdx }}]"
                    value="1"
                    required
                    class="{{ $checkboxClass }}"
                >
                <span>{{ $acText }}</span>
            </label>
        @endforeach
    </div>
</div>
@endif
