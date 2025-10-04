<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Advertisement;
use App\Models\Position;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdvertisementController extends Controller
{
    /**
     * 管理者用ファイル配信
     */
    public function serveFile($filePath)
    {
        // ファイルパスをサニタイズ
        $filePath = str_replace(['../', '..\\'], '', $filePath);
        
        // ファイルの存在確認
        $fullPath = storage_path('app/public/' . $filePath);
        
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            abort(404, 'ファイルが見つかりません。');
        }
        
        // MIMEタイプを取得
        $mimeType = mime_content_type($fullPath);
        $fileSize = filesize($fullPath);
        
        // 動画の場合、Range Requestに対応
        if (str_starts_with($mimeType, 'video/')) {
            return $this->serveVideoFile($fullPath, $mimeType, $fileSize);
        }
        
        // 画像の場合
        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }
    
    /**
     * 動画ファイルをストリーミング配信（管理者用）
     */
    private function serveVideoFile($fullPath, $mimeType, $fileSize)
    {
        $request = request();
        $rangeHeader = $request->header('Range');
        
        // Rangeリクエストがない場合は全体を返す
        if (!$rangeHeader) {
            return response()->file($fullPath, [
                'Content-Type' => $mimeType,
                'Accept-Ranges' => 'bytes',
                'Content-Length' => $fileSize,
            ]);
        }
        
        // Rangeヘッダーをパース
        preg_match('/bytes=(\d+)-(\d*)/', $rangeHeader, $matches);
        $start = intval($matches[1]);
        $end = !empty($matches[2]) ? intval($matches[2]) : $fileSize - 1;
        
        // 範囲の検証
        if ($start > $end || $start < 0 || $end >= $fileSize) {
            return response('Range Not Satisfiable', 416)
                ->header('Content-Range', "bytes */{$fileSize}");
        }
        
        $length = $end - $start + 1;
        
        // ファイルを開いて指定範囲を読み込む
        $fp = fopen($fullPath, 'rb');
        fseek($fp, $start);
        $data = fread($fp, $length);
        fclose($fp);
        
        return response($data, 206)
            ->header('Content-Type', $mimeType)
            ->header('Accept-Ranges', 'bytes')
            ->header('Content-Range', "bytes {$start}-{$end}/{$fileSize}")
            ->header('Content-Length', $length);
    }
    

    /**
     * 広告一覧
     */
    public function index(Request $request)
    {
        $query = Advertisement::query();
        
        // 予約配信でフィルター（デフォルトは通常広告）
        $type = $request->get('type', 'normal');
        
        if ($type === 'scheduled') {
            // 予約配信の広告のみ
            $query->where('is_scheduled', true);
        } else {
            // 通常広告のみ
            $query->where('is_scheduled', false);
        }
        
        // ステータスでフィルター
        if ($request->has('status')) {
            $query->where('approval_status', $request->status);
        }
        
        // ユーザータイプでフィルター
        if ($request->has('user_type')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('user_type', $request->user_type);
            });
        }
        
        $advertisements = $query->with('user')->latest()->paginate(20);
        
        return view('admin.advertisements.index', compact('advertisements'));
    }

    /**
     * 広告詳細
     */
    public function show(Advertisement $advertisement)
    {
        $advertisement->load('user', 'positions');
        $available_positions = Position::all();
        
        return view('admin.advertisements.show', compact('advertisement', 'available_positions'));
    }

    /**
     * 広告を承認
     */
    public function approve(Advertisement $advertisement)
    {
        if ($advertisement->isApproved()) {
            return back()->with('error', 'この広告は既に承認されています。');
        }

        $advertisement->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        // 通常広告の場合、割り当てられているポジションに通知
        // 予約配信の場合、scheduled_positionsに通知
        if ($advertisement->is_scheduled) {
            $positionIds = $advertisement->scheduled_positions ?? [];
        } else {
            $positionIds = $advertisement->positions()->pluck('positions.id')->toArray();
        }
        
        if (!empty($positionIds)) {
            event(new \App\Events\AdvertisementUpdated($positionIds, 'approved'));
        }

        return back()->with('success', '広告を承認しました。');
    }

    /**
     * 広告を却下
     */
    public function reject(Request $request, Advertisement $advertisement)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        if ($advertisement->isRejected()) {
            return back()->with('error', 'この広告は既に却下されています。');
        }

        $advertisement->update([
            'approval_status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'approved_at' => null,
        ]);

        // 通常広告の場合、割り当てられているポジションに通知
        // 予約配信の場合、scheduled_positionsに通知
        if ($advertisement->is_scheduled) {
            $positionIds = $advertisement->scheduled_positions ?? [];
        } else {
            $positionIds = $advertisement->positions()->pluck('positions.id')->toArray();
        }
        
        if (!empty($positionIds)) {
            event(new \App\Events\AdvertisementUpdated($positionIds, 'rejected'));
        }

        return back()->with('success', '広告を却下しました。');
    }

    /**
     * 管理者用広告作成フォーム
     */
    public function create()
    {
        $positions = Position::where('status', 'active')->get();
        return view('admin.advertisements.create', compact('positions'));
    }

    /**
     * 管理者用広告作成処理
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'positions' => 'required|array|min:1',
            'positions.*' => 'exists:positions,id',
            'content_type' => 'required|in:upload,layout',
            'file_type' => 'required_if:content_type,upload|nullable|in:image,video',
            'file' => 'required_if:content_type,upload|nullable|file|mimes:jpg,jpeg,png,gif,mp4,mov|max:51200',
            'layout_image' => 'nullable|file|mimes:jpg,jpeg,png,gif|max:10240',
            'layout_video' => 'nullable|file|mimes:mp4,mov|max:51200',
            'layout_location' => 'required_if:content_type,layout|nullable|string|max:255',
            'layout_comment' => 'required_if:content_type,layout|nullable|string|max:1000',
            'layout_type' => 'required_if:content_type,layout|nullable|in:type1,type2,type3,type_news,type_video,type_alert',
            'layout_qr_data' => 'nullable|string|max:500',
            'text_align' => 'required_if:content_type,layout|nullable|in:left,center',
            'custom_display_duration' => 'nullable|integer|min:1|max:300',
            'is_scheduled' => 'nullable|boolean',
            'scheduled_start_at' => 'required_if:is_scheduled,1|nullable|date|after_or_equal:now',
            'scheduled_end_at' => 'nullable|date|after:scheduled_start_at',
            'scheduled_play_count' => 'nullable|integer|min:1|max:1000',
            'scheduled_positions' => 'nullable|array',
            'scheduled_positions.*' => 'exists:positions,id',
        ]);
        
        // レイアウトタイプに応じたファイル必須チェック
        if ($validated['content_type'] === 'layout') {
            if ($validated['layout_type'] === 'type_video' && !$request->hasFile('layout_video')) {
                return back()->withErrors(['layout_video' => '動画を選択してください。'])->withInput();
            } elseif ($validated['layout_type'] !== 'type_alert' && $validated['layout_type'] !== 'type_video' && !$request->hasFile('layout_image')) {
                return back()->withErrors(['layout_image' => '画像を選択してください。'])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            $advertisementData = [
                'user_id' => null, // 管理者が作成した広告はuser_idがnull
                'name' => $validated['name'],
                'content_type' => $validated['content_type'],
                'approval_status' => 'approved', // 管理者が作成した広告は自動承認
                'approved_at' => now(),
                'custom_display_duration' => $validated['custom_display_duration'] ?? null,
            ];

            if ($validated['content_type'] === 'upload') {
                $file = $request->file('file');
                $path = $file->store('advertisements', 'public');
                
                $advertisementData['file_type'] = $validated['file_type'];
                $advertisementData['file_path'] = $path;
            } else {
                // レイアウトタイプの場合
                if ($request->hasFile('layout_image')) {
                    $layoutImage = $request->file('layout_image');
                    $path = $layoutImage->store('layouts', 'public');
                    $advertisementData['layout_image'] = $path;
                } else {
                    $advertisementData['layout_image'] = null;
                }
                
                if ($request->hasFile('layout_video')) {
                    $layoutVideo = $request->file('layout_video');
                    $path = $layoutVideo->store('layouts', 'public');
                    $advertisementData['layout_video'] = $path;
                } else {
                    $advertisementData['layout_video'] = null;
                }
                
                $advertisementData['layout_location'] = $validated['layout_location'];
                $advertisementData['layout_comment'] = $validated['layout_comment'];
                $advertisementData['layout_type'] = $validated['layout_type'];
                $advertisementData['layout_qr_data'] = $validated['layout_qr_data'] ?? null;
                $advertisementData['text_align'] = $validated['text_align'] ?? 'left';
            }

            // 予約配信の設定
            if ($request->has('is_scheduled') && $request->is_scheduled) {
                $advertisementData['is_scheduled'] = true;
                $advertisementData['scheduled_start_at'] = $validated['scheduled_start_at'];
                
                // 現在のfile_typeを取得（更新後または既存の値）
                $currentFileType = $advertisementData['file_type'] ?? $advertisement->file_type;
                
                // 動画の場合は再生回数、それ以外は終了日時
                if ($validated['content_type'] === 'upload' && $currentFileType === 'video') {
                    $advertisementData['scheduled_play_count'] = $validated['scheduled_play_count'];
                    $advertisementData['scheduled_end_at'] = null;
                } else {
                    $advertisementData['scheduled_end_at'] = $validated['scheduled_end_at'];
                    $advertisementData['scheduled_play_count'] = null;
                }
                
                // 予約配信の対象ポジション
                $advertisementData['scheduled_positions'] = $validated['scheduled_positions'] ?? [];
            } else {
                $advertisementData['is_scheduled'] = false;
            }

            $advertisement = Advertisement::create($advertisementData);

            // 対象ポジションIDを取得
            $positionIds = [];
            
            // 予約配信でない場合のみ、ポジションに直接割り当て
            if (!$advertisementData['is_scheduled']) {
                foreach ($validated['positions'] as $index => $positionId) {
                    $advertisement->positions()->attach($positionId, [
                        'display_order' => $index,
                        'is_active' => true,
                    ]);
                    $positionIds[] = $positionId;
                }
            } else {
                // 予約配信の場合
                $positionIds = $advertisementData['scheduled_positions'] ?? [];
            }

            DB::commit();

            // サイネージにリアルタイムで通知
            if (!empty($positionIds)) {
                event(new \App\Events\AdvertisementUpdated($positionIds, 'created'));
            }

            return redirect()->route('admin.advertisements.show', $advertisement)
                ->with('success', '広告を作成しました。');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => '広告の作成に失敗しました。もう一度お試しください。'])->withInput();
        }
    }

    /**
     * 広告編集フォーム
     */
    public function edit(Advertisement $advertisement)
    {
        $advertisement->load('user', 'positions');
        $positions = Position::where('status', 'active')->get();
        return view('admin.advertisements.edit', compact('advertisement', 'positions'));
    }

    /**
     * 広告更新処理
     */
    public function update(Request $request, Advertisement $advertisement)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content_type' => 'required|in:upload,layout',
            'file_type' => 'required_if:content_type,upload|nullable|in:image,video',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,gif,mp4,mov|max:51200',
            'layout_image' => 'nullable|file|mimes:jpg,jpeg,png,gif|max:10240',
            'layout_video' => 'nullable|file|mimes:mp4,mov|max:51200',
            'layout_location' => 'required_if:content_type,layout|nullable|string|max:255',
            'layout_comment' => 'required_if:content_type,layout|nullable|string|max:1000',
            'layout_type' => 'required_if:content_type,layout|nullable|in:type1,type2,type3,type_news,type_video,type_alert',
            'layout_qr_data' => 'nullable|string|max:500',
            'text_align' => 'required_if:content_type,layout|nullable|in:left,center',
            'custom_display_duration' => 'nullable|integer|min:1|max:300',
            'is_scheduled' => 'nullable|boolean',
            'scheduled_start_at' => 'nullable|date',
            'scheduled_end_at' => 'nullable|date|after:scheduled_start_at',
            'scheduled_play_count' => 'nullable|integer|min:1|max:1000',
            'scheduled_positions' => 'nullable|array',
            'scheduled_positions.*' => 'exists:positions,id',
        ]);

        DB::beginTransaction();
        try {
            $advertisementData = [
                'name' => $validated['name'],
                'content_type' => $validated['content_type'],
                'custom_display_duration' => $validated['custom_display_duration'] ?? null,
            ];

            if ($validated['content_type'] === 'upload') {
                // アップロードタイプの場合
                if ($request->hasFile('file')) {
                    // 古いファイルを削除
                    if ($advertisement->file_path) {
                        Storage::disk('public')->delete($advertisement->file_path);
                    }
                    
                    $file = $request->file('file');
                    $path = $file->store('advertisements', 'public');
                    
                    $advertisementData['file_type'] = $validated['file_type'];
                    $advertisementData['file_path'] = $path;
                } else {
                    // ファイルを変更しない場合は既存のfile_typeを保持
                    $advertisementData['file_type'] = $validated['file_type'] ?? $advertisement->file_type;
                }
                
                // レイアウト関連のフィールドをクリア
                $advertisementData['layout_image'] = null;
                $advertisementData['layout_video'] = null;
                $advertisementData['layout_location'] = null;
                $advertisementData['layout_comment'] = null;
                $advertisementData['layout_type'] = null;
                $advertisementData['layout_qr_data'] = null;
                $advertisementData['text_align'] = null;
            } else {
                // レイアウトタイプの場合
                if ($request->hasFile('layout_image')) {
                    // 古い画像を削除
                    if ($advertisement->layout_image) {
                        Storage::disk('public')->delete($advertisement->layout_image);
                    }
                    
                    $layoutImage = $request->file('layout_image');
                    $path = $layoutImage->store('layouts', 'public');
                    $advertisementData['layout_image'] = $path;
                } elseif ($validated['layout_type'] === 'type_alert' || $validated['layout_type'] === 'type_video') {
                    // 警告レイアウトまたは動画レイアウトの場合、既存の画像を削除
                    if ($advertisement->layout_image) {
                        Storage::disk('public')->delete($advertisement->layout_image);
                    }
                    $advertisementData['layout_image'] = null;
                }
                
                if ($request->hasFile('layout_video')) {
                    // 古い動画を削除
                    if ($advertisement->layout_video) {
                        Storage::disk('public')->delete($advertisement->layout_video);
                    }
                    
                    $layoutVideo = $request->file('layout_video');
                    $path = $layoutVideo->store('layouts', 'public');
                    $advertisementData['layout_video'] = $path;
                } elseif ($validated['layout_type'] !== 'type_video') {
                    // 動画レイアウト以外の場合、既存の動画を削除
                    if ($advertisement->layout_video) {
                        Storage::disk('public')->delete($advertisement->layout_video);
                    }
                    $advertisementData['layout_video'] = null;
                }
                
                $advertisementData['layout_location'] = $validated['layout_location'];
                $advertisementData['layout_comment'] = $validated['layout_comment'];
                $advertisementData['layout_type'] = $validated['layout_type'];
                $advertisementData['layout_qr_data'] = $validated['layout_qr_data'] ?? null;
                $advertisementData['text_align'] = $validated['text_align'] ?? 'left';
                
                // アップロード関連のフィールドをクリア
                $advertisementData['file_type'] = null;
                $advertisementData['file_path'] = null;
            }

            // 予約配信の設定
            if ($request->has('is_scheduled') && $request->is_scheduled) {
                $advertisementData['is_scheduled'] = true;
                $advertisementData['scheduled_start_at'] = $validated['scheduled_start_at'];
                
                // 現在のfile_typeを取得（更新後または既存の値）
                $currentFileType = $advertisementData['file_type'] ?? $advertisement->file_type;
                
                // 動画の場合は再生回数、それ以外は終了日時
                if ($validated['content_type'] === 'upload' && $currentFileType === 'video') {
                    $advertisementData['scheduled_play_count'] = $validated['scheduled_play_count'];
                    $advertisementData['scheduled_end_at'] = null;
                } else {
                    $advertisementData['scheduled_end_at'] = $validated['scheduled_end_at'];
                    $advertisementData['scheduled_play_count'] = null;
                }
                
                // 予約配信の対象ポジション
                $advertisementData['scheduled_positions'] = $validated['scheduled_positions'] ?? [];
            } else {
                $advertisementData['is_scheduled'] = false;
                $advertisementData['scheduled_start_at'] = null;
                $advertisementData['scheduled_end_at'] = null;
                $advertisementData['scheduled_play_count'] = null;
                $advertisementData['actual_play_count'] = 0;
                $advertisementData['scheduled_positions'] = null;
            }

            $advertisement->update($advertisementData);

            DB::commit();

            // サイネージにリアルタイムで通知
            // 予約配信の場合はscheduled_positions、通常広告の場合はpositionsに通知
            if ($advertisementData['is_scheduled']) {
                $positionIds = $advertisementData['scheduled_positions'] ?? [];
            } else {
                $positionIds = $advertisement->positions()->pluck('positions.id')->toArray();
            }
            
            if (!empty($positionIds)) {
                event(new \App\Events\AdvertisementUpdated($positionIds, 'updated'));
            }

            return redirect()->route('admin.advertisements.show', $advertisement)
                ->with('success', '広告を更新しました。');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Advertisement update failed', [
                'advertisement_id' => $advertisement->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->withErrors(['error' => '広告の更新に失敗しました: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * 予約配信の延長（動画の再生回数追加、画像・レイアウトの終了日時延長）
     */
    public function extendScheduled(Request $request, Advertisement $advertisement)
    {
        // 予約配信でない場合はエラー
        if (!$advertisement->is_scheduled) {
            return back()->withErrors(['error' => '予約配信の広告のみ延長できます。']);
        }

        $validated = $request->validate([
            'extend_type' => 'required|in:play_count,end_date',
            'additional_play_count' => 'required_if:extend_type,play_count|nullable|integer|min:1|max:1000',
            'new_end_date' => 'required_if:extend_type,end_date|nullable|date|after:now',
        ]);

        try {
            // 対象ポジションIDを取得
            $positionIds = $advertisement->scheduled_positions ?? [];
            
            if ($validated['extend_type'] === 'play_count') {
                // 動画の再生回数を追加
                $advertisement->update([
                    'scheduled_play_count' => $advertisement->scheduled_play_count + $validated['additional_play_count']
                ]);
                $message = "{$validated['additional_play_count']}回の再生回数を追加しました。";
            } else {
                // 画像・レイアウトの終了日時を延長
                $advertisement->update([
                    'scheduled_end_at' => $validated['new_end_date']
                ]);
                $message = "終了日時を " . date('Y年m月d日 H:i', strtotime($validated['new_end_date'])) . " に延長しました。";
            }

            // サイネージにリアルタイムで通知
            if (!empty($positionIds)) {
                event(new \App\Events\AdvertisementUpdated($positionIds, 'extended'));
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => '延長処理に失敗しました。']);
        }
    }

    /**
     * 予約配信の中止
     */
    public function cancelScheduled(Advertisement $advertisement)
    {
        // 予約配信でない場合はエラー
        if (!$advertisement->is_scheduled) {
            return back()->withErrors(['error' => '予約配信の広告のみ中止できます。']);
        }

        try {
            // 対象ポジションIDを取得
            $positionIds = $advertisement->scheduled_positions ?? [];
            
            // 予約配信フラグをfalseにして即座に配信を停止
            // 履歴として予約配信の設定は保持する
            $advertisement->update([
                'is_scheduled' => false,
            ]);

            // サイネージにリアルタイムで通知
            if (!empty($positionIds)) {
                event(new \App\Events\AdvertisementUpdated($positionIds, 'cancelled'));
            }

            return back()->with('success', '予約配信を中止しました。サイネージでの表示が即座に停止されます。');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => '中止処理に失敗しました。']);
        }
    }
}
