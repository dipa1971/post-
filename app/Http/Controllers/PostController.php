<?php

namespace App\Http\Controllers;

use App\Jobs\PublishCard;
use App\Models\Post;

class PostController extends Controller
{
    // ব্যর্থ পোস্ট আবার পাঠানোর বোতাম
    public function retry(Post $post)
    {
        abort_unless($post->site->user_id === auth()->id(), 403);

        if ($post->status === 'sent') {
            return back()->with('ok', __('This was already sent.'));
        }

        // শুধু ব্যর্থ পোস্টই আবার যাবে, তাই দুবার চাপলেও একবারই
        $claimed = Post::whereKey($post->id)->where('status', 'failed')
            ->update(['status' => 'pending', 'attempts' => 0, 'error' => null]);

        if (!$claimed) {
            return back()->with('ok', __('This post is already being sent.'));
        }

        PublishCard::dispatch($post->id);

        return back()->with('ok', __('The resend job was queued.'));
    }
}
