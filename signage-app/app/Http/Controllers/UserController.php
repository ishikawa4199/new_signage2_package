<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Advertisement;
use App\Models\Position;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * 登録フォームを表示
     */
    public function showRegisterForm()
    {
        $positions = Position::getUserSelectablePositions();
        return view('register', compact('positions'));
    }

    /**
     * ユーザー登録処理
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'user_type' => 'required|in:student,company',
            'name' => 'required|string|max:255',
            'furigana' => 'required|string|max:255',
            'student_number' => 'required_if:user_type,student|nullable|string|max:50',
            'company_name' => 'required_if:user_type,company|nullable|string|max:255',
            'email' => 'required|email|unique:users,email',
            'payment_location' => 'required|string|max:255',
            'positions' => 'required|array|min:1',
            'positions.*' => 'exists:positions,id',
            'ad_name' => 'required|string|max:255',
            'content_type' => 'required|in:upload,layout',
            'file_type' => 'required_if:content_type,upload|nullable|in:image,video',
            'file' => 'required_if:content_type,upload|nullable|file|mimes:jpg,jpeg,png,gif,mp4,mov|max:51200',
            'layout_image' => 'required_if:content_type,layout|nullable|file|mimes:jpg,jpeg,png,gif|max:10240',
            'layout_location' => 'required_if:content_type,layout|nullable|string|max:255',
            'layout_comment' => 'required_if:content_type,layout|nullable|string|max:1000',
            'layout_type' => 'required_if:content_type,layout|nullable|in:type1,type2,type3',
            'layout_qr_data' => 'nullable|string|max:500',
            'text_align' => 'required_if:content_type,layout|nullable|in:left,center',
        ]);

        DB::beginTransaction();
        try {
            // ユーザーを作成
            $user = User::create([
                'user_type' => $validated['user_type'],
                'name' => $validated['name'],
                'furigana' => $validated['furigana'],
                'student_number' => $validated['student_number'] ?? null,
                'company_name' => $validated['company_name'] ?? null,
                'email' => $validated['email'],
                'payment_location' => $validated['payment_location'],
            ]);

            // 広告を作成
            $advertisementData = [
                'user_id' => $user->id,
                'name' => $validated['ad_name'],
                'content_type' => $validated['content_type'],
                'approval_status' => 'pending',
            ];

            if ($validated['content_type'] === 'upload') {
                $file = $request->file('file');
                $path = $file->store('advertisements', 'public');
                
                $advertisementData['file_type'] = $validated['file_type'];
                $advertisementData['file_path'] = $path;
            } else {
                $layoutImage = $request->file('layout_image');
                $path = $layoutImage->store('layouts', 'public');
                
                $advertisementData['layout_image'] = $path;
                $advertisementData['layout_location'] = $validated['layout_location'];
                $advertisementData['layout_comment'] = $validated['layout_comment'];
                $advertisementData['layout_type'] = $validated['layout_type'];
                $advertisementData['layout_qr_data'] = $validated['layout_qr_data'] ?? null;
                $advertisementData['text_align'] = $validated['text_align'] ?? 'left';
            }

            $advertisement = Advertisement::create($advertisementData);

            // 選択されたポジションに広告を割り当て
            $positionIds = [];
            foreach ($validated['positions'] as $index => $positionId) {
                $advertisement->positions()->attach($positionId, [
                    'display_order' => $index,
                    'is_active' => true,
                ]);
                $positionIds[] = $positionId;
            }

            DB::commit();

            // 注意: ユーザーが作成した広告は「承認待ち」状態のため、サイネージには表示されません
            // 承認時にPusherイベントが発行され、その時にサイネージに反映されます
            // ここでのイベントは、将来的に管理画面への通知などに使用できます

            return redirect()->route('register.success')->with('success', '登録が完了しました。承認をお待ちください。');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => '登録に失敗しました。もう一度お試しください。'])->withInput();
        }
    }

    /**
     * 登録完了画面
     */
    public function registerSuccess()
    {
        return view('register-success');
    }
}
