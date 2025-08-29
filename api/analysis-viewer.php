<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class AnalysisViewerAPI {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->sendError('Method not allowed', 405);
            return;
        }
        
        $this->getAnalysisData();
    }
    
    private function getAnalysisData() {
        try {
            $pageId = $_GET['page_id'] ?? null;
            
            if (!$pageId) {
                $this->sendError('ページIDが必要です');
                return;
            }
            
            $pageQuery = "SELECT * FROM pages WHERE id = ?";
            $pageStmt = $this->conn->prepare($pageQuery);
            $pageStmt->execute([$pageId]);
            $page = $pageStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$page) {
                $this->sendError('ページが見つかりません');
                return;
            }
            
            $analysisQuery = "SELECT * FROM page_analyses WHERE page_id = ? ORDER BY created_at DESC LIMIT 1";
            $analysisStmt = $this->conn->prepare($analysisQuery);
            $analysisStmt->execute([$pageId]);
            $analysis = $analysisStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$analysis) {
                $this->sendError('このページの分析結果が見つかりません');
                return;
            }
            
            $proposalsQuery = "SELECT * FROM topic_cluster_proposals WHERE page_analysis_id = ? ORDER BY cluster_type DESC, created_at ASC";
            $proposalsStmt = $this->conn->prepare($proposalsQuery);
            $proposalsStmt->execute([$analysis['id']]);
            $proposals = $proposalsStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $analysis['keywords'] = json_decode($analysis['keywords'], true) ?: [];
            $analysis['topic_cluster_suggestions'] = json_decode($analysis['topic_cluster_suggestions'], true) ?: [];
            
            if (isset($analysis['topic_cluster_suggestions']['pillar']['target_keywords'])) {
                $analysis['seo_recommendations'] = $this->generateSeoRecommendations($page, $analysis);
            }
            
            $analysisDetails = $this->calculateDetailedAnalysis($page, $analysis);
            $analysis = array_merge($analysis, $analysisDetails);
            
            $data = [
                'page' => $page,
                'analysis' => $analysis,
                'proposals' => $proposals
            ];
            
            $this->sendSuccess($data);
            
        } catch(Exception $e) {
            $this->sendError('分析データの取得に失敗しました: ' . $e->getMessage());
        }
    }
    
    private function calculateDetailedAnalysis($page, $analysis) {
        $keywords = $analysis['keywords'];
        
        $titleScore = $this->evaluateTitle($page['title'], $keywords);
        $metaDescriptionScore = $this->evaluateMetaDescription($page['meta_description'], $keywords);
        $contentQualityScore = $this->evaluateContentQuality($page['content_text']);
        $contentLength = mb_strlen($page['content_text']);
        
        return [
            'title_score' => $titleScore,
            'meta_description_score' => $metaDescriptionScore,
            'content_quality_score' => $contentQualityScore,
            'content_length' => $contentLength
        ];
    }
    
    private function evaluateTitle($title, $keywords) {
        if (!$title) return 0;
        
        $score = 0;
        $length = mb_strlen($title);
        
        if ($length >= 20 && $length <= 60) $score += 40;
        elseif ($length >= 10 && $length <= 80) $score += 25;
        else $score += 10;
        
        if ($this->checkKeywordInTitle($title, $keywords)) $score += 60;
        
        return $score;
    }
    
    private function evaluateMetaDescription($metaDescription, $keywords) {
        if (!$metaDescription) return 0;
        
        $score = 0;
        $length = mb_strlen($metaDescription);
        
        if ($length >= 120 && $length <= 160) $score += 50;
        elseif ($length >= 80 && $length <= 200) $score += 30;
        else $score += 15;
        
        $descLower = mb_strtolower($metaDescription);
        $keywordMatches = 0;
        foreach (array_keys($keywords) as $keyword) {
            if (strpos($descLower, $keyword) !== false) {
                $keywordMatches++;
            }
        }
        
        if ($keywordMatches >= 3) $score += 50;
        elseif ($keywordMatches >= 2) $score += 30;
        elseif ($keywordMatches >= 1) $score += 15;
        
        return $score;
    }
    
    private function evaluateContentQuality($content) {
        $score = 0;
        $length = mb_strlen($content);
        
        if ($length >= 2000) $score += 40;
        elseif ($length >= 1000) $score += 30;
        elseif ($length >= 500) $score += 20;
        else $score += 10;
        
        $sentences = preg_split('/[。！？]/', $content);
        $avgSentenceLength = $length / max(count($sentences), 1);
        
        if ($avgSentenceLength >= 30 && $avgSentenceLength <= 80) $score += 30;
        elseif ($avgSentenceLength >= 15 && $avgSentenceLength <= 120) $score += 20;
        else $score += 10;
        
        $paragraphs = preg_split('/\n\s*\n/', trim($content));
        if (count($paragraphs) >= 5) $score += 30;
        elseif (count($paragraphs) >= 3) $score += 20;
        else $score += 10;
        
        return $score;
    }
    
    private function checkKeywordInTitle($title, $keywords) {
        if (!$title) return false;
        
        $titleLower = mb_strtolower($title);
        foreach (array_keys($keywords) as $keyword) {
            if (strpos($titleLower, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }
    
    private function generateSeoRecommendations($page, $analysis) {
        $recommendations = [];
        $keywords = $analysis['keywords'];
        $mainTopic = $analysis['main_topic'];
        
        if (empty($page['title'])) {
            $recommendations[] = 'タイトルタグが設定されていません。メインキーワードを含むタイトルを設定してください。';
        } elseif (mb_strlen($page['title']) < 20) {
            $recommendations[] = 'タイトルが短すぎます。20-60文字で詳細なタイトルを設定してください。';
        } elseif (mb_strlen($page['title']) > 60) {
            $recommendations[] = 'タイトルが長すぎます。60文字以内に収めることをお勧めします。';
        }
        
        if (empty($page['meta_description'])) {
            $recommendations[] = 'メタディスクリプションが設定されていません。120-160文字で魅力的な説明を設定してください。';
        } elseif (mb_strlen($page['meta_description']) < 120) {
            $recommendations[] = 'メタディスクリプションが短すぎます。120-160文字で充実した説明を設定してください。';
        }
        
        $contentLength = mb_strlen($page['content_text']);
        if ($contentLength < 500) {
            $recommendations[] = 'コンテンツ量が不足しています。最低でも500文字以上、理想的には1000文字以上のコンテンツを作成してください。';
        }
        
        if (!$this->checkKeywordInTitle($page['title'], $keywords)) {
            $recommendations[] = "タイトルにメインキーワード「{$mainTopic}」を含めることを検討してください。";
        }
        
        if (count($keywords) < 5) {
            $recommendations[] = "キーワードの多様性を向上させるため、関連するキーワードをコンテンツに追加することを検討してください。";
        }
        
        return $recommendations;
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

$api = new AnalysisViewerAPI();
$api->handleRequest();
?>