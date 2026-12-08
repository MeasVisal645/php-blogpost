<?php
declare(strict_types=1);

namespace App\Controllers;

use App\{Auth, Comment, Post};

final class CommentController
{
    public function store(array $p): void
    {
        $user = Auth::user();
        if ($user === null) {
            if (wants_json()) {
                json_response(['ok' => false, 'error' => 'Please log in to comment.'], 401);
            }
            redirect('/login');
        }
        $post = Post::find((int)$p['id']);
        if (!$post || $post['status'] !== 'published') {
            abort(404, 'Post not found.');
        }
        [$errors, $comment] = Comment::create((int)$post['id'], (int)$user['id'], (string)($_POST['body'] ?? ''));

        if (wants_json()) {
            if ($errors) {
                json_response(['ok' => false, 'errors' => $errors], 422);
            }
            json_response([
                'ok' => true,
                'html' => view('comments/_item', ['c' => $comment, 'post' => $post, 'user' => $user], false),
            ], 201);
        }
        flash($errors ? 'danger' : 'success', $errors ? implode(' ', $errors) : 'Comment posted.');
        redirect('/post/' . $post['slug'] . '#comments');
    }

    public function destroy(array $p): void
    {
        $comment = Comment::find((int)$p['id']);
        if (!$comment) {
            abort(404);
        }
        $post = Post::find((int)$comment['post_id']);
        if (!$post || !Comment::canDelete(Auth::user(), $comment, $post)) {
            abort(403, 'You cannot delete this comment.');
        }
        Comment::delete((int)$comment['id']);
        flash('success', 'Comment deleted.');
        redirect('/post/' . $post['slug'] . '#comments');
    }
}
