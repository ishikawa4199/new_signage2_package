<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $position->name }} - デジタルサイネージ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        .pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .5; }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-500 to-purple-600">
    <div class="h-screen flex items-center justify-center">
        <div class="text-center text-white px-8">
            <h1 class="text-6xl font-bold mb-6">{{ $position->name }}</h1>
            <p class="text-2xl mb-4">現在表示可能な広告がありません</p>
            <p class="text-lg opacity-75">しばらくお待ちください</p>
            <div class="mt-8 flex justify-center">
                <div class="pulse w-3 h-3 bg-white rounded-full mx-1"></div>
                <div class="pulse w-3 h-3 bg-white rounded-full mx-1" style="animation-delay: 0.2s;"></div>
                <div class="pulse w-3 h-3 bg-white rounded-full mx-1" style="animation-delay: 0.4s;"></div>
            </div>
        </div>
    </div>
    
    <script>
        const urlToken = '{{ $position->url_token }}';
        
        // 広告の存在確認
        async function checkAdvertisements() {
            try {
                const response = await fetch(`/signage/${urlToken}/data`);
                const data = await response.json();
                
                // 広告が追加されたらすぐにリロード
                if (data.advertisements && data.advertisements.length > 0) {
                    console.log('広告が追加されました。ページをリロードします。');
                    location.reload();
                }
            } catch (error) {
                console.error('広告チェックエラー:', error);
            }
        }
        
        // 5秒ごとに広告の存在を確認（バックアップ）
        setInterval(checkAdvertisements, 5000);
        
        // Pusherでリアルタイム更新を受信
        try {
            const pusher = new Pusher('{{ config('broadcasting.connections.pusher.key') }}', {
                cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
                encrypted: true
            });
            
            const channel = pusher.subscribe('position.{{ $position->id }}');
            
            channel.bind('advertisement.updated', function(data) {
                console.log('広告更新通知を受信:', data);
                // 即座にリロード
                location.reload();
            });
            
            console.log('Pusherリアルタイム更新を開始しました');
        } catch (error) {
            console.error('Pusher初期化エラー:', error);
        }
    </script>
</body>
</html>

