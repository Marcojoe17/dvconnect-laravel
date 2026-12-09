<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\TenantNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class InquiryController extends Controller
{
    public function index() { return view('admin.inquiries.index', ['inquiries' => Inquiry::with('room')->withCount('replies')->latest()->paginate(20, ['*'], 'inquiries_page'), 'conversations' => \App\Services\ConversationInbox::forAdmin(auth()->id())->with('room')->withCount('messages')->latest('updated_at')->paginate(20, ['*'], 'messages_page')]); }
    public function show(Inquiry $inquiry) { return view('admin.inquiries.show', ['inquiry' => $inquiry->load('room', 'replies')]); }
    public function reply(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000'], 'send_email' => ['nullable', 'boolean']]);
        if ($request->boolean('send_email') && in_array(config('mail.default'), ['log', 'array'])) {
            throw ValidationException::withMessages(['send_email' => 'Configure a real mail transport before sending email. You can save an in-app reply without sending.']);
        }
        $reply = $inquiry->replies()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $user = User::where('email', $inquiry->email)->first();
        if ($user) { TenantNotification::create(['user_id' => $user->id, 'title' => 'Reply from the Owner', 'body' => $data['body']]); }
        if ($request->boolean('send_email')) {
            try {
                Mail::raw($data['body'], fn ($message) => $message->to($inquiry->email)->subject('DVConnect: reply to your inquiry'));
                $reply->update(['emailed_at' => now()]);
            } catch (\Throwable $e) {
                report($e);
                return back()->with('status', 'Reply saved, but email could not be sent. Check your mail configuration before retrying.');
            }
            return back()->with('status', 'Reply saved and handed to the configured email service.');
        }
        return back()->with('status', $user ? 'Reply saved and delivered to the account notifications.' : 'Reply saved. No email was sent; contact this guest by email or phone.');
    }
}
