<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

class SourceCollector
{
    public static function fetch(array $source, string $keyword = '', int $page = 1): array
    {
        $adapter = (string)($source['adapter'] ?? 'json');
        if ($adapter === 'apple') {
            return self::fetchApple($source, $keyword, $page);
        }
        return self::fetchGeneric($source, $keyword, $page);
    }

    /* ---------------- 苹果 CMS（MacCMS / 极速资源等） ---------------- */
    private static function fetchApple(array $source, string $keyword, int $page): array
    {
        $base = self::appendUrl((string)$source['api_url'], ['pg' => $page] + ($keyword !== '' ? ['wd' => $keyword] : []));
        $listResp = self::httpGet($base, $source);
        $listData = self::decodeJson($listResp);
        $list = self::extractList($listData);
        if (!$list) {
            return ['items' => [], 'raw_url' => $base, 'count' => 0];
        }

        // 列表只返回精简字段，需要用 ac=detail&ids= 批量拉取详情（含封面/简介/播放地址）
        $ids = [];
        $liteMap = [];
        foreach ($list as $row) {
            $id = isset($row['vod_id']) ? (string)$row['vod_id'] : '';
            if ($id === '') { continue; }
            $ids[] = $id;
            $liteMap[$id] = $row;
        }
        $ids = array_values(array_unique($ids));
        if (!$ids) {
            return ['items' => [], 'raw_url' => $base, 'count' => 0];
        }

        $details = [];
        foreach (array_chunk($ids, 20) as $chunk) {
            $detailUrl = self::appendUrl((string)$source['api_url'], ['ac' => 'detail', 'ids' => implode(',', $chunk)]);
            $resp = self::httpGet($detailUrl, $source);
            $data = self::decodeJson($resp);
            foreach (self::extractList($data) as $row) {
                $id = isset($row['vod_id']) ? (string)$row['vod_id'] : '';
                if ($id !== '') { $details[$id] = $row; }
            }
        }

        $items = [];
        foreach ($ids as $id) {
            $row = $details[$id] ?? ($liteMap[$id] ?? []);
            if (!$row) { continue; }
            $items[] = self::mapApple($row);
        }
        return ['items' => $items, 'raw_url' => $base, 'count' => count($items)];
    }

    private static function mapApple(array $row): array
    {
        $pick = function (array $keys, $default = '') use ($row) {
            foreach ($keys as $k) {
                if (isset($row[$k]) && $row[$k] !== '' && $row[$k] !== null) { return $row[$k]; }
            }
            return $default;
        };
        $title = (string)$pick(['vod_name', 'title', 'name']);
        $remote = (string)$pick(['vod_id', 'id']);
        $cover = (string)$pick(['vod_pic', 'vod_pic_thumb', 'cover', 'poster']);
        $desc = (string)$pick(['vod_content', 'vod_blurb', 'description', 'content']);
        $desc = trim(preg_replace('/\s+/u', ' ', strip_tags($desc)) ?? '');
        if (function_exists('mb_strlen') && mb_strlen($desc) > 800) { $desc = mb_substr($desc, 0, 800) . '…'; }
        $year = (string)$pick(['vod_year', 'year', 'release_date']);
        if (preg_match('/(\d{4})/', $year, $m)) { $year = $m[1]; } else { $year = ''; }
        $rating = (float)$pick(['vod_douban_score', 'vod_score', 'rating'], 0);
        if ($rating <= 0) { $rating = 0; }
        if ($rating > 10 && $rating <= 100) { $rating = $rating / 10; }
        $duration = (string)$pick(['vod_remarks', 'duration', 'vod_play_note']);

        $playFrom = (string)$pick(['vod_play_from']);
        $playUrl = (string)$pick(['vod_play_url']);
        $sources = self::parsePlaySources($playFrom, $playUrl);
        $videoUrl = self::pickDefaultUrl($sources);

        $category = (string)$pick(['type_name', 'category']);
        if ($category === '') { $category = '影视'; }
        $tone = 'p' . ((abs((int)hexdec(substr(md5($title . $year), 0, 2))) % 12) + 1);
        if ($remote === '') { $remote = md5($title . $year . $cover); }

        return [
            'remote_id' => $remote,
            'title' => $title,
            'year' => $year,
            'category' => $category,
            'region' => (string)$pick(['vod_area', 'region', 'area'], ''),
            'rating' => $rating,
            'description' => $desc,
            'cover' => $cover,
            'video_url' => $videoUrl,
            'play_from' => $playFrom,
            'play_sources' => $sources,
            'duration' => $duration,
            'tone' => $tone,
        ];
    }

