<section class="chat-panel card" data-chat data-chat-feed="{{ $feedUrl }}" data-chat-owner="{{ $owner ? 'true' : 'false' }}" data-chat-contact="{{ $owner ? $conversation->guest_name : 'DVConnect Owner' }}">
<header class="chat-header"><span class="chat-avatar" aria-hidden="true">{{ $owner ? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($conversation->guest_name, 0, 1)) : 'D' }}</span><div class="chat-person"><h2>{{ $owner ? $conversation->guest_name : 'DVConnect Owner' }}</h2><p>{{ $conversation->room?->name ?: 'General inquiry' }} · {{ $owner ? ($conversation->user_id ? 'Tenant' : 'Guest') : 'Owner' }}</p></div><span class="chat-update">In-app conversation</span></header>
<div class="chat-history-note">Messages refresh automatically. Showing up to 100 recent messages.</div>
<div class="chat-messages" data-chat-messages role="log" aria-label="Conversation messages" aria-live="polite" aria-relevant="additions" tabindex="0">
@forelse($conversation->messages as $message)
<article class="chat-bubble {{ $message->from_owner === $owner ? 'chat-mine' : 'chat-theirs' }}" data-message-id="{{ $message->id }}"><p>{{ $message->body }}</p><small>{{ $message->from_owner === $owner ? 'You' : ($message->from_owner ? 'Owner' : $conversation->guest_name) }} · <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('M j, g:i a') }}</time></small></article>
@empty<p class="muted" data-chat-empty>No messages yet. Type your message below.</p>@endforelse
</div>
<button class="chat-new-messages" type="button" data-chat-new-messages hidden>New messages ↓</button>
<p class="chat-connection" data-chat-connection role="status"></p>
<form class="chat-compose" data-chat-form method="POST" action="{{ $replyUrl }}">@csrf
<label class="sr-only" for="reply_body">Message to {{ $owner ? $conversation->guest_name : 'the owner' }}</label>
<textarea id="reply_body" name="body" rows="1" maxlength="5000" placeholder="Type your message…" aria-describedby="chat-send-status chat-keyboard-hint" required>{{ old('body') }}</textarea>
<button class="btn btn-primary" type="submit">Send Message</button>
</form>
<div class="chat-compose-help"><span id="chat-keyboard-hint" data-chat-keyboard-hint>Use Send Message to send your reply.</span><span data-chat-count>0 / 5,000</span></div>
<p id="chat-send-status" class="chat-send-status" data-chat-send-status role="status" aria-live="polite"></p>
</section>
