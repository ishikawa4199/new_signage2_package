<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Position;
use App\Models\Advertisement;
use Illuminate\Support\Str;

class PositionController extends Controller
{
    /**
     * ポジション一覧
     */
    public function index()
    {
        $positions = Position::withCount('advertisements')->get();
        
        return view('admin.positions.index', compact('positions'));
    }

    /**
     * ポジション作成フォーム
     */
    public function create()
    {
        return view('admin.positions.create');
    }

    /**
     * ポジション作成処理
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url_token' => 'nullable|string|max:255|unique:positions,url_token',
            'status' => 'required|in:active,inactive',
            'is_user_selectable' => 'nullable|boolean',
            'display_duration' => 'required|integer|min:1|max:60',
        ]);

        // URLトークンが指定されていない場合は自動生成
        if (empty($validated['url_token'])) {
            $validated['url_token'] = Str::random(32);
        }

        // チェックボックスがチェックされていない場合はfalseにする
        $validated['is_user_selectable'] = $request->has('is_user_selectable') ? true : false;

        Position::create($validated);

        return redirect()->route('admin.positions.index')
            ->with('success', 'ポジションを作成しました。');
    }

    /**
     * ポジション詳細
     */
    public function show(Position $position)
    {
        $position->load(['advertisements.user']);
        $approved_ads = Advertisement::where('approval_status', 'approved')
            ->whereDoesntHave('positions', function($q) use ($position) {
                $q->where('position_id', $position->id);
            })
            ->with('user')
            ->get();
        
        return view('admin.positions.show', compact('position', 'approved_ads'));
    }

    /**
     * ポジション編集フォーム
     */
    public function edit(Position $position)
    {
        return view('admin.positions.edit', compact('position'));
    }

    /**
     * ポジション更新処理
     */
    public function update(Request $request, Position $position)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url_token' => 'required|string|max:255|unique:positions,url_token,' . $position->id,
            'status' => 'required|in:active,inactive',
            'is_user_selectable' => 'nullable|boolean',
            'display_duration' => 'required|integer|min:1|max:60',
        ]);

        // チェックボックスがチェックされていない場合はfalseにする
        $validated['is_user_selectable'] = $request->has('is_user_selectable') ? true : false;

        $position->update($validated);

        return redirect()->route('admin.positions.show', $position)
            ->with('success', 'ポジションを更新しました。');
    }

    /**
     * ポジション削除
     */
    public function destroy(Position $position)
    {
        $position->delete();

        return redirect()->route('admin.positions.index')
            ->with('success', 'ポジションを削除しました。');
    }

    /**
     * ポジションに広告を割り当て
     */
    public function assignAdvertisement(Request $request, Position $position)
    {
        $validated = $request->validate([
            'advertisement_id' => 'required|exists:advertisements,id',
            'display_order' => 'required|integer|min:0',
        ]);

        // 承認済みの広告のみ割り当て可能
        $advertisement = Advertisement::find($validated['advertisement_id']);
        if (!$advertisement->isApproved()) {
            return back()->with('error', '承認済みの広告のみ割り当てできます。');
        }

        // 既に割り当てられているかチェック
        if ($position->advertisements()->where('advertisement_id', $validated['advertisement_id'])->exists()) {
            return back()->with('error', 'この広告は既にこのポジションに割り当てられています。');
        }

        $position->advertisements()->attach($validated['advertisement_id'], [
            'display_order' => $validated['display_order'],
            'is_active' => true,
        ]);

        // サイネージにリアルタイムで通知
        event(new \App\Events\AdvertisementUpdated($position->id, 'assigned'));

        return back()->with('success', '広告をポジションに割り当てました。');
    }

    /**
     * 広告の配信を切り替え
     */
    public function toggleAdvertisement(Request $request, Position $position, Advertisement $advertisement)
    {
        $pivot = $position->advertisements()->where('advertisement_id', $advertisement->id)->first();
        
        if (!$pivot) {
            return back()->with('error', 'この広告はこのポジションに割り当てられていません。');
        }

        $newStatus = !$pivot->pivot->is_active;
        
        $position->advertisements()->updateExistingPivot($advertisement->id, [
            'is_active' => $newStatus,
        ]);

        $message = $newStatus ? '広告の配信を再開しました。' : '広告の配信を停止しました。';
        
        // サイネージにリアルタイムで通知
        event(new \App\Events\AdvertisementUpdated($position->id, $newStatus ? 'enabled' : 'disabled'));
        
        return back()->with('success', $message);
    }

    /**
     * ポジション内の広告を一括削除
     */
    public function detachAdvertisement(Request $request, Position $position, Advertisement $advertisement)
    {
        $position->advertisements()->detach($advertisement->id);
        
        // サイネージにリアルタイムで通知
        event(new \App\Events\AdvertisementUpdated($position->id, 'detached'));
        
        return back()->with('success', '広告をポジションから削除しました。');
    }
}
