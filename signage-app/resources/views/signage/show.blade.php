<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $position->name }} - デジタルサイネージ</title>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            background: #000;
        }
        .slide {
            display: none;
            width: 100vw;
            height: 100vh;
            object-fit: contain;
        }
        .slide.active {
            display: block;
        }
    </style>
</head>
<body>
    <div id="app">
        <!-- スライドショー -->
        <div class="slides">
            <template v-for="(ad, index) in advertisements" :key="ad.id">
                <!-- アップロード広告 -->
                <template v-if="ad.content_type === 'upload'">
                    <img 
                        v-if="ad.file_type === 'image'"
                        :src="`/signage/{{ $position->url_token }}/file/${ad.file_path}`" 
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        alt="広告"
                    >
                    <!-- 予約配信の動画（ループあり・同期再生） -->
                    <video 
                        v-else-if="ad.is_scheduled"
                        :src="`/signage/{{ $position->url_token }}/file/${ad.file_path}`"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        :ref="`video-${ad.id}`"
                        loop
                        playsinline
                        preload="auto"
                        type="video/mp4"
                        @timeupdate="handleVideoTimeUpdate(ad, $event)"
                        @loadeddata="(e) => syncVideo(e, ad)"
                    ></video>
                    <!-- 通常の動画 -->
                    <video 
                        v-else
                        :src="`/signage/{{ $position->url_token }}/file/${ad.file_path}`"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        playsinline
                        preload="auto"
                        type="video/mp4"
                        @ended="handleNormalVideoEnd(ad, index)"
                    ></video>
                </template>
                
                <!-- レイアウト広告 -->
                <template v-else-if="ad.content_type === 'layout'">
                    <!-- タイプ1: 左右配置（画像左、テキスト右） -->
                    <div 
                        v-if="ad.layout_type == 'type1'"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        style="height: 100vh;"
                    >
                        <div style="display: flex; height: 100vh;">
                            <!-- 左側：画像（紺色背景） -->
                            <div style="flex: 0 0 45%; display: flex; align-items: center; justify-content: center; background: #1e3a5f; padding: 60px 40px;">
                                <img v-if="ad.layout_image" :src="`/signage/{{ $position->url_token }}/file/${ad.layout_image}`" style="max-width: 100%; max-height: 90vh; object-fit: contain; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
                            </div>
                            
                            <!-- 右側：タイトルとコメント（白背景） -->
                            <div :style="`flex: 1; display: flex; flex-direction: column; justify-content: center; padding: 60px 5vw; background: #ffffff; align-items: ${getAlignItems(ad.text_align)};`">
                                <h2 :style="`font-size: 5rem; font-weight: bold; margin-bottom: 40px; color: #212529; text-align: ${ad.text_align || 'left'};`" v-html="ad.layout_location"></h2>
                                <p :style="`font-size: 2rem; color: #495057; line-height: 0.7; white-space: pre-wrap; text-align: ${ad.text_align || 'left'}; margin-bottom: 40px;`" v-html="formatComment(ad.layout_comment)"></p>
                                <div v-if="ad.layout_qr_svg" style="background: white; padding: 20px; border-radius: 15px; margin-top: 20px; border: 2px solid #dee2e6;" v-html="ad.layout_qr_svg"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- タイプ2: 縦配置 -->
                    <div 
                        v-else-if="ad.layout_type == 'type2'"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 100vh;"
                    >
                        <div :style="`display: flex; flex-direction: column; align-items: ${getAlignItems(ad.text_align)}; justify-content: center; height: 100vh; color: white; padding: 50px 80px;`">
                            <img v-if="ad.layout_image" :src="`/signage/{{ $position->url_token }}/file/${ad.layout_image}`" style="max-width: 60%; max-height: 40vh; object-fit: contain; margin-bottom: 40px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
                            <h2 :style="`font-size: 4rem; font-weight: bold; margin-bottom: 30px; text-align: ${ad.text_align || 'left'};`" v-html="ad.layout_location"></h2>
                            <p :style="`font-size: 1.8rem; text-align: ${ad.text_align || 'left'}; max-width: 800px; margin-bottom: 30px; white-space: pre-wrap; line-height: 0.7;`" v-html="formatComment(ad.layout_comment)"></p>
                            <div v-if="ad.layout_qr_svg" style="background: white; padding: 20px; border-radius: 15px; margin-top: 20px;" v-html="ad.layout_qr_svg"></div>
                        </div>
                    </div>
                    
                    <!-- タイプ3: 全画面:画像 + 半透明テキスト -->
                    <div 
                        v-else-if="ad.layout_type == 'type3'"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        style="position: relative; height: 100vh; overflow: hidden; background: #000;"
                    >
                        <img v-if="ad.layout_image" :src="`/signage/{{ $position->url_token }}/file/${ad.layout_image}`" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: contain;">
                        <div :style="`position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; flex-direction: column; align-items: ${getAlignItems(ad.text_align)}; justify-content: center; padding: 60px 80px;`">
                            <h2 :style="`font-size: 6rem; font-weight: bold; margin-bottom: 40px; color: white; text-align: ${ad.text_align || 'left'}; text-shadow: 2px 2px 10px rgba(0,0,0,0.8);`" v-html="ad.layout_location"></h2>
                            <p :style="`font-size: 2.5rem; color: white; text-align: ${ad.text_align || 'left'}; max-width: 900px; margin-bottom: 40px; text-shadow: 2px 2px 8px rgba(0,0,0,0.8); white-space: pre-wrap; line-height: 0.7;`" v-html="formatComment(ad.layout_comment)"></p>
                            <div v-if="ad.layout_qr_svg" style="background: white; padding: 25px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); margin-top: 20px;" v-html="ad.layout_qr_svg"></div>
                        </div>
                    </div>
                    
                    <!-- 警告レイアウト（管理者専用） -->
                    <div 
                        v-else-if="ad.layout_type == 'type_alert'"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); height: 100vh; position: relative; overflow: hidden;"
                    >
                        <div :style="`display: flex; flex-direction: column; align-items: ${getAlignItems(ad.text_align)}; justify-content: center; height: 100vh; color: white; padding: 60px 100px;`">
                            <div style="font-size: 10rem; font-weight: 900; margin-bottom: 60px; text-align: center; letter-spacing: 0.05em; text-shadow: 3px 3px 15px rgba(0,0,0,0.7);">
                                警告
                            </div>
                            <h2 :style="`font-size: 6rem; font-weight: 900; margin-bottom: 60px; text-align: ${ad.text_align || 'center'}; text-shadow: 3px 3px 15px rgba(0,0,0,0.7); letter-spacing: 0.02em; border-bottom: 5px solid white; padding-bottom: 30px; max-width: 1200px;`" v-html="ad.layout_location"></h2>
                            <p :style="`font-size: 3.5rem; text-align: ${ad.text_align || 'center'}; max-width: 1200px; margin-bottom: 60px; white-space: pre-wrap; line-height: 0.7; text-shadow: 2px 2px 10px rgba(0,0,0,0.7); font-weight: 700;`" v-html="formatComment(ad.layout_comment)"></p>
                            <div v-if="ad.layout_qr_svg" style="background: white; padding: 30px; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.6); margin-top: 30px; border: 5px solid #ffeb3b;" v-html="ad.layout_qr_svg"></div>
                        </div>
                    </div>
                    
                    <!-- ニュースレイアウト -->
                    <div 
                        v-else-if="ad.layout_type == 'type_news'"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        style="background: #ffffff; height: 100vh; position: relative; overflow: hidden;"
                    >
                        <div style="display: flex; height: 100vh; padding: 60px 80px;">
                            <!-- 左側：画像 -->
                            <div style="flex: 0 0 45%; display: flex; align-items: center; justify-content: center; padding-right: 50px;">
                                <img v-if="ad.layout_image" :src="`/signage/{{ $position->url_token }}/file/${ad.layout_image}`" style="max-width: 100%; max-height: 90vh; object-fit: contain; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
                            </div>
                            
                            <!-- 右側：タイトルと長文 -->
                            <div style="flex: 1; display: flex; flex-direction: column; justify-content: center; padding: 6vh 5vw; position: relative; overflow: hidden;">
                                <div style="background: #f8f9fa; padding: 1.5vh 2vw; border-left: 0.8vw solid #007bff; margin-bottom: 2.5vh; border-radius: 5px;">
                                    <span style="font-size: 2.5vh; color: #007bff; font-weight: 600; letter-spacing: 0.1em;">NEWS</span>
                                </div>
                                <h2 :style="`font-size: 5vh; font-weight: 700; margin-bottom: 3vh; color: #212529; line-height: 1.2; text-align: ${ad.text_align || 'left'};`" v-html="ad.layout_location"></h2>
                                <div :style="`font-size: 2.5vh; color: #495057; line-height: 1.2; text-align: ${ad.text_align || 'left'}; white-space: pre-wrap; padding-right: ${ad.layout_qr_svg ? '12vw' : '0'};`" v-html="formatComment(ad.layout_comment)"></div>
                                <div v-if="ad.layout_qr_svg" style="position: absolute; right: 3vw; bottom: 6vh;">
                                    <div style="display: inline-block; background: white; padding: 2vh; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: 3px solid #007bff;" v-html="ad.layout_qr_svg"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 動画レイアウト（管理者専用） -->
                    <div 
                        v-else-if="ad.layout_type == 'type_video'"
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        :data-layout-video="true"
                        style="background: #ffffff; height: 100vh; position: relative; overflow: hidden;"
                    >
                        <div style="display: flex; height: 100vh; padding: 60px 80px;">
                            <!-- 左側：動画 -->
                            <div style="flex: 0 0 50%; display: flex; align-items: center; justify-content: center; padding-right: 50px; background: #000;">
                                <video v-if="ad.layout_video" :src="`/signage/{{ $position->url_token }}/file/${ad.layout_video}`" loop muted playsinline style="max-width: 100%; max-height: 90vh; object-fit: contain; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);" :data-video-id="`layout-video-${ad.id}`"></video>
                            </div>
                            
                            <!-- 右側：タイトルとコメント -->
                            <div :style="`flex: 1; display: flex; flex-direction: column; justify-content: center; padding: 6vh 5vw; position: relative; overflow: hidden; align-items: ${getAlignItems(ad.text_align)};`">
                                <h2 :style="`font-size: 5vh; font-weight: 700; margin-bottom: 3vh; color: #212529; line-height: 1.2; text-align: ${ad.text_align || 'left'};`" v-html="ad.layout_location"></h2>
                                <div :style="`font-size: 2.5vh; color: #495057; line-height: 1.2; text-align: ${ad.text_align || 'left'}; white-space: pre-wrap; padding-right: ${ad.layout_qr_svg ? '12vw' : '0'};`" v-html="formatComment(ad.layout_comment)"></div>
                                <div v-if="ad.layout_qr_svg" style="position: absolute; right: 3vw; bottom: 6vh;">
                                    <div style="display: inline-block; background: white; padding: 2vh; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: 3px solid #007bff;" v-html="ad.layout_qr_svg"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- その他のレイアウトタイプ（フォールバック） -->
                    <div 
                        v-else
                        :class="['slide', { active: index === currentSlide }]"
                        :data-ad-id="ad.id"
                        style="background: #f0f0f0; display: flex; align-items: center; justify-content: center; height: 100vh;"
                    >
                        <p style="font-size: 2rem; color: #666;">未対応のレイアウトタイプ</p>
                    </div>
                </template>
            </template>
        </div>
    </div>
    
    <script>
        const { createApp, ref, computed, onMounted, onUnmounted, nextTick } = Vue;
        
        createApp({
            setup() {
                // リアクティブな状態（QRコードSVGと表示時間を追加）
                const advertisements = ref(@json($adsData));
                const currentSlide = ref(0);
                const slideCount = ref(0);
                const urlToken = '{{ $position->url_token }}';
                
                let slideInterval = null;
                const isPageVisible = ref(true); // ページの表示状態
                let pausedVideos = []; // 一時停止した動画のリスト
                let heartbeatInterval = null; // ハートビート送信用タイマー
                let scheduledCheckInterval = null; // 予約配信チェック用タイマー
                let nextScheduledTimer = null; // 次の予約配信開始タイマー
                let lastPlayCountTime = {}; // 各動画の最後の再生回数カウント時刻
                
                // 計算プロパティ
                const totalSlides = computed(() => advertisements.value.length);
                
                // メソッド
                const getAlignItems = (textAlign) => {
                    return textAlign === 'center' ? 'center' : 'flex-start';
                };
                
                const formatComment = (comment) => {
                    return comment ? comment.replace(/\n/g, '<br>') : '';
                };
                
                const nextSlide = () => {
                    const slides = document.querySelectorAll('.slide');
                    
                    // 現在のスライドを非表示
                    if (slides[currentSlide.value]) {
                        slides[currentSlide.value].classList.remove('active');
                        
                        // 動画の場合は一時停止
                        if (slides[currentSlide.value].tagName === 'VIDEO') {
                            const video = slides[currentSlide.value];
                            video.pause();
                            video.currentTime = 0;
                            
                            // 予約配信動画の同期インターバルはクリアしない（継続する）
                            // 非表示の間は自動的にスキップされる
                        }
                        
                        // 動画レイアウトの場合は、内部の動画を一時停止
                        if (slides[currentSlide.value].getAttribute('data-layout-video')) {
                            const video = slides[currentSlide.value].querySelector('video');
                            if (video) {
                                video.pause();
                                video.currentTime = 0;
                            }
                        }
                    }
                    
                    // すべての広告を1周表示したら広告データを更新
                    if (slideCount.value >= totalSlides.value) {
                        updateAdvertisements();
                        slideCount.value = 0;
                    }
                    
                    // 次のスライドへ
                    currentSlide.value = (currentSlide.value + 1) % totalSlides.value;
                    slideCount.value++;
                    
                    // 新しいスライドを表示
                    if (slides[currentSlide.value]) {
                        slides[currentSlide.value].classList.add('active');
                        
                        // 動画の場合は再生
                        if (slides[currentSlide.value].tagName === 'VIDEO') {
                            const video = slides[currentSlide.value];
                            const adId = video.getAttribute('data-ad-id');
                            const ad = advertisements.value.find(a => a.id == adId);
                            
                            // 予約配信動画は@loadeddataイベントで自動再生されるのでここではスキップ
                            if (!ad || !ad.is_scheduled) {
                                // 通常の動画のみ再生
                                video.muted = true;
                                video.play().then(() => {
                                    video.muted = false;
                                }).catch(e => console.error('動画再生エラー:', e));
                            }
                        }
                        
                        // 動画レイアウトの場合は、内部の動画を再生
                        if (slides[currentSlide.value].getAttribute('data-layout-video')) {
                            const video = slides[currentSlide.value].querySelector('video');
                            if (video) {
                                video.currentTime = 0;
                                video.muted = true;
                                video.play().then(() => {
                                    video.muted = false;
                                }).catch(e => console.error('レイアウト動画再生エラー:', e));
                            }
                        }
                    }
                    
                    // 次の広告の表示時間を取得してスケジュール
                    scheduleNextSlide();
                };
                
                const scheduleNextSlide = () => {
                    if (slideInterval) {
                        clearTimeout(slideInterval);
                    }
                    
                    if (totalSlides.value > 0) {
                        const currentAd = advertisements.value[currentSlide.value];
                        
                        // すべての動画の場合はタイマーを設定しない（@endedイベントで次に進む）
                        if (currentAd && currentAd.content_type === 'upload' && currentAd.file_type === 'video') {
                            return;
                        }
                        
                        // 画像・レイアウトの場合のみタイマーを設定
                        const duration = currentAd ? currentAd.display_duration * 1000 : 10000;
                        slideInterval = setTimeout(nextSlide, duration);
                    }
                };
                
                const startSlideshow = () => {
                    if (slideInterval) {
                        clearTimeout(slideInterval);
                    }
                    
                    // すべてのスライドを非表示にし、現在のスライドだけを表示
                    const slides = document.querySelectorAll('.slide');
                    slides.forEach((slide, index) => {
                        if (index === currentSlide.value) {
                            slide.classList.add('active');
                        } else {
                            slide.classList.remove('active');
                            
                            // 非表示のスライドの動画を停止
                            if (slide.tagName === 'VIDEO') {
                                slide.pause();
                                slide.currentTime = 0;
                            } else if (slide.getAttribute('data-layout-video')) {
                                const video = slide.querySelector('video');
                                if (video) {
                                    video.pause();
                                    video.currentTime = 0;
                                }
                            }
                        }
                    });
                    
                    // 現在のスライドが動画の場合は再生開始
                    if (slides[currentSlide.value] && slides[currentSlide.value].tagName === 'VIDEO') {
                        const video = slides[currentSlide.value];
                        const adId = video.getAttribute('data-ad-id');
                        const ad = advertisements.value.find(a => a.id == adId);
                        
                        // 予約配信動画は@loadeddataイベントで自動再生されるのでここではスキップ
                        if (!ad || !ad.is_scheduled) {
                            // 通常の動画のみ再生
                            video.muted = true;
                            video.play().then(() => {
                                video.muted = false;
                            }).catch(e => console.error('動画再生エラー:', e));
                        }
                    }
                    
                    // 現在のスライドが動画レイアウトの場合は、内部の動画を再生
                    if (slides[currentSlide.value] && slides[currentSlide.value].getAttribute('data-layout-video')) {
                        const video = slides[currentSlide.value].querySelector('video');
                        if (video) {
                            video.currentTime = 0;
                            video.muted = true;
                            video.play().then(() => {
                                video.muted = false;
                            }).catch(e => console.error('レイアウト動画再生エラー:', e));
                        }
                    }
                    
                    if (totalSlides.value > 1) {
                        scheduleNextSlide();
                    }
                    // 広告が1つしかない場合でも、Pusherのリアルタイム更新に任せる
                };
                
                const updateAdvertisements = async () => {
                    try {
                        const response = await fetch(`/signage/${urlToken}/data`);
                        const data = await response.json();
                        
                        // 広告が0件の場合はno-contentページに遷移
                        if (!data.advertisements || data.advertisements.length === 0) {
                            window.location.reload();
                            return;
                        }
                        
                        // 広告IDリストと表示時間を比較
                        const currentAdIds = advertisements.value.map(ad => ad.id.toString());
                        const newAdIds = data.advertisements.map(ad => ad.id.toString());
                        
                        // 現在表示中の広告の表示時間を記録
                        const currentAd = advertisements.value[currentSlide.value];
                        const currentAdId = currentAd ? currentAd.id : null;
                        const oldDuration = currentAd ? currentAd.display_duration : null;
                        
                        // 広告データを常に更新（編集内容を反映）
                        advertisements.value = data.advertisements;
                        
                        // 新しく現在表示中の広告の表示時間
                        const newCurrentAd = advertisements.value[currentSlide.value];
                        const newDuration = newCurrentAd ? newCurrentAd.display_duration : null;
                        
                        // 広告の数や順序が変更されている場合
                        if (JSON.stringify(currentAdIds) !== JSON.stringify(newAdIds)) {
                            // 現在表示中の広告が新しいリストに存在するか確認
                            const newIndex = advertisements.value.findIndex(ad => ad.id === currentAdId);
                            
                            if (newIndex !== -1) {
                                // 同じ広告が存在する場合は、その位置に移動
                                currentSlide.value = newIndex;
                                console.log(`現在の広告が新しいリストのインデックス ${newIndex} に存在します`);
                            } else {
                                // 現在の広告が削除された場合
                                if (currentSlide.value >= advertisements.value.length) {
                                    // 現在のインデックスが範囲外の場合は、最後の広告に移動
                                    currentSlide.value = Math.max(0, advertisements.value.length - 1);
                                    console.log(`現在の広告が削除されました。最後の広告（インデックス ${currentSlide.value}）に移動します`);
                                } else {
                                    // 現在のインデックスが有効な場合は、そのまま維持（次の広告が表示される）
                                    console.log(`現在の広告が削除されました。インデックス ${currentSlide.value} の広告を表示します`);
                                }
                            }
                            
                            // DOMの更新を待ってからスライドショーを再開
                            nextTick(() => {
                                startSlideshow();
                            });
                        } else if (oldDuration !== newDuration && totalSlides.value > 1) {
                            // 表示時間が変更された場合は次のスライドを再スケジュール
                            scheduleNextSlide();
                        }
                    } catch (error) {
                        // 広告データ取得エラー（静かに失敗）
                    }
                };
                
                // ライフサイクルフック
                onMounted(() => {
                    startSlideshow();
                    
                    // Page Visibility APIのイベントリスナーを追加
                    document.addEventListener('visibilitychange', handleVisibilityChange);
                    console.log('Page Visibility API 監視開始');
                    
                    // ハートビートを開始
                    startHeartbeat();
                    console.log('ハートビート送信開始');
                    
                    // 予約配信の定期チェックを開始
                    startScheduledCheck();
                    console.log('予約配信のリアルタイム監視を開始しました');
                    
                    // Pusherでリアルタイム更新を受信
                    try {
                        const pusher = new Pusher('{{ config('broadcasting.connections.pusher.key') }}', {
                            cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
                            encrypted: true
                        });
                        
                        const channel = pusher.subscribe('position.{{ $position->id }}');
                        
                        channel.bind('advertisement.updated', function(data) {
                            console.log('広告更新通知を受信:', data);
                            // 広告リストを更新
                            updateAdvertisements();
                        });
                        
                        console.log('Pusherリアルタイム更新を開始しました');
                    } catch (error) {
                        console.error('Pusher初期化エラー:', error);
                    }
                });
                
                onUnmounted(() => {
                    if (slideInterval) {
                        clearTimeout(slideInterval);
                    }
                    
                    // Page Visibility APIのイベントリスナーを削除
                    document.removeEventListener('visibilitychange', handleVisibilityChange);
                    
                    // ハートビートを停止
                    if (heartbeatInterval) {
                        clearInterval(heartbeatInterval);
                    }
                    
                    // 予約配信チェックを停止
                    if (scheduledCheckInterval) {
                        clearInterval(scheduledCheckInterval);
                    }
                    
                    // 予約配信開始タイマーを停止
                    if (nextScheduledTimer) {
                        clearTimeout(nextScheduledTimer);
                    }
                });
                
                // 予約配信動画の同期再生（軽量版：初期同期のみ）
                const syncVideo = async (event, ad) => {
                    const video = event.target;
                    
                    try {
                        console.log('予約配信動画のロード完了:', ad.id);
                        
                        // activeクラスがついている（表示中の）動画のみ再生
                        if (!video.classList.contains('active')) {
                            console.log('非表示の動画なのでスキップ');
                            return;
                        }
                        
                        console.log('予約配信動画の同期開始:', ad.id);
                        
                        // サーバー時刻を1回だけ取得（軽量化）
                        const response = await fetch('/signage/server-time');
                        const data = await response.json();
                        const serverTime = data.timestamp_ms || (data.timestamp * 1000);
                        
                        // 配信開始時刻からの経過時間を計算
                        const startTimestamp = new Date(ad.scheduled_start_at).getTime();
                        const elapsedMs = serverTime - startTimestamp;
                        const elapsedSeconds = elapsedMs / 1000;
                        
                        const videoDuration = video.duration;
                        console.log('動画時間:', videoDuration, '秒, 経過時間:', elapsedSeconds.toFixed(2), '秒');
                        
                        if (videoDuration > 0 && elapsedSeconds >= 0) {
                            // 初期再生位置を設定（経過時間を動画の長さで割った余り）
                            const currentPosition = elapsedSeconds % videoDuration;
                            video.currentTime = currentPosition;
                            console.log('再生開始位置:', currentPosition.toFixed(2), '秒');
                        }
                        
                        // 動画を再生（定期補正なし）
                        // 自動再生ポリシー対策：最初はミュート状態で再生
                        video.muted = true;
                        await video.play();
                        video.muted = false; // 再生開始後に音を出す
                        console.log('動画再生開始（同期補正なし）');
                        
                    } catch (error) {
                        console.error('同期エラー:', error);
                        // エラー時は先頭から再生
                        try {
                            video.currentTime = 0;
                            video.muted = true; // ミュートで再生試行
                            await video.play();
                            video.muted = false; // 再生開始後に音を出す
                            console.log('フォールバック: 先頭から再生');
                        } catch (playError) {
                            console.error('動画再生失敗:', playError);
                        }
                    }
                };

                // 通常の動画が終了したときの処理
                const handleNormalVideoEnd = (ad, index) => {
                    // 現在表示中の動画の場合のみ次のスライドに進む
                    if (index === currentSlide.value) {
                        // タイマーをキャンセル（動画終了で進むため不要）
                        if (slideInterval) {
                            clearTimeout(slideInterval);
                        }
                        // 次のスライドへ
                        nextSlide();
                    }
                };
                
                // 予約配信動画の再生時間を監視して、1周ごとに再生回数をカウント
                const handleVideoTimeUpdate = async (ad, event) => {
                    const video = event.target;
                    
                    // ページが非表示の時はカウントしない
                    if (!isPageVisible.value) {
                        return;
                    }
                    
                    // アクティブな動画のみ処理
                    if (!video.classList.contains('active')) {
                        return;
                    }
                    
                    // 動画が終わりに近い（最後の1秒）かチェック
                    const timeRemaining = video.duration - video.currentTime;
                    
                    // 動画の最後の0.5秒で、まだカウントしていない場合
                    if (timeRemaining < 0.5 && (!lastPlayCountTime[ad.id] || Date.now() - lastPlayCountTime[ad.id] > 1000)) {
                        lastPlayCountTime[ad.id] = Date.now();
                        
                        console.log('動画1周完了。再生回数をカウントします。');
                        
                        try {
                            const response = await fetch(`/signage/advertisement/${ad.id}/play-count`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                }
                            });
                            
                            const result = await response.json();
                            if (result.success) {
                                console.log(`再生回数更新: ${result.actual_play_count}/${result.scheduled_play_count}`);
                                
                                // 再生回数が上限に達したかチェック
                                if (result.actual_play_count >= result.scheduled_play_count) {
                                    console.log('目標再生回数に到達しました。広告リストを更新します。');
                                    // 動画を停止
                                    video.pause();
                                    // 広告リストを更新
                                    updateAdvertisements();
                                }
                            }
                        } catch (error) {
                            console.error('再生回数のカウントエラー:', error);
                        }
                    }
                };
                
                // Page Visibility APIのハンドラー
                const handleVisibilityChange = () => {
                    isPageVisible.value = !document.hidden;
                    
                    console.log(`ページ表示状態: ${isPageVisible.value ? '表示' : '非表示'}`);
                    
                    const videos = document.querySelectorAll('video');
                    
                    if (document.hidden) {
                        // ページが非表示になった時、すべての動画を一時停止
                        pausedVideos = [];
                        videos.forEach(video => {
                            if (!video.paused) {
                                video.pause();
                                pausedVideos.push(video);
                                console.log('動画を一時停止しました');
                            }
                        });
                    } else {
                        // ページが表示された時、一時停止した動画を再開
                        pausedVideos.forEach(video => {
                            video.muted = true;
                            video.play().then(() => {
                                video.muted = false;
                                console.log('動画を再開しました');
                            }).catch(e => {
                                console.error('動画再開エラー:', e);
                            });
                        });
                        pausedVideos = [];
                    }
                };
                
                // ハートビート送信（生存確認）
                const sendHeartbeat = async () => {
                    try {
                        await fetch(`/signage/${urlToken}/heartbeat`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        });
                    } catch (error) {
                        console.error('ハートビート送信エラー:', error);
                    }
                };
                
                // ハートビートの開始
                const startHeartbeat = () => {
                    // 即座に1回送信
                    sendHeartbeat();
                    
                    // 60秒ごとに送信
                    heartbeatInterval = setInterval(() => {
                        sendHeartbeat();
                    }, 60000); // 60秒
                };
                
                // 予約配信の開始を定期的にチェック（バックアップ）
                const startScheduledCheck = () => {
                    // 即座に1回チェック
                    checkScheduledAdvertisements();
                    
                    // 60秒ごとにチェック（リアルタイムタイマーのバックアップ）
                    scheduledCheckInterval = setInterval(() => {
                        checkScheduledAdvertisements();
                    }, 60000); // 60秒
                };
                
                // 予約配信の広告をチェック
                const checkScheduledAdvertisements = async () => {
                    try {
                        const response = await fetch(`/signage/${urlToken}/data`);
                        const data = await response.json();
                        
                        if (!data.advertisements || data.advertisements.length === 0) {
                            // 広告がない場合は、現在も広告がないかチェック
                            if (advertisements.value.length > 0) {
                                // 広告が削除された
                                console.log('すべての広告が削除されました。ページをリロードします。');
                                window.location.reload();
                            }
                            return;
                        }
                        
                        // 広告IDリストを比較
                        const currentAdIds = advertisements.value.map(ad => ad.id.toString()).sort();
                        const newAdIds = data.advertisements.map(ad => ad.id.toString()).sort();
                        
                        // 広告リストが変更された場合
                        if (JSON.stringify(currentAdIds) !== JSON.stringify(newAdIds)) {
                            console.log('予約配信が開始されたか、広告リストが変更されました。広告を更新します。');
                            updateAdvertisements();
                        }
                        
                        // 次の予約配信の開始をスケジュール
                        scheduleNextScheduledStart(data);
                    } catch (error) {
                        console.error('予約配信チェックエラー:', error);
                    }
                };
                
                // 次の予約配信の開始タイマーをセット
                const scheduleNextScheduledStart = async (data) => {
                    // 既存のタイマーをクリア
                    if (nextScheduledTimer) {
                        clearTimeout(nextScheduledTimer);
                        nextScheduledTimer = null;
                    }
                    
                    try {
                        // サーバー時刻を取得
                        const timeResponse = await fetch('/signage/server-time');
                        const timeData = await timeResponse.json();
                        const serverTime = timeData.timestamp_ms || (timeData.timestamp * 1000);
                        
                        // すべての予約配信から、まだ開始していない最も近い開始時刻を見つける
                        let nearestStartTime = null;
                        
                        // upcoming_scheduledから今後開始される予約配信を取得
                        if (data && data.upcoming_scheduled && data.upcoming_scheduled.length > 0) {
                            data.upcoming_scheduled.forEach(ad => {
                                if (ad.scheduled_start_at) {
                                    const startTime = new Date(ad.scheduled_start_at).getTime();
                                    if (!nearestStartTime || startTime < nearestStartTime) {
                                        nearestStartTime = startTime;
                                    }
                                }
                            });
                        }
                        
                        if (nearestStartTime) {
                            const delay = Math.max(0, nearestStartTime - serverTime);
                            const delaySeconds = Math.round(delay / 1000);
                            
                            if (delaySeconds <= 0) {
                                // 既に開始時刻を過ぎている場合は即座に更新
                                console.log('予約配信の開始時刻を過ぎています。即座に広告を更新します。');
                                updateAdvertisements();
                                checkScheduledAdvertisements();
                            } else {
                                console.log(`次の予約配信開始まで ${delaySeconds} 秒後にタイマーをセットしました`);
                                
                                nextScheduledTimer = setTimeout(() => {
                                    console.log('予約配信の開始時刻になりました。広告を更新します。');
                                    updateAdvertisements();
                                    // 更新後、次の予約配信をチェック
                                    checkScheduledAdvertisements();
                                }, delay);
                            }
                        } else {
                            console.log('今後開始される予約配信はありません');
                        }
                    } catch (error) {
                        console.error('予約配信タイマー設定エラー:', error);
                    }
                };
                
                return {
                    advertisements,
                    currentSlide,
                    getAlignItems,
                    formatComment,
                    syncVideo,
                    handleNormalVideoEnd,
                    handleVideoTimeUpdate
                };
            }
        }).mount('#app');
    </script>
</body>
</html>

