<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

class SourceCollector
{
    public static function fetch(array $source, string $keyword = '', int $page = 1): array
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
        $headers = ['Accept: application/json', 'User-Agent: XingyuCollector/1.0'];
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
        $json = json_decode((string)$body, true);
        if (!is_array($json)) { throw new RuntimeException('采集接口返回的不是有效 JSON'); }
        $list = self::extractList($json);
        $items = [];
        foreach ($list as $row) {
            if (is_array($row)) { $items[] = self::mapItem($row, (string)($source['adapter'] ?? 'json')); }
        }
        return ['items' => $items, 'raw_url' => $url, 'count' => count($items)];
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

    private static function mapItem(array $row, string $adapter): array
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
        if (mb_strlen($desc) > 600) { $desc = mb_substr($desc, 0, 600) . '…'; }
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
            'duration' => (string)$pick(['duration', 'runtime', 'vod_play_note'], ''),
            'tone' => $tone,
        ];
    }

    public static function collect(array $source, string $keyword = '', int $page = 1): array
    {
        $result = self::fetch($source, $keyword, $page);
        $pdo = db();
        $find = $pdo->prepare('SELECT id FROM movies WHERE source_id = ? AND remote_id = ?');
        $update = $pdo->prepare('UPDATE movies SET title=?, `year`=?, category=?, region=?, rating=?, description=?, cover=?, video_url=?, duration=?, tone=? WHERE id=?');
        $insert = $pdo->prepare('INSERT INTO movies(title,`year`,category,region,rating,description,cover,video_url,duration,tone,source_id,remote_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
        $imported = 0;
        foreach ($result['items'] as $it) {
            if ($it['title'] === '') { continue; }
            $find->execute([(int)$source['id'], $it['remote_id']]);
            $existing = $find->fetchColumn();
            if ($existing) {
                $update->execute([$it['title'], $it['year'], $it['category'], $it['region'], $it['rating'], $it['description'], $it['cover'], $it['video_url'], $it['duration'], $it['tone'], (int)$existing]);
            } else {
                $insert->execute([$it['title'], $it['year'], $it['category'], $it['region'], $it['rating'], $it['description'], $it['cover'], $it['video_url'], $it['duration'], $it['tone'], (int)$source['id'], $it['remote_id']]);
            }
            $imported++;
        }
        return ['imported' => $imported, 'found' => $result['count'], 'url' => $result['raw_url']];
    }
}
