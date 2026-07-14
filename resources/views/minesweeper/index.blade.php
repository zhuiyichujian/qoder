<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>扫雷 Minesweeper</title>
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            min-height: 100vh; font-family: system-ui, sans-serif; color: #e2e8f0;
        }
        .game-container { max-width: 1100px; margin: 0 auto; padding: 1.5rem 1rem; }
        .game-title { color: #fff; text-align: center; font-size: 2rem; font-weight: 800; margin-bottom: .25rem; }
        .game-subtitle { color: rgba(255,255,255,.6); text-align: center; margin-bottom: 1.5rem; font-size: .85rem; }

        .card-dark { background: rgba(15, 23, 42, .6); border: 1px solid rgba(255,255,255,.08); border-radius: 14px; backdrop-filter: blur(8px); }
        .card-dark .card-header { background: rgba(255,255,255,.04); border-bottom: 1px solid rgba(255,255,255,.08); color: #fff; font-weight: 600; }
        .card-dark .card-body { color: #cbd5e1; }

        /* 难度切换 */
        .difficulty-btns { text-align: center; margin-bottom: 1rem; }
        .difficulty-btns .btn { margin: 0 .25rem; }

        /* 游戏头部 (雷数 / 计时 / 重开按钮) */
        .game-header {
            display: flex; justify-content: space-between; align-items: center;
            background: #1e293b; border: 2px solid #334155; padding: .6rem 1rem;
            border-radius: 8px; margin-bottom: .75rem; max-width: fit-content; margin-left: auto; margin-right: auto;
        }
        .lcd {
            background: #000; color: #ef4444; font-family: 'DS-Digital', 'Courier New', monospace;
            font-size: 1.5rem; font-weight: 700; padding: .25rem .6rem; border-radius: 4px;
            min-width: 70px; text-align: center; letter-spacing: 2px;
            box-shadow: inset 0 0 8px rgba(239,68,68,.3);
        }
        .smiley {
            width: 48px; height: 48px; border: none; border-radius: 8px;
            background: #fbbf24; font-size: 1.6rem; cursor: pointer;
            transition: transform .1s; margin: 0 1rem;
        }
        .smiley:hover { transform: scale(1.05); }
        .smiley:active { transform: scale(.95); }

        /* 棋盘 */
        .board-wrap { display: flex; justify-content: center; overflow-x: auto; padding-bottom: .5rem; }
        .board {
            display: grid; gap: 0; user-select: none;
            background: #475569; padding: 4px; border-radius: 4px;
        }
        .cell {
            width: 28px; height: 28px; border: 1px solid #334155;
            background: #94a3b8; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .9rem;
            transition: background .1s;
        }
        .cell:hover:not(.revealed) { background: #cbd5e1; }
        .cell.revealed { background: #e2e8f0; cursor: default; color: #0f172a; }
        .cell.revealed.mine { background: #ef4444; color: #fff; }
        .cell.flagged { background: #fbbf24; }
        .cell.flagged::before { content: "🚩"; font-size: .85rem; }

        /* 数字颜色 */
        .cell.n1 { color: #2563eb; }
        .cell.n2 { color: #059669; }
        .cell.n3 { color: #dc2626; }
        .cell.n4 { color: #7c3aed; }
        .cell.n5 { color: #92400e; }
        .cell.n6 { color: #0891b2; }
        .cell.n7 { color: #1f2937; }
        .cell.n8 { color: #4b5563; }

        /* 结果弹层 */
        .result-banner {
            text-align: center; padding: 1rem; margin-top: 1rem;
            border-radius: 10px; font-size: 1.1rem; font-weight: 700;
            display: none;
        }
        .result-banner.show { display: block; }
        .result-banner.win { background: rgba(16,185,129,.15); color: #34d399; border: 1px solid rgba(16,185,129,.4); }
        .result-banner.lose { background: rgba(239,68,68,.15); color: #fca5a5; border: 1px solid rgba(239,68,68,.4); }
        .result-banner.new-best { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; box-shadow: 0 4px 20px rgba(245,158,11,.4); }

        /* 排行榜 / 历史表格 */
        .table-dark-soft { color: #cbd5e1; }
        .table-dark-soft th { background: rgba(255,255,255,.05); color: #94a3b8; font-size: .75rem; text-transform: uppercase; letter-spacing: .5px; border-color: rgba(255,255,255,.08); }
        .table-dark-soft td { border-color: rgba(255,255,255,.05); font-size: .85rem; }
        .rank-1 { color: #fbbf24; font-weight: 700; }
        .rank-2 { color: #d1d5db; font-weight: 600; }
        .rank-3 { color: #f59e0b; font-weight: 600; }

        .best-card {
            background: linear-gradient(135deg, rgba(245,158,11,.15), rgba(239,68,68,.1));
            border: 1px solid rgba(245,158,11,.3);
        }
        .best-score { font-size: 1.6rem; color: #fbbf24; font-weight: 800; }

        .nav-tabs-dark .nav-link { color: #94a3b8; border: none; background: transparent; }
        .nav-tabs-dark .nav-link.active { color: #fff; background: rgba(255,255,255,.06); border-radius: 6px; }
        .nav-tabs-dark { border-bottom: 1px solid rgba(255,255,255,.08); }

        @media (max-width: 768px) {
            .cell { width: 22px; height: 22px; font-size: .75rem; }
        }
    </style>
</head>
<body>
<div class="game-container">
    <h1 class="game-title">💣 扫雷 Minesweeper</h1>
    <p class="game-subtitle">
        左键翻开 · 右键插旗 · 双击数字快速翻开
        @auth · 玩家：<strong class="text-warning">{{ auth()->user()->name }}</strong>
        · <span id="remainInfo">
            @if($isUnlimited)
                <span class="badge bg-success">不限次数</span>
            @else
                今日剩余 <strong class="text-warning" id="remainCount">{{ $remaining }}</strong> 次
            @endif
        </span>
        <a href="/admin/dashboard" class="text-info ms-2">返回后台</a>
        @else
        · <a href="{{ route('admin.login') }}" class="text-warning">登录</a>后可保存历史记录
        @endauth
    </p>

    <div class="row g-3">
        {{-- 左侧：游戏区 --}}
        <div class="col-lg-7">
            <div class="card card-dark">
                <div class="card-body">
                    <div class="difficulty-btns">
                        <button class="btn btn-sm btn-outline-light diff-btn" data-diff="easy">初级 (9×9, 10雷)</button>
                        <button class="btn btn-sm btn-outline-light diff-btn" data-diff="medium">中级 (16×16, 40雷)</button>
                        <button class="btn btn-sm btn-outline-light diff-btn" data-diff="hard">高级 (16×30, 99雷)</button>
                    </div>

                    <div class="game-header">
                        <div class="lcd" id="mineCount">000</div>
                        <button class="smiley" id="smileyBtn" title="重新开始">🙂</button>
                        <div class="lcd" id="timer">000</div>
                    </div>

                    <div class="board-wrap">
                        <div class="board" id="board"></div>
                    </div>

                    <div class="result-banner" id="resultBanner"></div>
                </div>
            </div>

            {{-- 个人最高分 --}}
            @auth
            <div class="card card-dark mt-3 best-card">
                <div class="card-header"><i class="bi bi-trophy-fill"></i> 我的最高分</div>
                <div class="card-body">
                    <div class="row text-center">
                        @foreach(['easy' => '初级', 'medium' => '中级', 'hard' => '高级'] as $diff => $label)
                        <div class="col-4">
                            <div class="text-muted small">{{ $label }}</div>
                            <div class="best-score">{{ $personalBest[$diff] ?? 0 }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endauth
        </div>

        {{-- 右侧：排行榜 + 历史 --}}
        <div class="col-lg-5">
            <div class="card card-dark">
                <div class="card-header">
                    <ul class="nav nav-tabs nav-tabs-dark card-header-tabs">
                        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-leaderboard"><i class="bi bi-bar-chart-fill"></i> 排行榜</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-history"><i class="bi bi-clock-history"></i> 我的记录</a></li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="tab-content">
                        {{-- 排行榜 --}}
                        <div class="tab-pane fade show active" id="tab-leaderboard">
                            <ul class="nav nav-pills justify-content-center my-2 small" role="tablist">
                                <li class="nav-item"><a class="nav-link active py-1 px-2" data-bs-toggle="pill" href="#lb-easy">初级</a></li>
                                <li class="nav-item"><a class="nav-link py-1 px-2" data-bs-toggle="pill" href="#lb-medium">中级</a></li>
                                <li class="nav-item"><a class="nav-link py-1 px-2" data-bs-toggle="pill" href="#lb-hard">高级</a></li>
                            </ul>
                            <div class="tab-content">
                                @foreach(['easy', 'medium', 'hard'] as $diff)
                                <div class="tab-pane fade @if($diff === 'easy') show active @endif" id="lb-{{ $diff }}">
                                    <table class="table table-dark-soft mb-0">
                                        <thead><tr><th width="40">#</th><th>玩家</th><th>得分</th><th>用时</th></tr></thead>
                                        <tbody>
                                            @forelse($leaderboard[$diff] ?? [] as $idx => $r)
                                            <tr>
                                                <td class="rank-{{ $idx + 1 }}">
                                                    @if($idx === 0) 🥇
                                                    @elseif($idx === 1) 🥈
                                                    @elseif($idx === 2) 🥉
                                                    @else {{ $idx + 1 }}
                                                    @endif
                                                </td>
                                                <td>{{ $r->player_name }}</td>
                                                <td class="text-warning">{{ $r->score }}</td>
                                                <td>{{ $r->duration }}s</td>
                                            </tr>
                                            @empty
                                            <tr><td colspan="4" class="text-center text-muted py-3">暂无记录</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- 个人历史 --}}
                        <div class="tab-pane fade" id="tab-history">
                            @auth
                            <table class="table table-dark-soft mb-0" id="historyTable">
                                <thead><tr><th>难度</th><th>结果</th><th>用时</th><th>得分</th><th>时间</th></tr></thead>
                                <tbody>
                                    @forelse($history as $r)
                                    <tr>
                                        <td>
                                            @if($r->difficulty === 'easy')<span class="badge bg-success">初</span>
                                            @elseif($r->difficulty === 'medium')<span class="badge bg-warning text-dark">中</span>
                                            @else<span class="badge bg-danger">高</span>@endif
                                        </td>
                                        <td>
                                            @if($r->is_win)<span class="text-success">✓ 胜利</span>
                                            @else<span class="text-danger">✗ 失败</span>@endif
                                        </td>
                                        <td>{{ $r->duration }}s</td>
                                        <td class="text-warning">{{ $r->score }}</td>
                                        <td class="small text-muted">{{ $r->created_at->format('m-d H:i') }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">还没有游戏记录</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @else
                            <div class="text-center text-muted py-4">
                                <a href="{{ route('admin.login') }}" class="text-warning">登录</a> 后可查看个人历史
                            </div>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    'use strict';
    const DIFFICULTIES = {
        easy:   { rows: 9,  cols: 9,  mines: 10, label: '初级' },
        medium: { rows: 16, cols: 16, mines: 40, label: '中级' },
        hard:   { rows: 16, cols: 30, mines: 99, label: '高级' },
    };
    const csrfToken = document.querySelector('meta[name=csrf-token]').content;
    const submitUrl = '{{ route("minesweeper.submit") }}';
    const startUrl = '{{ route("minesweeper.start") }}';

    let board, rows, cols, mines, flagged, revealed;
    let firstClick, gameOver, won, startTime, timerInterval, elapsed;
    let currentDifficulty = '{{ $difficulty }}';
    let remainingPlays = {{ $remaining ?? 10 }};
    const isUnlimited = {{ ($isUnlimited ?? false) ? 'true' : 'false' }};
    let gameToken = null;  // 服务端签发的游戏会话 token

    const boardEl = document.getElementById('board');
    const mineCountEl = document.getElementById('mineCount');
    const timerEl = document.getElementById('timer');
    const smileyBtn = document.getElementById('smileyBtn');
    const resultBanner = document.getElementById('resultBanner');

    function pad(n) { return String(Math.max(0, Math.min(999, n))).padStart(3, '0'); }

    function init(diff) {
        currentDifficulty = diff;
        const cfg = DIFFICULTIES[diff];
        rows = cfg.rows; cols = cfg.cols; mines = cfg.mines;
        flagged = 0; revealed = 0;
        firstClick = true; gameOver = false; won = false; elapsed = 0;
        clearInterval(timerInterval); timerInterval = null;
        gameToken = null;  // 重置游戏会话

        // 初始化空棋盘
        board = Array.from({ length: rows }, () =>
            Array.from({ length: cols }, () => ({ mine: false, num: 0, revealed: false, flagged: false }))
        );

        // 渲染
        boardEl.style.gridTemplateColumns = `repeat(${cols}, minmax(0, 1fr))`;
        boardEl.innerHTML = '';
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                const cell = document.createElement('div');
                cell.className = 'cell';
                cell.dataset.r = r; cell.dataset.c = c;
                cell.addEventListener('click', () => handleClick(r, c));
                cell.addEventListener('contextmenu', e => { e.preventDefault(); handleRightClick(r, c); });
                cell.addEventListener('dblclick', () => handleDoubleClick(r, c));
                boardEl.appendChild(cell);
            }
        }

        mineCountEl.textContent = pad(mines);
        timerEl.textContent = pad(0);
        smileyBtn.textContent = '🙂';
        resultBanner.classList.remove('show', 'win', 'lose', 'new-best');
        resultBanner.textContent = '';

        // 切换按钮高亮
        document.querySelectorAll('.diff-btn').forEach(b => {
            b.classList.toggle('btn-warning', b.dataset.diff === diff);
            b.classList.toggle('btn-outline-light', b.dataset.diff !== diff);
        });
    }

    // 首次点击保护：在 (sr,sc) 周围不放雷
    function placeMines(sr, sc) {
        const safe = new Set();
        for (let dr = -1; dr <= 1; dr++) {
            for (let dc = -1; dc <= 1; dc++) {
                const nr = sr + dr, nc = sc + dc;
                if (nr >= 0 && nr < rows && nc >= 0 && nc < cols) safe.add(nr * cols + nc);
            }
        }
        let placed = 0;
        while (placed < mines) {
            const idx = Math.floor(Math.random() * rows * cols);
            if (safe.has(idx)) continue;
            const r = Math.floor(idx / cols), c = idx % cols;
            if (board[r][c].mine) continue;
            board[r][c].mine = true;
            placed++;
        }
        // 计算每个非雷格周围的雷数
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                if (board[r][c].mine) continue;
                let cnt = 0;
                for (let dr = -1; dr <= 1; dr++) {
                    for (let dc = -1; dc <= 1; dc++) {
                        if (dr === 0 && dc === 0) continue;
                        const nr = r + dr, nc = c + dc;
                        if (nr >= 0 && nr < rows && nc >= 0 && nc < cols && board[nr][nc].mine) cnt++;
                    }
                }
                board[r][c].num = cnt;
            }
        }
    }

    function startTimer() {
        startTime = Date.now();
        timerInterval = setInterval(() => {
            elapsed = Math.floor((Date.now() - startTime) / 1000);
            timerEl.textContent = pad(elapsed);
        }, 200);
    }

    function getCellEl(r, c) {
        return boardEl.children[r * cols + c];
    }

    function reveal(r, c) {
        const cell = board[r][c];
        if (cell.revealed || cell.flagged) return;
        cell.revealed = true;
        revealed++;
        const el = getCellEl(r, c);
        el.classList.add('revealed');
        if (cell.mine) {
            el.classList.add('mine');
            el.textContent = '💣';
            return;
        }
        if (cell.num > 0) {
            el.textContent = cell.num;
            el.classList.add('n' + cell.num);
        } else {
            // 数字为 0，递归翻开周围
            for (let dr = -1; dr <= 1; dr++) {
                for (let dc = -1; dc <= 1; dc++) {
                    if (dr === 0 && dc === 0) continue;
                    const nr = r + dr, nc = c + dc;
                    if (nr >= 0 && nr < rows && nc >= 0 && nc < cols) reveal(nr, nc);
                }
            }
        }
    }

    async function requestGameToken() {
        try {
            const res = await fetch(startUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ difficulty: currentDifficulty }),
            });
            const json = await res.json();
            if (json.success && json.token) {
                gameToken = json.token;
                return true;
            }
        } catch (e) {
            console.error('Failed to get game token:', e);
        }
        return false;
    }

    function handleClick(r, c) {
        if (gameOver) return;
        const cell = board[r][c];
        if (cell.revealed || cell.flagged) return;
        if (firstClick) {
            // 检查剩余次数
            if (!isUnlimited && remainingPlays <= 0) {
                resultBanner.textContent = '今日游戏次数已用完（每天最多 10 次）';
                resultBanner.classList.add('show', 'lose');
                gameOver = true;
                return;
            }
            // 向服务端注册游戏会话（异步，不阻塞首次点击）
            requestGameToken();
            placeMines(r, c);
            startTimer();
            firstClick = false;
        }
        reveal(r, c);
        if (cell.mine) {
            lose(r, c);
        } else {
            checkWin();
        }
    }

    function handleRightClick(r, c) {
        if (gameOver || firstClick) return;
        const cell = board[r][c];
        if (cell.revealed) return;
        cell.flagged = !cell.flagged;
        flagged += cell.flagged ? 1 : -1;
        const el = getCellEl(r, c);
        el.classList.toggle('flagged', cell.flagged);
        mineCountEl.textContent = pad(mines - flagged);
    }

    // 双击数字：周围插旗数等于数字时翻开剩余格子
    function handleDoubleClick(r, c) {
        if (gameOver) return;
        const cell = board[r][c];
        if (!cell.revealed || cell.num === 0) return;
        let flagCount = 0;
        const targets = [];
        for (let dr = -1; dr <= 1; dr++) {
            for (let dc = -1; dc <= 1; dc++) {
                if (dr === 0 && dc === 0) continue;
                const nr = r + dr, nc = c + dc;
                if (nr < 0 || nr >= rows || nc < 0 || nc >= cols) continue;
                if (board[nr][nc].flagged) flagCount++;
                else if (!board[nr][nc].revealed) targets.push([nr, nc]);
            }
        }
        if (flagCount === cell.num) {
            for (const [nr, nc] of targets) handleClick(nr, nc);
        }
    }

    function lose(r, c) {
        gameOver = true;
        clearInterval(timerInterval);
        smileyBtn.textContent = '😵';
        // 显示所有雷
        for (let i = 0; i < rows; i++) {
            for (let j = 0; j < cols; j++) {
                if (board[i][j].mine && !board[i][j].flagged) {
                    const el = getCellEl(i, j);
                    el.classList.add('revealed');
                    el.textContent = '💣';
                }
            }
        }
        // 标错的旗
        for (let i = 0; i < rows; i++) {
            for (let j = 0; j < cols; j++) {
                if (board[i][j].flagged && !board[i][j].mine) {
                    const el = getCellEl(i, j);
                    el.classList.add('revealed');
                    el.textContent = '✗';
                }
            }
        }
        showResult(false);
    }

    function checkWin() {
        if (revealed === rows * cols - mines) {
            won = true; gameOver = true;
            clearInterval(timerInterval);
            smileyBtn.textContent = '😎';
            showResult(true);
        }
    }

    async function showResult(isWin) {
        const finalDuration = Math.max(1, elapsed);
        const data = {
            difficulty: currentDifficulty,
            duration: finalDuration,
            is_win: isWin ? 1 : 0,
            game_token: gameToken || '',
        };

        try {
            const res = await fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(data),
            });
            const json = await res.json();

            // 处理次数限制达到
            if (res.status === 429 || json.limit_reached) {
                resultBanner.textContent = json.message || '今日次数已用完';
                resultBanner.classList.add('show', 'lose');
                remainingPlays = 0;
                updateRemainDisplay();
                return;
            }

            resultBanner.textContent = json.message || (isWin ? '胜利！' : '游戏失败');
            resultBanner.classList.add('show');
            if (json.new_personal_best) {
                resultBanner.classList.add('new-best');
            } else if (isWin) {
                resultBanner.classList.add('win');
            } else {
                resultBanner.classList.add('lose');
            }

            // 更新剩余次数
            if (!isUnlimited && json.success) {
                remainingPlays = Math.max(0, remainingPlays - 1);
                updateRemainDisplay();
            }

            // 提示用户刷新页面以查看更新后的排行
            if (isWin && json.success) {
                setTimeout(() => {
                    const tip = document.createElement('div');
                    tip.className = 'text-center mt-2 small text-muted';
                    tip.innerHTML = '<a href="javascript:location.reload()" class="text-info">刷新页面</a> 查看最新排行榜';
                    if (!resultBanner.querySelector('.refresh-tip')) {
                        tip.classList.add('refresh-tip');
                        resultBanner.appendChild(tip);
                    }
                }, 500);
            }
        } catch (err) {
            resultBanner.textContent = isWin ? '胜利！(网络错误，未保存)' : '游戏失败';
            resultBanner.classList.add('show', isWin ? 'win' : 'lose');
        }
    }

    function updateRemainDisplay() {
        const el = document.getElementById('remainCount');
        if (el) {
            el.textContent = remainingPlays;
            if (remainingPlays <= 0) el.classList.add('text-danger');
        }
    }

    // 事件绑定
    document.querySelectorAll('.diff-btn').forEach(btn => {
        btn.addEventListener('click', () => init(btn.dataset.diff));
    });
    smileyBtn.addEventListener('click', () => init(currentDifficulty));

    // 初始化
    init(currentDifficulty);
})();
</script>
</body>
</html>
