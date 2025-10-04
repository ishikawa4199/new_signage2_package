<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Advertisement;
use App\Models\User;
use App\Models\Position;
use App\Models\Comment;

class DashboardController extends Controller
{
    /**
     * 管理者ダッシュボード
     */
    public function index()
    {
        $admin = auth('admin')->user();
        
        // 統計情報を取得
        $stats = [
            'pending_ads' => Advertisement::where('approval_status', 'pending')->count(),
            'approved_ads' => Advertisement::where('approval_status', 'approved')->count(),
            'rejected_ads' => Advertisement::where('approval_status', 'rejected')->count(),
            'total_users' => User::count(),
            'student_users' => User::where('user_type', 'student')->count(),
            'company_users' => User::where('user_type', 'company')->count(),
            'total_positions' => Position::count(),
            'active_positions' => Position::where('status', 'active')->count(),
            'pending_comments' => Comment::where('is_approved', false)->count(),
        ];
        
        // 最近の承認待ち広告
        $pending_advertisements = Advertisement::where('approval_status', 'pending')
            ->with('user')
            ->latest()
            ->take(10)
            ->get();
        
        // 最近承認された広告
        $recent_approved = Advertisement::where('approval_status', 'approved')
            ->with('user')
            ->latest('approved_at')
            ->take(5)
            ->get();
        
        return view('admin.dashboard', compact('admin', 'stats', 'pending_advertisements', 'recent_approved'));
    }
}
