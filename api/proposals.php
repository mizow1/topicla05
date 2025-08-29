<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

class ProposalsAPI {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        
        switch($method) {
            case 'GET':
                $this->getProposals();
                break;
            case 'POST':
                $this->handleProposalAction();
                break;
            default:
                $this->sendError('Method not allowed', 405);
        }
    }
    
    private function getProposals() {
        try {
            $proposalId = $_GET['proposal_id'] ?? null;
            
            if ($proposalId) {
                $this->getProposal($proposalId);
            } else {
                $this->getAllProposals();
            }
        } catch(Exception $e) {
            $this->sendError('提案の取得に失敗しました: ' . $e->getMessage());
        }
    }
    
    private function getProposal($proposalId) {
        $query = "SELECT tcp.*, pa.main_topic, pa.keywords, p.title as page_title, p.url as page_url 
                  FROM topic_cluster_proposals tcp
                  JOIN page_analyses pa ON tcp.page_analysis_id = pa.id
                  JOIN pages p ON pa.page_id = p.id
                  WHERE tcp.id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$proposalId]);
        $proposal = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$proposal) {
            $this->sendError('提案が見つかりません');
            return;
        }
        
        $proposal['structure'] = json_decode($proposal['structure'], true);
        $proposal['keywords'] = json_decode($proposal['keywords'], true);
        
        $this->sendSuccess($proposal);
    }
    
    private function getAllProposals() {
        $query = "SELECT tcp.*, pa.main_topic, p.title as page_title, p.url as page_url 
                  FROM topic_cluster_proposals tcp
                  JOIN page_analyses pa ON tcp.page_analysis_id = pa.id
                  JOIN pages p ON pa.page_id = p.id
                  ORDER BY tcp.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $proposals = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($proposals as &$proposal) {
            $proposal['structure'] = json_decode($proposal['structure'], true);
        }
        
        $this->sendSuccess($proposals);
    }
    
    private function handleProposalAction() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $proposalId = $input['proposal_id'] ?? null;
            $action = $input['action'] ?? null;
            
            if (!$proposalId || !$action) {
                $this->sendError('提案IDとアクションが必要です');
                return;
            }
            
            if (!in_array($action, ['approve', 'reject'])) {
                $this->sendError('無効なアクションです');
                return;
            }
            
            $newStatus = $action === 'approve' ? 'approved' : 'rejected';
            
            $updateQuery = "UPDATE topic_cluster_proposals SET status = ? WHERE id = ?";
            $stmt = $this->conn->prepare($updateQuery);
            
            if ($stmt->execute([$newStatus, $proposalId])) {
                if ($action === 'approve') {
                    $this->createArticleProposals($proposalId);
                }
                
                $message = $action === 'approve' ? '提案を採用し、記事提案を生成しました' : '提案を却下しました';
                $this->sendSuccess(['proposal_id' => $proposalId, 'status' => $newStatus], $message);
            } else {
                $this->sendError('提案の更新に失敗しました');
            }
        } catch(Exception $e) {
            $this->sendError('提案処理中にエラーが発生しました: ' . $e->getMessage());
        }
    }
    
    private function createArticleProposals($proposalId) {
        $proposalQuery = "SELECT tcp.*, pa.main_topic, pa.keywords 
                          FROM topic_cluster_proposals tcp
                          JOIN page_analyses pa ON tcp.page_analysis_id = pa.id
                          WHERE tcp.id = ?";
        
        $stmt = $this->conn->prepare($proposalQuery);
        $stmt->execute([$proposalId]);
        $proposal = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$proposal) return;
        
        $structure = json_decode($proposal['structure'], true);
        $keywords = json_decode($proposal['keywords'], true);
        $mainTopic = $proposal['main_topic'];
        
        $articleProposals = $this->generateArticleProposals($structure, $keywords, $mainTopic, $proposal['cluster_type']);
        
        foreach ($articleProposals as $index => $articleProposal) {
            $insertQuery = "INSERT INTO article_proposals (cluster_proposal_id, proposal_number, title, meta_description, outline, is_recommended, recommendation_reason) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $insertStmt = $this->conn->prepare($insertQuery);
            
            $insertStmt->execute([
                $proposalId,
                $index + 1,
                $articleProposal['title'],
                $articleProposal['meta_description'],
                json_encode($articleProposal['outline'], JSON_UNESCAPED_UNICODE),
                $articleProposal['is_recommended'],
                $articleProposal['recommendation_reason']
            ]);
        }
    }
    
    private function generateArticleProposals($structure, $keywords, $mainTopic, $clusterType) {
        $proposals = [];
        $targetKeywords = $structure['target_keywords'] ?? array_keys($keywords);
        
        if ($clusterType === 'pillar') {
            $proposals[] = [
                'title' => "{$mainTopic}の完全ガイド - 初心者から上級者まで",
                'meta_description' => "{$mainTopic}について知っておくべきすべての情報を網羅的に解説。基本から応用まで、この1記事ですべてが分かります。",
                'outline' => $this->generatePillarOutline($mainTopic, $targetKeywords),
                'is_recommended' => 1,
                'recommendation_reason' => 'ピラーページとして網羅性が高く、SEO効果が期待できる構成です。'
            ];
            
            $proposals[] = [
                'title' => "{$mainTopic}入門 - わかりやすく基本を解説",
                'meta_description' => "{$mainTopic}の基本をわかりやすく解説。初心者の方でも理解できるよう、ステップバイステップで説明します。",
                'outline' => $this->generateBeginnerOutline($mainTopic, $targetKeywords),
                'is_recommended' => 0,
                'recommendation_reason' => ''
            ];
            
            $proposals[] = [
                'title' => "{$mainTopic}の最新トレンドと将来展望",
                'meta_description' => "{$mainTopic}の最新動向や将来的な展望について詳しく解説。業界の専門家が分析する今後の予測も紹介。",
                'outline' => $this->generateTrendOutline($mainTopic, $targetKeywords),
                'is_recommended' => 0,
                'recommendation_reason' => ''
            ];
        } else {
            $combinedKeywords = implode('×', array_slice($targetKeywords, 0, 2));
            
            $proposals[] = [
                'title' => "{$combinedKeywords}の実践ガイド - {$mainTopic}での活用法",
                'meta_description' => "{$combinedKeywords}を{$mainTopic}で効果的に活用する方法を実例とともに詳しく解説します。",
                'outline' => $this->generateClusterOutline($combinedKeywords, $mainTopic, $targetKeywords),
                'is_recommended' => 1,
                'recommendation_reason' => 'ピラーページを支援し、検索意図に合致した実践的な内容です。'
            ];
            
            $proposals[] = [
                'title' => "{$combinedKeywords}の基本知識と重要ポイント",
                'meta_description' => "{$combinedKeywords}について知っておくべき基本知識と重要なポイントを分かりやすく説明します。",
                'outline' => $this->generateBasicClusterOutline($combinedKeywords, $mainTopic, $targetKeywords),
                'is_recommended' => 0,
                'recommendation_reason' => ''
            ];
            
            $proposals[] = [
                'title' => "{$combinedKeywords}のよくある質問と回答",
                'meta_description' => "{$combinedKeywords}に関してよく寄せられる質問とその回答をまとめました。疑問解決にお役立てください。",
                'outline' => $this->generateFAQOutline($combinedKeywords, $mainTopic, $targetKeywords),
                'is_recommended' => 0,
                'recommendation_reason' => ''
            ];
        }
        
        return $proposals;
    }
    
    private function generatePillarOutline($mainTopic, $keywords) {
        return [
            'h1' => "{$mainTopic}の完全ガイド",
            'sections' => [
                [
                    'h2' => "{$mainTopic}とは何か？基本概念の解説",
                    'subsections' => [
                        "{$mainTopic}の定義と特徴",
                        "なぜ{$mainTopic}が重要なのか",
                        "基本的な仕組みや原理"
                    ]
                ],
                [
                    'h2' => "{$mainTopic}の種類と分類",
                    'subsections' => [
                        "主要な分類方法",
                        "それぞれの特徴と違い",
                        "用途に応じた選び方"
                    ]
                ],
                [
                    'h2' => "{$mainTopic}の実践的な活用方法",
                    'subsections' => [
                        "初心者向けの始め方",
                        "効果的な活用テクニック",
                        "よくある失敗と対策"
                    ]
                ],
                [
                    'h2' => "{$mainTopic}の最新動向と将来性",
                    'subsections' => [
                        "業界の現状と課題",
                        "技術革新の影響",
                        "今後の展望と予測"
                    ]
                ],
                [
                    'h2' => "まとめ：{$mainTopic}を成功させるポイント",
                    'subsections' => [
                        "重要なポイントの整理",
                        "次のステップとおすすめ行動",
                        "さらなる学習リソース"
                    ]
                ]
            ]
        ];
    }
    
    private function generateBeginnerOutline($mainTopic, $keywords) {
        return [
            'h1' => "{$mainTopic}入門ガイド",
            'sections' => [
                [
                    'h2' => "{$mainTopic}とは？初心者にもわかりやすく解説",
                    'subsections' => [
                        "簡単な説明と具体例",
                        "日常生活での関わり",
                        "基本用語の解説"
                    ]
                ],
                [
                    'h2' => "{$mainTopic}を始める前に知っておくこと",
                    'subsections' => [
                        "必要な準備や知識",
                        "コストと時間の目安",
                        "成功のための心構え"
                    ]
                ],
                [
                    'h2' => "ステップバイステップで始める{$mainTopic}",
                    'subsections' => [
                        "第1ステップ：基本の理解",
                        "第2ステップ：実践の開始",
                        "第3ステップ：継続と改善"
                    ]
                ]
            ]
        ];
    }
    
    private function generateTrendOutline($mainTopic, $keywords) {
        return [
            'h1' => "{$mainTopic}の最新トレンドと将来展望",
            'sections' => [
                [
                    'h2' => "2024年の{$mainTopic}業界動向",
                    'subsections' => [
                        "市場規模と成長率",
                        "注目される技術革新",
                        "主要プレーヤーの動き"
                    ]
                ],
                [
                    'h2' => "新しい技術とサービスの登場",
                    'subsections' => [
                        "革新的な技術の紹介",
                        "サービスの進化と特徴",
                        "ユーザー体験の向上"
                    ]
                ],
                [
                    'h2' => "将来予測と対策",
                    'subsections' => [
                        "5年後の展望",
                        "準備すべきこと",
                        "機会とリスクの分析"
                    ]
                ]
            ]
        ];
    }
    
    private function generateClusterOutline($keywords, $mainTopic, $allKeywords) {
        return [
            'h1' => "{$keywords}の実践活用ガイド",
            'sections' => [
                [
                    'h2' => "{$keywords}の基本理解",
                    'subsections' => [
                        "概要と重要性",
                        "{$mainTopic}との関係性",
                        "活用場面の紹介"
                    ]
                ],
                [
                    'h2' => "実践的な活用方法",
                    'subsections' => [
                        "具体的な手順と方法",
                        "成功事例の紹介",
                        "効果測定の仕方"
                    ]
                ],
                [
                    'h2' => "よくある課題と解決策",
                    'subsections' => [
                        "典型的な問題点",
                        "解決のためのアプローチ",
                        "専門家のアドバイス"
                    ]
                ]
            ]
        ];
    }
    
    private function generateBasicClusterOutline($keywords, $mainTopic, $allKeywords) {
        return [
            'h1' => "{$keywords}の基本知識",
            'sections' => [
                [
                    'h2' => "{$keywords}とは何か",
                    'subsections' => [
                        "定義と特徴",
                        "歴史と発展",
                        "現在の位置づけ"
                    ]
                ],
                [
                    'h2' => "重要なポイントと注意事項",
                    'subsections' => [
                        "押さえておくべき要点",
                        "よくある誤解",
                        "注意すべき点"
                    ]
                ]
            ]
        ];
    }
    
    private function generateFAQOutline($keywords, $mainTopic, $allKeywords) {
        return [
            'h1' => "{$keywords}のよくある質問",
            'sections' => [
                [
                    'h2' => "基本的な質問と回答",
                    'subsections' => [
                        "Q1: {$keywords}とは何ですか？",
                        "Q2: 初心者でも始められますか？",
                        "Q3: どのくらいの時間が必要ですか？"
                    ]
                ],
                [
                    'h2' => "実践に関する質問",
                    'subsections' => [
                        "Q4: 効果的な方法は何ですか？",
                        "Q5: よくある失敗は何ですか？",
                        "Q6: 成功のコツを教えてください"
                    ]
                ]
            ]
        ];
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

$api = new ProposalsAPI();
$api->handleRequest();
?>