<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>幸运抽奖</title>
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --primary: #6366f1; --gold: #f59e0b; }
        body { background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%); min-height: 100vh; font-family: system-ui, sans-serif; }
        .lottery-container { max-width: 600px; margin: 0 auto; padding: 2rem 1rem; }
        .lottery-title { color: #fff; text-align: center; font-size: 2rem; font-weight: 800; margin-bottom: .5rem; text-shadow: 0 2px 10px rgba(0,0,0,.3); }
        .lottery-subtitle { color: rgba(255,255,255,.7); text-align: center; margin-bottom: 2rem; font-size: .9rem; }

        .prize-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 2rem; }
        .prize-cell {
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
            border-radius: 12px; padding: 1rem .5rem; text-align: center;
            transition: all .3s ease; backdrop-filter: blur(10px);
        }
        .prize-cell.highlight { background: rgba(245, 158, 11, .3); border-color: var(--gold); transform: scale(1.05); }
        .prize-cell .prize-icon { font-size: 1.8rem; margin-bottom: .4rem; }
        .prize-cell .prize-name { color: #fff; font-size: .8rem; font-weight: 500; }
        .prize-cell .prize-stock { color: rgba(255,255,255,.5); font-size: .7rem; margin-top: .2rem; }

        .draw-btn-wrap { text-align: center; margin: 2rem 0; }
        #drawBtn {
            width: 160px; height: 160px; border-radius: 50%;
            background: linear-gradient(145deg, #f59e0b, #d97706);
            border: 4px solid rgba(255,255,255,.3);
            color: #fff; font-size: 1.3rem; font-weight: 800;
            cursor: pointer; transition: all .2s;
            box-shadow: 0 8px 30px rgba(245,158,11,.4);
            position: relative; overflow: hidden;
        }
        #drawBtn:hover:not(:disabled) { transform: scale(1.05); box-shadow: 0 12px 40px rgba(245,158,11,.6); }
        #drawBtn:active:not(:disabled) { transform: scale(0.95); }
        #drawBtn:disabled { opacity: .6; cursor: not-allowed; transform: none; }
        #drawBtn .spinner { display: none; }
        #drawBtn.loading .spinner { display: inline-block; }
        #drawBtn.loading .btn-text { display: none; }

        .result-area {
            text-align: center; min-height: 60px;
            color: #fff; font-size: 1.1rem; font-weight: 500;
            margin-top: 1.5rem; opacity: 0; transition: opacity .5s;
        }
        .result-area.show { opacity: 1; }
        .result-area.win { color: var(--gold); }
        .result-area.lose { color: rgba(255,255,255,.6); }

        .login-hint { text-align: center; margin-top: 1rem; }
        .login-hint a { color: var(--gold); }

        .cooldown-timer { font-size: .75rem; color: rgba(255,255,255,.5); margin-top: .5rem; text-align: center; }
    </style>
</head>
<body>
<div class="lottery-container">
    <h1 class="lottery-title">Lucky Draw</h1>
    <p class="lottery-subtitle">每日 5 次抽奖机会，试试你的运气！</p>

    {{-- 奖品展示 --}}
    <div class="prize-grid">
        @foreach($prizes as $prize)
        <div class="prize-cell" data-id="{{ $prize->id }}">
            <div class="prize-icon">🎁</div>
            <div class="prize-name">{{ $prize->name }}</div>
            <div class="prize-stock">剩余 {{ $prize->remaining }}</div>
        </div>
        @endforeach
        @for($i = count($prizes); $i < 6; $i++)
        <div class="prize-cell">
            <div class="prize-icon">🍀</div>
            <div class="prize-name">谢谢参与</div>
            <div class="prize-stock">&nbsp;</div>
        </div>
        @endfor
    </div>

    {{-- 抽奖按钮 --}}
    <div class="draw-btn-wrap">
        <button id="drawBtn" @guest disabled @endguest>
            <span class="btn-text">抽奖</span>
            <span class="spinner"><i class="bi bi-arrow-repeat" style="animation: spin 1s linear infinite; display:inline-block;"></i> 抽奖中...</span>
        </button>
    </div>
    <div class="cooldown-timer" id="cooldownTimer"></div>

    @guest
    <div class="login-hint">
        <a href="{{ route('admin.login') }}">请先登录</a> 后参与抽奖
    </div>
    @endguest

    {{-- 结果展示 --}}
    <div class="result-area" id="resultArea"></div>
</div>

<style>@keyframes spin { to { transform: rotate(360deg); } }</style>

<script>
(function() {
    const btn = document.getElementById('drawBtn');
    const resultArea = document.getElementById('resultArea');
    const cooldownTimer = document.getElementById('cooldownTimer');
    const cells = document.querySelectorAll('.prize-cell[data-id]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    let isDrawing = false;      // 防重复点击标志
    let cooldownEnd = 0;        // 冷却结束时间戳
    let cooldownInterval = null;

    // 防重复点击 - 前端冷却 2 秒
    function startCooldown(seconds = 2) {
        cooldownEnd = Date.now() + seconds * 1000;
        btn.disabled = true;
        cooldownInterval = setInterval(() => {
            const remaining = Math.ceil((cooldownEnd - Date.now()) / 1000);
            if (remaining <= 0) {
                clearInterval(cooldownInterval);
                cooldownTimer.textContent = '';
                btn.disabled = false;
                return;
            }
            cooldownTimer.textContent = `${remaining}s 后可再次抽奖`;
        }, 200);
    }

    // 高亮动画
    function animateHighlight(winId) {
        return new Promise(resolve => {
            let count = 0;
            const totalCycles = 12 + Math.floor(Math.random() * 6);
            const allCells = document.querySelectorAll('.prize-cell');
            let idx = 0;
            const interval = setInterval(() => {
                allCells.forEach(c => c.classList.remove('highlight'));
                allCells[idx % allCells.length].classList.add('highlight');
                idx++;
                count++;
                if (count >= totalCycles) {
                    clearInterval(interval);
                    allCells.forEach(c => c.classList.remove('highlight'));
                    if (winId) {
                        const winCell = document.querySelector(`.prize-cell[data-id="${winId}"]`);
                        if (winCell) winCell.classList.add('highlight');
                    }
                    setTimeout(resolve, 300);
                }
            }, 100 + count * 8);
        });
    }

    btn.addEventListener('click', async () => {
        // 防重复点击
        if (isDrawing || btn.disabled) return;
        isDrawing = true;
        btn.disabled = true;
        btn.classList.add('loading');
        resultArea.classList.remove('show', 'win', 'lose');
        resultArea.textContent = '';

        try {
            // 同时发请求 + 播放动画
            const fetchPromise = fetch('{{ route("lottery.draw") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            }).then(r => r.json());

            const [data] = await Promise.all([
                fetchPromise,
                animateHighlight(null), // 先播一轮动画
            ]);

            // 如果中奖了再高亮到对应奖品
            if (data.prize) {
                const winCell = document.querySelector(`.prize-cell[data-id="${data.prize.id}"]`);
                document.querySelectorAll('.prize-cell').forEach(c => c.classList.remove('highlight'));
                if (winCell) winCell.classList.add('highlight');
            }

            // 显示结果
            resultArea.textContent = data.message;
            resultArea.classList.add('show', data.prize ? 'win' : 'lose');

            // 更新剩余库存
            if (data.prize) {
                const stockEl = document.querySelector(`.prize-cell[data-id="${data.prize.id}"] .prize-stock`);
                if (stockEl) {
                    const current = parseInt(stockEl.textContent.replace(/\D/g, '')) || 0;
                    stockEl.textContent = `剩余 ${Math.max(0, current - 1)}`;
                }
            }
        } catch (err) {
            resultArea.textContent = '网络错误，请稍后再试';
            resultArea.classList.add('show', 'lose');
        } finally {
            btn.classList.remove('loading');
            isDrawing = false;
            startCooldown(2);
        }
    });
})();
</script>
</body>
</html>