    /**
     * 解析 vod_play_from / vod_play_url
     *  多线路用 $$$ 分隔，单线路内多集用 # 分隔，每集格式 名称$地址
     */
    private static function parsePlaySources(string $from, string $url): array
    {
        $froms = $from !== '' ? explode('$$$', $from) : [];
        $urls = $url !== '' ? explode('$$$', $url) : [];
        $count = max(count($froms), count($urls));
        $sources = [];
        for ($i = 0; $i < $count; $i++) {
            $name = isset($froms[$i]) && trim($froms[$i]) !== '' ? trim($froms[$i]) : ('线路' . ($i + 1));
            $urlStr = $urls[$i] ?? '';
            $episodes = [];
            if ($urlStr !== '') {
                foreach (explode('#', $urlStr) as $ep) {
                    $ep = trim($ep);
                    if ($ep === '') { continue; }
                    $parts = explode('$', $ep, 2);
                    $epName = isset($parts[0]) ? trim($parts[0]) : '';
                    $epUrl = isset($parts[1]) ? trim($parts[1]) : '';
                    if ($epUrl === '') { continue; }
                    $episodes[] = ['name' => $epName !== '' ? $epName : '播放', 'url' => $epUrl];
                }
            }
            if ($episodes) { $sources[] = ['name' => $name, 'episodes' => $episodes]; }
        }
        return $sources;
    }

    private static function pickDefaultUrl(array $sources): string
    {
        if (!$sources) { return ''; }
        // 优先 m3u8 直链
        foreach ($sources as $s) {
            if (stripos($s['name'], 'm3u8') !== false) {
                foreach ($s['episodes'] as $ep) {
                    if (preg_match('/\.m3u8(\?|$)/i', $ep['url'])) { return $ep['url']; }
                }
            }
        }
        foreach ($sources as $s) {
            foreach ($s['episodes'] as $ep) {
                if (preg_match('/\.m3u8(\?|$)/i', $ep['url'])) { return $ep['url']; }
            }
        }
        foreach ($sources as $s) {
            if (!empty($s['episodes'][0]['url'])) { return $s['episodes'][0]['url']; }
        }
        return '';
    }

    /* ---------------- 通用 JSON / TMDB ---------------- */
    private static function fetchGeneric(array $source, string $keyword, int $page): array
    {
        $url = (string)$source['api_url'];
        if ($url === '') { throw new RuntimeException('采集地址为空'); }
        $hasPlaceholder = strpos($url, '{kw}') !== false || strpos($url, '{page}') !== false;
        $url = str_replace(['{kw}', '{page}'], [rawurlencode($keyword), (string)$page], $url);
        if (!$hasPlaceholder) {
            $sep = strpos($url, '?') === false ? '?' : '&';
            $params = [];
            if ($keyword !== '') { $params[] = 'wd=' . rawurlencode($keyword); }
            $params[] = 'pg=' . $page;
            $url .= $sep . implode('&', $params);
        }
        $body = self::httpGet($url, $source);
        $json = self::decodeJson($body);
        $list = self::extractList($json);
        $items = [];
        foreach ($list as $row) {
            if (is_array($row)) { $items[] = self::mapGeneric($row); }
        }
        return ['items' => $items, 'raw_url' => $url, 'count' => count($items)];
    }

    private static function mapGeneric(array $row): array
    {
        $pick = function (array $keys, $default = '') use ($row) {
            foreach ($keys as $k) {
                if (isset($row[$k]) && $row[$k] !== '' && $row[$k] !== null) { return $row[$k]; }
            }
            return $default;
        };
        $title = (string)$pick(['vod_name', 'title', 'name', 'original_title']);
        $remote = (string)$pick(['vod_id', 'id', 'tmdb_id', 'key']);
        $cover = (string)$pick(['vod_pic', 'cover', 'poster_path', 'pic', 'poster']);
        if ($cover !== '' && str_starts_with($cover, '/')) {
            $cover = 'https://image.tmdb.org/t/p/w500' . $cover;
        }
        $desc = (string)$pick(['vod_content', 'overview', 'description', 'content', 'intro']);
        $desc = trim(preg_replace('/\s+/u', ' ', strip_tags($desc)) ?? '');
        if (function_exists('mb_strlen') && mb_strlen($desc) > 600) { $desc = mb_substr($desc, 0, 600) . '…'; }
        $year = (string)$pick(['vod_year', 'year', 'release_date']);
        if (preg_match('/^(\d{4})/', $year, $m)) { $year = $m[1]; }
        $rating = (float)$pick(['vod_score', 'vote_average', 'rating', 'score'], 0);
        if ($rating > 10 && $rating <= 100) { $rating = $rating / 10; }
        $play = (string)$pick(['vod_play_url', 'play_url', 'url', 'video_url']);
        $video = '';
        if ($play !== '') {
            $first = explode('#', $play)[0];
            $parts = explode('$', $first);
            $video = trim((string)end($parts));
        }
        $tone = 'p' . ((abs((int)hexdec(substr(md5($title . $year), 0, 2))) % 12) + 1);
        if ($remote === '') { $remote = md5($title . $year . $cover); }
        return [
            'remote_id' => $remote,
            'title' => $title,
            'year' => $year,
            'category' => (string)$pick(['type_name', 'category', 'media_type'], '影视'),
            'region' => (string)$pick(['vod_area', 'region', 'area'], ''),
            'rating' => $rating ?: 0,
            'description' => $desc,
            'cover' => $cover,
            'video_url' => $video,
            'play_from' => '',
            'play_sources' => $video !== '' ? [['name' => '默认', 'episodes' => [['name' => '播放', 'url' => $video]]]] : [],
            'duration' => (string)$pick(['duration', 'runtime', 'vod_play_note'], ''),
            'tone' => $tone,
        ];
    }

