<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Position;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SignageController extends Controller
{
    /**
     * サイネージ表示
     */
    public function show($urlToken)
    {
        $position = Position::where('url_token', $urlToken)->firstOrFail();
        
        // アクティブでない場合はエラー
        if (!$position->isActive()) {
            abort(404, 'このサイネージは現在利用できません。');
        }
        
        // 表示する広告を取得
        $advertisements = $this->getActiveAdvertisements($position);
        
        if ($advertisements->isEmpty()) {
            return view('signage.no-content', compact('position'));
        }
        
        // 広告データを整形
        $adsData = $advertisements->map(function ($ad) use ($position) {
            $qrSvg = null;
            if ($ad->layout_qr_data) {
                $size = 200;
                if ($ad->layout_type === 'type2') {
                    $size = 180;
                }
                $qrSvg = (string) QrCode::size($size)->generate($ad->layout_qr_data);
            }
            
            return array_merge($ad->toArray(), [
                'layout_qr_svg' => $qrSvg,
                'display_duration' => $ad->custom_display_duration ?? $position->display_duration,
                'is_scheduled' => (bool) $ad->is_scheduled,
                'scheduled_start_at' => $ad->scheduled_start_at ? $ad->scheduled_start_at->toIso8601String() : null,
            ]);
        });
        
        return view('signage.show', compact('position', 'adsData'));
    }

    /**
     * サイネージ広告データ取得（Ajax用）
     */
    public function getAdvertisements($urlToken)
    {
        $position = Position::where('url_token', $urlToken)->firstOrFail();
        
        if (!$position->isActive()) {
            return response()->json(['error' => 'このサイネージは現在利用できません。'], 404);
        }
        
        // 表示する広告を取得
        $advertisements = $this->getActiveAdvertisements($position);
        
        // まだ開始されていない予約配信を取得（次の予約配信をチェックするため）
        $upcomingScheduled = $this->getUpcomingScheduledAdvertisements($position);
        
        $data = [
            'advertisements' => $advertisements->map(function ($ad) use ($position) {
                $qrCodeSvg = null;
                if ($ad->layout_qr_data) {
                    // QRコードのサイズを判定（layout_typeに基づく）
                    $size = 200;
                    if ($ad->layout_type === 'type2') {
                        $size = 180;
                    }
                    // QRコードを文字列として取得
                    $qrCodeSvg = (string) QrCode::size($size)->generate($ad->layout_qr_data);
                }
                
                return [
                    'id' => $ad->id,
                    'content_type' => $ad->content_type,
                    'file_type' => $ad->file_type,
                    'file_path' => $ad->file_path,
                    'layout_image' => $ad->layout_image,
                    'layout_video' => $ad->layout_video,
                    'layout_location' => $ad->layout_location,
                    'layout_comment' => $ad->layout_comment,
                    'layout_type' => $ad->layout_type,
                    'layout_qr_data' => $ad->layout_qr_data,
                    'layout_qr_svg' => $qrCodeSvg,
                    'text_align' => $ad->text_align ?? 'left',
                    'display_duration' => $ad->custom_display_duration ?? $position->display_duration,
                    'is_scheduled' => (bool) $ad->is_scheduled,
                    'scheduled_start_at' => $ad->scheduled_start_at ? $ad->scheduled_start_at->toIso8601String() : null,
                    'scheduled_play_count' => $ad->scheduled_play_count,
                    'actual_play_count' => $ad->actual_play_count,
                ];
            })->values()->toArray(),
            'upcoming_scheduled' => $upcomingScheduled->map(function ($ad) {
                return [
                    'id' => $ad->id,
                    'is_scheduled' => true,
                    'scheduled_start_at' => $ad->scheduled_start_at->toIso8601String(),
                ];
            })->values()->toArray(),
        ];
        
        return response()->json($data, 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * サーバー時刻を取得
     */
    public function getServerTime()
    {
        $now = now();
        return response()->json([
            'timestamp' => $now->timestamp,
            'timestamp_ms' => $now->timestamp * 1000 + $now->micro / 1000,
            'datetime' => $now->toIso8601String(),
        ]);
    }

    /**
     * 動画の再生回数をカウント
     */
    public function incrementPlayCount(Request $request, $advertisementId)
    {
        $advertisement = \App\Models\Advertisement::findOrFail($advertisementId);
        
        // 予約配信の動画広告のみカウント
        if ($advertisement->is_scheduled && $advertisement->content_type === 'upload' && $advertisement->file_type === 'video') {
            $advertisement->increment('actual_play_count');
            
            // 管理画面にリアルタイムで再生回数を通知
            event(new \App\Events\PlayCountUpdated(
                $advertisement->id,
                $advertisement->actual_play_count,
                $advertisement->scheduled_play_count
            ));
            
            return response()->json([
                'success' => true,
                'actual_play_count' => $advertisement->actual_play_count,
                'scheduled_play_count' => $advertisement->scheduled_play_count,
            ]);
        }
        
        return response()->json(['success' => false], 400);
    }

    /**
     * サイネージのハートビート（生存確認）
     */
    public function heartbeat($urlToken)
    {
        $position = Position::where('url_token', $urlToken)->firstOrFail();
        
        // 最終アクティビティ時刻を更新
        $position->update([
            'last_activity_at' => now()
        ]);
        
        return response()->json([
            'success' => true,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * ファイル配信（認証付き）
     */
    public function serveFile($urlToken, $filePath)
    {
        // ポジションの確認
        $position = Position::where('url_token', $urlToken)->firstOrFail();
        
        // アクティブでない場合はエラー
        if (!$position->isActive()) {
            abort(404, 'このサイネージは現在利用できません。');
        }
        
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
        
        // 動画の場合、Range Requestに対応（ブラウザのシーク対応）
        if (str_starts_with($mimeType, 'video/')) {
            return $this->serveVideoFile($fullPath, $mimeType, $fileSize);
        }
        
        // 画像の場合
        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=31536000', // 1年間キャッシュ
        ]);
    }
    
    /**
     * 動画ファイルをストリーミング配信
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
     * 表示する広告を取得（予約配信を優先）
     */
    private function getActiveAdvertisements($position)
    {
        $now = now();
        
        // 予約配信広告を取得
        $scheduledAds = \App\Models\Advertisement::where('is_scheduled', true)
            ->where('approval_status', 'approved')
            ->where('scheduled_start_at', '<=', $now)
            ->get()
            ->filter(function ($ad) use ($position, $now) {
                // scheduled_positionsに現在のポジションが含まれているかチェック
                if (!in_array($position->id, $ad->scheduled_positions ?? [])) {
                    return false;
                }
                
                // 動画の場合は再生回数をチェック
                if ($ad->content_type === 'upload' && $ad->file_type === 'video') {
                    // 再生回数が上限に達していないかチェック
                    if ($ad->scheduled_play_count && $ad->actual_play_count >= $ad->scheduled_play_count) {
                        return false;
                    }
                } else {
                    // 画像・レイアウトの場合は終了日時をチェック
                    // scheduled_end_atがnullの場合は無効とみなす
                    if (!$ad->scheduled_end_at) {
                        return false;
                    }
                    if ($ad->scheduled_end_at < $now) {
                        return false;
                    }
                }
                
                return true;
            });
        
        // 予約配信広告がある場合はそれを返す
        if ($scheduledAds->isNotEmpty()) {
            return $scheduledAds;
        }
        
        // 通常の広告を返す
        return $position->advertisements()
            ->where('approval_status', 'approved')
            ->wherePivot('is_active', true)
            ->orderBy('advertisement_position.display_order')
            ->get();
    }

    /**
     * まだ開始されていない予約配信を取得
     */
    private function getUpcomingScheduledAdvertisements($position)
    {
        $now = now();
        
        // まだ開始されていない予約配信広告を取得
        return \App\Models\Advertisement::where('is_scheduled', true)
            ->where('approval_status', 'approved')
            ->where('scheduled_start_at', '>', $now)
            ->get()
            ->filter(function ($ad) use ($position) {
                // scheduled_positionsに現在のポジションが含まれているかチェック
                return in_array($position->id, $ad->scheduled_positions ?? []);
            });
    }
}
