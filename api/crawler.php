<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class WebCrawler {
    private $conn;
    private $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36';
    private $visitedUrls = [];
    private $maxDepth = 2;
    private $maxPages = 50;
    private $pageCount = 0;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendError('Method not allowed', 405);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $siteId = $input['site_id'] ?? null;
        
        if (!$siteId) {
            $this->sendError('サイトIDが必要です');
            return;
        }
        
        $this->crawlSite($siteId);
    }
    
    private function crawlSite($siteId) {
        try {
            $query = "SELECT url FROM sites WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$siteId]);
            $site = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$site) {
                $this->sendError('サイトが見つかりません');
                return;
            }
            
            $baseUrl = $site['url'];
            $this->crawlRecursive($baseUrl, $siteId, 0, $baseUrl);
            
            $this->sendSuccess(['pages_found' => $this->pageCount], 'ページの取得が完了しました');
            
        } catch(Exception $e) {
            $this->sendError('クロール中にエラーが発生しました: ' . $e->getMessage());
        }
    }
    
    private function crawlRecursive($url, $siteId, $depth, $baseUrl) {
        if ($depth > $this->maxDepth || $this->pageCount >= $this->maxPages) {
            return;
        }
        
        if (in_array($url, $this->visitedUrls)) {
            return;
        }
        
        $this->visitedUrls[] = $url;
        
        $content = $this->fetchPage($url);
        if (!$content) {
            return;
        }
        
        $this->savePage($siteId, $url, $content);
        $this->pageCount++;
        
        if ($depth < $this->maxDepth) {
            $links = $this->extractLinks($content, $baseUrl);
            foreach ($links as $link) {
                if ($this->isValidUrl($link, $baseUrl)) {
                    $this->crawlRecursive($link, $siteId, $depth + 1, $baseUrl);
                }
            }
        }
    }
    
    private function fetchPage($url) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'User-Agent: ' . $this->userAgent,
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language: ja,en-US;q=0.7,en;q=0.3',
                    'Accept-Encoding: gzip, deflate',
                    'Connection: keep-alive',
                ],
                'timeout' => 30,
                'follow_location' => true,
                'max_redirects' => 3
            ]
        ]);
        
        try {
            $content = @file_get_contents($url, false, $context);
            return $content;
        } catch(Exception $e) {
            return false;
        }
    }
    
    private function savePage($siteId, $url, $content) {
        try {
            $checkQuery = "SELECT id FROM pages WHERE site_id = ? AND url = ?";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute([$siteId, $url]);
            
            if ($checkStmt->fetch()) {
                return;
            }
            
            $title = $this->extractTitle($content);
            $metaDescription = $this->extractMetaDescription($content);
            $textContent = $this->extractTextContent($content);
            
            $query = "INSERT INTO pages (site_id, url, title, meta_description, content_text) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$siteId, $url, $title, $metaDescription, $textContent]);
            
        } catch(Exception $e) {
            error_log("ページ保存エラー: " . $e->getMessage());
        }
    }
    
    private function extractTitle($content) {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/si', $content, $matches)) {
            return trim(html_entity_decode(strip_tags($matches[1])));
        }
        return '';
    }
    
    private function extractMetaDescription($content) {
        if (preg_match('/<meta\s+name=["\']description["\']\s+content=["\'](.*?)["\']/si', $content, $matches)) {
            return trim(html_entity_decode($matches[1]));
        }
        return '';
    }
    
    private function extractTextContent($content) {
        $content = preg_replace('/<script[^>]*>.*?<\/script>/si', '', $content);
        $content = preg_replace('/<style[^>]*>.*?<\/style>/si', '', $content);
        $content = preg_replace('/<[^>]*>/', ' ', $content);
        $content = html_entity_decode($content);
        $content = preg_replace('/\s+/', ' ', $content);
        return trim(mb_substr($content, 0, 10000));
    }
    
    private function extractLinks($content, $baseUrl) {
        $links = [];
        
        if (preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $content, $matches)) {
            foreach ($matches[1] as $link) {
                $absoluteUrl = $this->makeAbsoluteUrl($link, $baseUrl);
                if ($absoluteUrl) {
                    $links[] = $absoluteUrl;
                }
            }
        }
        
        return array_unique($links);
    }
    
    private function makeAbsoluteUrl($url, $baseUrl) {
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        
        $parsedBase = parse_url($baseUrl);
        
        if (strpos($url, '//') === 0) {
            return $parsedBase['scheme'] . ':' . $url;
        }
        
        if (strpos($url, '/') === 0) {
            return $parsedBase['scheme'] . '://' . $parsedBase['host'] . $url;
        }
        
        if (strpos($url, '#') === 0 || strpos($url, '?') === 0) {
            return null;
        }
        
        $basePath = dirname($parsedBase['path'] ?? '/');
        if ($basePath === '.') $basePath = '/';
        
        return $parsedBase['scheme'] . '://' . $parsedBase['host'] . rtrim($basePath, '/') . '/' . $url;
    }
    
    private function isValidUrl($url, $baseUrl) {
        $parsedUrl = parse_url($url);
        $parsedBase = parse_url($baseUrl);
        
        if (!$parsedUrl || !isset($parsedUrl['host'])) {
            return false;
        }
        
        if ($parsedUrl['host'] !== $parsedBase['host']) {
            return false;
        }
        
        $invalidExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'zip', 'rar', 'exe', 'css', 'js'];
        $path = $parsedUrl['path'] ?? '';
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        if (in_array($extension, $invalidExtensions)) {
            return false;
        }
        
        if (strpos($url, 'mailto:') === 0 || strpos($url, 'tel:') === 0) {
            return false;
        }
        
        return true;
    }
    
    private function sendSuccess($data = null, $message = 'Success') {
        echo json_encode([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
    }
    
    private function sendError($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'status' => 'error',
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
    }
}

$crawler = new WebCrawler();
$crawler->handleRequest();
?>