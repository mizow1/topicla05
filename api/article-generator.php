<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class ArticleGenerator {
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
        $proposalId = $input['proposal_id'] ?? null;
        $action = $input['action'] ?? null;
        
        if (!$proposalId || $action !== 'generate') {
            $this->sendError('提案IDとアクションが必要です');
            return;
        }
        
        $this->generateArticle($proposalId);
    }
    
    private function generateArticle($proposalId) {
        try {
            $proposalQuery = "SELECT * FROM article_proposals WHERE id = ?";
            $stmt = $this->conn->prepare($proposalQuery);
            $stmt->execute([$proposalId]);
            $proposal = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$proposal) {
                $this->sendError('記事提案が見つかりません');
                return;
            }
            
            if ($proposal['status'] === 'approved') {
                $this->sendError('この提案は既に採用済みです');
                return;
            }
            
            $existingArticleQuery = "SELECT id FROM articles WHERE article_proposal_id = ?";
            $existingStmt = $this->conn->prepare($existingArticleQuery);
            $existingStmt->execute([$proposalId]);
            
            if ($existingStmt->fetch()) {
                $this->sendError('この提案の記事は既に作成されています');
                return;
            }
            
            $outline = json_decode($proposal['outline'], true);
            $articleContent = $this->generateFullArticle(
                $proposal['title'],
                $proposal['meta_description'],
                $outline
            );
            
            $markdownContent = $this->generateMarkdownContent($proposal['title'], $outline, $articleContent);
            
            $updateProposalQuery = "UPDATE article_proposals SET status = 'approved' WHERE id = ?";
            $updateStmt = $this->conn->prepare($updateProposalQuery);
            $updateStmt->execute([$proposalId]);
            
            $insertArticleQuery = "INSERT INTO articles (article_proposal_id, title, meta_description, content, markdown_content, status) VALUES (?, ?, ?, ?, ?, ?)";
            $insertStmt = $this->conn->prepare($insertArticleQuery);
            $insertStmt->execute([
                $proposalId,
                $proposal['title'],
                $proposal['meta_description'],
                $articleContent['html'],
                $markdownContent,
                'completed'
            ]);
            
            $articleId = $this->conn->lastInsertId();
            
            $this->sendSuccess([
                'article_id' => $articleId,
                'title' => $proposal['title']
            ], '記事が正常に生成されました');
            
        } catch(Exception $e) {
            $this->sendError('記事生成中にエラーが発生しました: ' . $e->getMessage());
        }
    }
    
    private function generateFullArticle($title, $metaDescription, $outline) {
        $html = "<article>\n";
        $html .= "<header>\n";
        $html .= "<h1>" . htmlspecialchars($title) . "</h1>\n";
        $html .= "<div class=\"meta-description\">" . htmlspecialchars($metaDescription) . "</div>\n";
        $html .= "</header>\n\n";
        
        $html .= "<div class=\"introduction\">\n";
        $html .= "<p>この記事では、" . htmlspecialchars($title) . "について詳しく解説します。</p>\n";
        $html .= "<p>" . htmlspecialchars($metaDescription) . "</p>\n";
        $html .= "</div>\n\n";
        
        if (isset($outline['sections']) && is_array($outline['sections'])) {
            foreach ($outline['sections'] as $index => $section) {
                $html .= "<section class=\"content-section\">\n";
                $html .= "<h2>" . htmlspecialchars($section['h2']) . "</h2>\n";
                
                $html .= $this->generateSectionContent($section['h2'], $index + 1);
                
                if (isset($section['subsections']) && is_array($section['subsections'])) {
                    foreach ($section['subsections'] as $subsection) {
                        $html .= "<h3>" . htmlspecialchars($subsection) . "</h3>\n";
                        $html .= $this->generateSubsectionContent($subsection);
                    }
                }
                
                $html .= "</section>\n\n";
            }
        }
        
        $html .= "<footer class=\"article-conclusion\">\n";
        $html .= "<h2>まとめ</h2>\n";
        $html .= "<p>この記事では、" . htmlspecialchars($title) . "について包括的に解説しました。</p>\n";
        $html .= "<p>重要なポイントを理解して、実際の活用にお役立てください。</p>\n";
        $html .= "<p>さらに詳しい情報や質問がございましたら、お気軽にお問い合わせください。</p>\n";
        $html .= "</footer>\n";
        $html .= "</article>";
        
        return [
            'html' => $html,
            'word_count' => $this->countWords(strip_tags($html)),
            'sections_count' => isset($outline['sections']) ? count($outline['sections']) : 0
        ];
    }
    
    private function generateSectionContent($sectionTitle, $sectionNumber) {
        $templates = [
            "第{$sectionNumber}章では、{$sectionTitle}について詳しく見ていきましょう。この分野は特に重要な要素の一つです。",
            "{$sectionTitle}は、全体的な理解において欠かせない部分です。ここでは基本的な概念から実践的な応用まで幅広く解説します。",
            "ここでは{$sectionTitle}の核心に迫ります。実際の事例を交えながら、分かりやすく説明していきます。",
            "{$sectionTitle}について、専門的な視点から解説します。初心者の方でも理解できるよう、段階的に説明を進めていきます。"
        ];
        
        $selectedTemplate = $templates[$sectionNumber % count($templates)];
        
        $content = "<p>" . $selectedTemplate . "</p>\n";
        $content .= "<p>具体的には以下のような点が重要になります：</p>\n";
        $content .= "<ul>\n";
        $content .= "<li>基本的な理解と概念の把握</li>\n";
        $content .= "<li>実践的な応用方法の習得</li>\n";
        $content .= "<li>よくある課題とその解決策</li>\n";
        $content .= "<li>効果的な活用のためのポイント</li>\n";
        $content .= "</ul>\n";
        
        return $content;
    }
    
    private function generateSubsectionContent($subsectionTitle) {
        $templates = [
            "{$subsectionTitle}については、特に注意深く理解する必要があります。",
            "ここでは{$subsectionTitle}の重要な側面について説明します。",
            "{$subsectionTitle}に関して、実践的なアプローチを紹介します。",
            "{$subsectionTitle}の詳細について、具体例とともに解説します。"
        ];
        
        $randomTemplate = $templates[array_rand($templates)];
        
        $content = "<p>" . $randomTemplate . "</p>\n";
        $content .= "<p>この点に関しては、以下の要素が特に重要です：</p>\n";
        $content .= "<p>まず第一に、基本的な仕組みを理解することが大切です。次に、実際の活用場面を想定した練習を重ねることで、より深い理解が得られます。最後に、継続的な改善と最適化を心がけることで、長期的な成功につながります。</p>\n";
        
        return $content;
    }
    
    private function generateMarkdownContent($title, $outline, $articleContent) {
        $markdown = "# " . $title . "\n\n";
        
        $markdown .= "## 概要\n\n";
        $markdown .= "この記事では、" . $title . "について詳しく解説します。\n\n";
        
        if (isset($outline['sections']) && is_array($outline['sections'])) {
            foreach ($outline['sections'] as $section) {
                $markdown .= "## " . $section['h2'] . "\n\n";
                $markdown .= "このセクションでは、" . $section['h2'] . "について詳しく説明します。\n\n";
                
                if (isset($section['subsections']) && is_array($section['subsections'])) {
                    foreach ($section['subsections'] as $subsection) {
                        $markdown .= "### " . $subsection . "\n\n";
                        $markdown .= $subsection . "について、重要なポイントを解説します。\n\n";
                        $markdown .= "- 基本的な理解\n";
                        $markdown .= "- 実践的な応用\n";
                        $markdown .= "- よくある課題\n";
                        $markdown .= "- 解決策の提案\n\n";
                    }
                }
            }
        }
        
        $markdown .= "## まとめ\n\n";
        $markdown .= "この記事では、" . $title . "について包括的に解説しました。\n\n";
        $markdown .= "重要なポイント：\n\n";
        $markdown .= "1. 基本概念の理解\n";
        $markdown .= "2. 実践的な応用方法\n";
        $markdown .= "3. 継続的な改善\n\n";
        $markdown .= "これらの知識を活用して、効果的な成果を目指しましょう。\n";
        
        return $markdown;
    }
    
    private function countWords($text) {
        $text = preg_replace('/\s+/', ' ', trim($text));
        return mb_strlen(str_replace(' ', '', $text));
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

$generator = new ArticleGenerator();
$generator->handleRequest();
?>