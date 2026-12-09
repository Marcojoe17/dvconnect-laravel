<div class="thread-list" data-thread-list>
    <label class="thread-search"><span class="sr-only">Search displayed conversations</span><input type="search" placeholder="Search displayed conversations…" data-thread-search autocomplete="off"></label>
    <p class="list-search-hint">Search this list by name or unit.</p>
    <div class="thread-entries">
    @forelse($threads as $thread)
        @php($selected = isset($currentConversation) && $currentConversation->id === $thread->id)
        <a class="thread-item{{ $selected ? ' is-selected' : '' }}" href="{{ $owner ? route('admin.conversations.show', $thread) : route('messages.show', $thread->public_id) }}" data-thread-entry @if($selected) aria-current="page" @endif>
            <span class="thread-avatar" aria-hidden="true">{{ $owner ? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($thread->guest_name, 0, 1)) : 'D' }}</span>
            <span class="thread-copy"><strong>{{ $owner ? $thread->guest_name : 'DVConnect Owner' }}</strong><span>{{ $thread->room?->name ?: 'General inquiry' }}</span><small>{{ $thread->user_id ? 'Tenant conversation' : 'Guest conversation' }} · {{ $thread->messages_count }} {{ $thread->messages_count === 1 ? 'message' : 'messages' }}</small><time datetime="{{ $thread->updated_at->toIso8601String() }}">Updated {{ $thread->updated_at->diffForHumans() }}</time></span>
            <span class="thread-open" aria-hidden="true">›</span>
        </a>
    @empty
        <div class="inbox-empty"><span class="thread-avatar" aria-hidden="true">@include('components.icon', ['name' => 'message'])</span><strong>No conversations yet</strong><p>{{ $owner ? 'Guest and tenant messages will appear here.' : 'Send your first message using the form.' }}</p></div>
    @endforelse
    </div>
    <p class="search-empty" data-thread-no-results hidden>No matching conversations in this list.</p>
    <p class="search-count sr-only" data-thread-count role="status" aria-live="polite"></p>
</div>
