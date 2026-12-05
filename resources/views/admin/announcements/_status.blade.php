@if ($announcement->isScheduled())
    <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-navy-800" title="Becomes public on {{ $announcement->published_at->format('M j, Y H:i') }}">Scheduled</span>
@elseif ($announcement->status === \App\Models\Announcement::STATUS_PUBLISHED)
    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800">Published</span>
@else
    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">Draft</span>
@endif
