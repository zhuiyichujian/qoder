<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Redis;

class RedisController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:redis.manage'),
        ];
    }
    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $info = Redis::info();
        $dbSize = Redis::dbsize();
        $prefix = config('database.redis.options.prefix', '');

        // 获取键列表（keys 返回带前缀的原始 key，需去除前缀后再操作）
        $keys = [];
        if ($search) {
            $keys = Redis::keys("*{$search}*");
        } else {
            $keys = Redis::keys('*');
        }

        // 去除前缀得到逻辑 key 名
        $keys = array_map(fn($k) => $prefix ? preg_replace('/^' . preg_quote($prefix, '/') . '/', '', $k) : $k, $keys);

        // 限制显示数量，避免过多
        $totalKeys = count($keys);
        sort($keys);
        $keys = array_slice($keys, 0, 100);

        // 获取每个 key 的类型和 TTL
        $keyDetails = [];
        foreach ($keys as $key) {
            $type = Redis::type($key);
            $ttl = (int) Redis::ttl($key);
            $keyDetails[] = [
                'key'  => $key,
                'type' => $this->formatType($type),
                'ttl'  => $ttl,
            ];
        }

        // 服务器信息摘要（Redis::info() 在 predis 下返回按 section 分组的二维数组）
        $server = $info['Server'] ?? [];
        $clients = $info['Clients'] ?? [];
        $memory = $info['Memory'] ?? [];
        $stats = $info['Stats'] ?? [];
        // 兼容某些客户端返回扁平数组的情况
        $flat = array_merge($server, $clients, $memory, $stats, $info);

        $serverInfo = [
            'version'          => $flat['redis_version'] ?? '-',
            'uptime_days'      => (float) ($flat['uptime_in_seconds'] ?? 0) / 86400,
            'connected_clients'=> (int) ($flat['connected_clients'] ?? 0),
            'used_memory'      => $flat['used_memory_human'] ?? '-',
            'peak_memory'      => $flat['used_memory_peak_human'] ?? '-',
            'total_commands'   => (int) ($flat['total_commands_processed'] ?? 0),
            'keyspace_hits'    => (int) ($flat['keyspace_hits'] ?? 0),
            'keyspace_misses'  => (int) ($flat['keyspace_misses'] ?? 0),
            'db_size'          => (int) $dbSize,
        ];

        return view('admin.redis.index', compact('keyDetails', 'serverInfo', 'search', 'totalKeys'));
    }

    public function show(Request $request)
    {
        $key = $request->input('key');
        if (!$key || !Redis::exists($key)) {
            return response()->json(['error' => 'Key 不存在'], 404);
        }

        $type = $this->formatType(Redis::type($key));
        $ttl = Redis::ttl($key);
        $value = $this->getValueByType($key, $type);

        return response()->json([
            'key'   => $key,
            'type'  => $type,
            'ttl'   => $ttl,
            'value' => $value,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'key'   => 'required|string|max:255',
            'type'  => 'required|in:string,hash,list,set,zset',
            'value' => 'required|string',
            'ttl'   => 'nullable|integer|min:1',
        ]);

        $key   = $request->input('key');
        $type  = $request->input('type');
        $value = $request->input('value');
        $ttl   = $request->input('ttl');

        if (Redis::exists($key)) {
            return back()->with('error', "Key「{$key}」已存在，请使用其他名称或先删除已有 Key")->withInput();
        }

        match ($type) {
            'string' => Redis::set($key, $value),
            'hash'   => $this->storeHash($key, $value),
            'list'   => $this->storeList($key, $value),
            'set'    => $this->storeSet($key, $value),
            'zset'   => $this->storeZset($key, $value),
        };

        if ($ttl) {
            Redis::expire($key, $ttl);
        }

        return redirect()->route('admin.redis.index')->with('success', "已添加 Key: {$key}");
    }

    public function destroy(Request $request)
    {
        $key = $request->input('key');
        if ($key && Redis::exists($key)) {
            Redis::del($key);
            return back()->with('success', "已删除 Key: {$key}");
        }
        return back()->with('error', 'Key 不存在');
    }

    public function update(Request $request)
    {
        $request->validate([
            'key'   => 'required|string',
            'value' => 'required|string',
            'ttl'   => 'nullable|integer|min:-1',
        ]);

        $key   = $request->input('key');
        $value = $request->input('value');
        $ttl   = $request->input('ttl');

        if (!Redis::exists($key)) {
            return back()->with('error', "Key「{$key}」不存在");
        }

        $type = $this->formatType(Redis::type($key));

        // 删除旧值后写入新值
        Redis::del($key);

        match ($type) {
            'string' => Redis::set($key, $value),
            'hash'   => $this->storeHash($key, $value),
            'list'   => $this->storeList($key, $value),
            'set'    => $this->storeSet($key, $value),
            'zset'   => $this->storeZset($key, $value),
            default  => Redis::set($key, $value),
        };

        // 设置 TTL：-1 表示永久，正数为过期秒数
        if ($ttl && $ttl > 0) {
            Redis::expire($key, $ttl);
        }

        return redirect()->route('admin.redis.index')->with('success', "已更新 Key: {$key}");
    }

    public function flush()
    {
        Redis::flushdb();
        return back()->with('success', '已清空当前数据库');
    }

    private function formatType($type): string
    {
        $map = [1 => 'string', 2 => 'set', 3 => 'list', 4 => 'zset', 5 => 'hash', 6 => 'stream'];
        if (is_int($type)) {
            return $map[$type] ?? 'unknown';
        }
        return (string) $type;
    }

    private function getValueByType(string $key, string $type): mixed
    {
        return match ($type) {
            'string' => Redis::get($key),
            'list'   => Redis::lrange($key, 0, 49),
            'set'    => Redis::smembers($key),
            'zset'   => Redis::zrange($key, 0, 49, ['WITHSCORES' => true]),
            'hash'   => Redis::hgetall($key),
            default  => '(不支持的类型)',
        };
    }

    private function storeHash(string $key, string $value): void
    {
        $data = json_decode($value, true);
        if (!is_array($data)) {
            $data = [];
            foreach (explode("\n", $value) as $line) {
                $line = trim($line);
                if ($line && str_contains($line, ':')) {
                    [$field, $val] = explode(':', $line, 2);
                    $data[trim($field)] = trim($val);
                }
            }
        }
        if (!empty($data)) {
            Redis::hmset($key, $data);
        }
    }

    private function storeList(string $key, string $value): void
    {
        $items = json_decode($value, true);
        if (!is_array($items)) {
            $items = array_filter(array_map('trim', explode("\n", $value)));
        }
        foreach ($items as $item) {
            Redis::rpush($key, $item);
        }
    }

    private function storeSet(string $key, string $value): void
    {
        $items = json_decode($value, true);
        if (!is_array($items)) {
            $items = array_filter(array_map('trim', explode("\n", $value)));
        }
        foreach ($items as $item) {
            Redis::sadd($key, $item);
        }
    }

    private function storeZset(string $key, string $value): void
    {
        $data = json_decode($value, true);
        if (is_array($data)) {
            foreach ($data as $member => $score) {
                Redis::zadd($key, $score, $member);
            }
        } else {
            foreach (explode("\n", $value) as $line) {
                $line = trim($line);
                if ($line && str_contains($line, ':')) {
                    [$score, $member] = explode(':', $line, 2);
                    Redis::zadd($key, (float) trim($score), trim($member));
                }
            }
        }
    }
}