    /* ---------------- 入库 ---------------- */
    public static function collect(array $source, string $keyword = '', int $page = 1): array
    {
        $result = self::fetch($source, $keyword, $page);
        $pdo = db();
        $find = $pdo->prepare('SELECT id FROM movies WHERE source_id = ? AND remote_id = ?');
        $update = $pdo->prepare('UPDATE movies SET title=?, `year`=?, category=?, region=?, rating=?, description=?, cover=?, video_url=?, play_from=?, play_sources=?, duration=?, tone=? WHERE id=?');
        $insert = $pdo->prepare('INSERT INTO movies(title,`year`,category,region,rating,description,cover,video_url,play_from,play_sources,duration,tone,source_id,remote_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $imported = 0;
        foreach ($result['items'] as $it) {
            if ($it['title'] === '') { continue; }
            $find->execute([(int)$source['id'], $it['remote_id']]);
            $existing = $find->fetchColumn();
            $playSources = $it['play_sources'] ? json_encode($it['play_sources'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
            if ($existing) {
                $update->execute([$it['title'], $it['year'], $it['category'], $it['region'], $it['rating'], $it['description'], $it['cover'], $it['video_url'], $it['play_from'], $playSources, $it['duration'], $it['tone'], (int)$existing]);
            } else {
                $insert->execute([$it['title'], $it['year'], $it['category'], $it['region'], $it['rating'], $it['description'], $it['cover'], $it['video_url'], $it['play_from'], $playSources, $it['duration'], $it['tone'], (int)$source['id'], $it['remote_id']]);
            }
            $imported++;
        }
        return ['imported' => $imported, 'found' => $result['count'], 'url' => $result['raw_url']];
    }

    /* ---------------- 工具 ---------------- */
    private static function appendUrl(string $url, array $params): string
    {
        if (!$params) { return $url; }
        $sep = strpos($url, '?') === false ? '?' : '&';
        $parts = [];
        foreach ($params as $k => $v) { $parts[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v); }
        return $url . $sep . implode('&', $parts);
    }

    private static function httpGet(string $url, array $source): string
    {
        $headers = ['Accept: application/json', 'User-Agent: XingyuCollector/1.0 (compatible; MacCMS)'];
        $key = trim((string)($source['api_key'] ?? ''));
        if ($key !== '') { $headers[] = 'Authorization: Bearer ' . $key; }
        $ch = curl_init($url);
        if ($ch === false) { throw new RuntimeException('无法初始化采集请求'); }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code < 200 || $code >= 300) {
            throw new RuntimeException('采集请求失败: HTTP ' . $code . ' ' . $err);
        }
        return (string)$body;
    }

    private static function decodeJson(string $body): array
    {
        $json = json_decode($body, true);
        if (!is_array($json)) { throw new RuntimeException('采集接口返回的不是有效 JSON'); }
        return $json;
    }

    private static function extractList(array $json): array
    {
        foreach (['list', 'results', 'data', 'items', 'subjects'] as $key) {
            if (isset($json[$key]) && is_array($json[$key])) {
                $val = $json[$key];
                if (isset($val['list']) && is_array($val['list'])) { return $val['list']; }
                if (array_is_list($val)) { return $val; }
                foreach (['list', 'items', 'results'] as $k2) {
                    if (isset($val[$k2]) && is_array($val[$k2])) { return $val[$k2]; }
                }
            }
        }
        return array_is_list($json) ? $json : [];
    }
}
