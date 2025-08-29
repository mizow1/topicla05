<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class ContentAnalyzer {
    private $conn;
    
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
        $pageId = $input['page_id'] ?? null;
        
        if (!$pageId) {
            $this->sendError('ページIDが必要です');
            return;
        }
        
        $this->analyzePage($pageId);
    }
    
    private function analyzePage($pageId) {
        try {
            $query = "SELECT * FROM pages WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$pageId]);
            $page = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$page) {
                $this->sendError('ページが見つかりません');
                return;
            }
            
            if ($page['analyzed']) {
                $this->sendError('このページは既に分析済みです');
                return;
            }
            
            $analysisResult = $this->performAnalysis($page);
            
            $this->saveAnalysis($pageId, $analysisResult);
            $this->createTopicClusterProposals($analysisResult);
            
            $updateQuery = "UPDATE pages SET analyzed = 1 WHERE id = ?";
            $updateStmt = $this->conn->prepare($updateQuery);
            $updateStmt->execute([$pageId]);
            
            $this->sendSuccess($analysisResult, 'ページの分析が完了しました');
            
        } catch(Exception $e) {
            $this->sendError('分析中にエラーが発生しました: ' . $e->getMessage());
        }
    }
    
    private function performAnalysis($page) {
        $content = $page['content_text'];
        $title = $page['title'];
        $metaDescription = $page['meta_description'];
        
        $keywords = $this->extractKeywords($content);
        $mainTopic = $this->identifyMainTopic($title, $content, $keywords);
        $analysisScore = $this->calculateAnalysisScore($page, $keywords);
        
        return [
            'page_id' => $page['id'],
            'main_topic' => $mainTopic,
            'keywords' => $keywords,
            'analysis_score' => $analysisScore,
            'content_length' => mb_strlen($content),
            'title_score' => $this->evaluateTitle($title, $keywords),
            'meta_description_score' => $this->evaluateMetaDescription($metaDescription, $keywords),
            'content_quality_score' => $this->evaluateContentQuality($content),
            'seo_recommendations' => $this->generateSeoRecommendations($page, $keywords, $mainTopic)
        ];
    }
    
    private function extractKeywords($content) {
        $content = mb_strtolower($content);
        $content = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $content);
        $words = array_filter(explode(' ', $content), function($word) {
            return mb_strlen($word) >= 2 && mb_strlen($word) <= 20;
        });
        
        $stopWords = ['です', 'ます', 'した', 'する', 'ある', 'この', 'その', 'それ', 'これ', 'また', 'さらに', 'など', 'として', 'について', 'により', 'による', 'では', 'でも', 'から', 'まで', 'こと', 'もの', 'ため', 'こと', 'よう', 'とき', 'ところ', 'なる', 'いう', 'いる', 'いく', 'くる', 'てる', 'でる', 'ない', 'ならない', 'れる', 'られる', 'せる', 'させる'];
        
        $words = array_filter($words, function($word) use ($stopWords) {
            return !in_array($word, $stopWords) && !is_numeric($word);
        });
        
        $wordCount = array_count_values($words);
        arsort($wordCount);
        
        return array_slice($wordCount, 0, 20, true);
    }
    
    private function identifyMainTopic($title, $content, $keywords) {
        if ($title) {
            $titleWords = explode(' ', mb_strtolower($title));
            foreach ($titleWords as $word) {
                if (mb_strlen($word) >= 3 && isset($keywords[$word])) {
                    return $word;
                }
            }
        }
        
        if (!empty($keywords)) {
            return array_key_first($keywords);
        }
        
        return 'トピック未特定';
    }
    
    private function calculateAnalysisScore($page, $keywords) {
        $score = 0;
        
        if (!empty($page['title'])) $score += 20;
        if (!empty($page['meta_description'])) $score += 15;
        
        $contentLength = mb_strlen($page['content_text']);
        if ($contentLength >= 1000) $score += 25;
        elseif ($contentLength >= 500) $score += 15;
        elseif ($contentLength >= 200) $score += 10;
        
        if (count($keywords) >= 10) $score += 20;
        elseif (count($keywords) >= 5) $score += 15;
        elseif (count($keywords) >= 3) $score += 10;
        
        $titleKeywordMatch = $this->checkKeywordInTitle($page['title'], $keywords);
        if ($titleKeywordMatch) $score += 20;
        
        return min($score, 100);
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
    
    private function generateSeoRecommendations($page, $keywords, $mainTopic) {
        $recommendations = [];
        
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
        
        return $recommendations;
    }
    
    private function saveAnalysis($pageId, $analysisResult) {
        $query = "INSERT INTO page_analyses (page_id, main_topic, keywords, topic_cluster_suggestions, analysis_score) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        
        $topicClusterSuggestions = $this->generateTopicClusterSuggestions($analysisResult);
        
        $stmt->execute([
            $pageId,
            $analysisResult['main_topic'],
            json_encode($analysisResult['keywords'], JSON_UNESCAPED_UNICODE),
            json_encode($topicClusterSuggestions, JSON_UNESCAPED_UNICODE),
            $analysisResult['analysis_score']
        ]);
        
        return $this->conn->lastInsertId();
    }
    
    private function generateTopicClusterSuggestions($analysisResult) {
        $mainTopic = $analysisResult['main_topic'];
        $keywords = array_keys($analysisResult['keywords']);
        
        $pillarSuggestion = [
            'type' => 'pillar',
            'title' => "{$mainTopic}の完全ガイド",
            'description' => "{$mainTopic}に関する包括的な情報をまとめたピラーページ",
            'target_keywords' => array_slice($keywords, 0, 5)
        ];
        
        $clusterSuggestions = [];
        $clusterKeywords = array_slice($keywords, 0, 10);
        
        foreach (array_chunk($clusterKeywords, 2) as $index => $keywordGroup) {
            $clusterSuggestions[] = [
                'type' => 'cluster',
                'title' => implode('×', $keywordGroup) . "について",
                'description' => "ピラーページをサポートするクラスターコンテンツ",
                'target_keywords' => $keywordGroup
            ];
        }
        
        return [
            'pillar' => $pillarSuggestion,
            'clusters' => $clusterSuggestions,
            'internal_linking_strategy' => [
                'pillar_to_clusters' => "メインピラーページから各クラスターページへリンク",
                'clusters_to_pillar' => "各クラスターページからメインピラーページへリンク",
                'cluster_to_cluster' => "関連するクラスターページ間でのクロスリンク"
            ]
        ];
    }
    
    private function createTopicClusterProposals($analysisResult) {
        $pageAnalysisId = $this->getPageAnalysisId($analysisResult['page_id']);
        $suggestions = $this->generateTopicClusterSuggestions($analysisResult);
        
        $pillarQuery = "INSERT INTO topic_cluster_proposals (page_analysis_id, cluster_type, title, description, structure) VALUES (?, ?, ?, ?, ?)";
        $pillarStmt = $this->conn->prepare($pillarQuery);
        $pillarStmt->execute([
            $pageAnalysisId,
            'pillar',
            $suggestions['pillar']['title'],
            $suggestions['pillar']['description'],
            json_encode($suggestions['pillar'], JSON_UNESCAPED_UNICODE)
        ]);
        
        foreach ($suggestions['clusters'] as $cluster) {
            $clusterStmt = $this->conn->prepare($pillarQuery);
            $clusterStmt->execute([
                $pageAnalysisId,
                'cluster',
                $cluster['title'],
                $cluster['description'],
                json_encode($cluster, JSON_UNESCAPED_UNICODE)
            ]);
        }
    }
    
    private function getPageAnalysisId($pageId) {
        $query = "SELECT id FROM page_analyses WHERE page_id = ? ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$pageId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['id'] : null;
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

$analyzer = new ContentAnalyzer();
$analyzer->handleRequest();
?>