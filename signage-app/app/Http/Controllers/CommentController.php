<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Comment;
use App\Models\Position;

class CommentController extends Controller
{
    /**
     * コメント投稿
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'position_id' => 'required|exists:positions,id',
            'username' => 'nullable|string|max:50',
            'content' => 'required|string|max:200',
        ]);

        // ポジションがアクティブかチェック
        $position = Position::findOrFail($validated['position_id']);
        if (!$position->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'このサイネージは現在コメントを受け付けていません。'
            ], 403);
        }

        // 自動承認（または手動承認の場合は is_approved: false）
        $comment = Comment::create([
            'position_id' => $validated['position_id'],
            'username' => $validated['username'] ?? '匿名',
            'content' => $validated['content'],
            'is_approved' => true, // 自動承認の場合
        ]);

        // TODO: リアルタイム更新のためにWebSocket/Pusherでブロードキャスト
        // broadcast(new CommentPosted($comment))->toOthers();

        return response()->json([
            'success' => true,
            'message' => 'コメントを投稿しました。',
            'comment' => $comment,
        ]);
    }
}
