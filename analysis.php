<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ページ分析結果 - SEO トピッククラスターツール</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .analysis-card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .keyword-tag {
            font-size: 0.875rem;
            margin: 0.125rem;
        }
        .score-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        .proposal-card {
            border-left: 4px solid #007bff;
        }
        .proposal-card.pillar {
            border-left-color: #dc3545;
        }
        .proposal-card.cluster {
            border-left-color: #28a745;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-graph-up"></i> SEO トピッククラスターツール
            </a>
            <span class="navbar-text">分析結果</span>
        </div>
    </nav>

    <div class="container mt-4">
        <div id="analysisContainer">
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">読み込み中...</span>
                </div>
                <p class="mt-2 text-muted">分析結果を読み込み中...</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        class AnalysisViewer {
            constructor() {
                this.pageId = this.getUrlParameter('page_id');
                if (!this.pageId) {
                    this.showError('ページIDが指定されていません');
                    return;
                }
                this.loadAnalysis();
            }

            getUrlParameter(name) {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get(name);
            }

            async loadAnalysis() {
                try {
                    const response = await fetch(`api/analysis-viewer.php?page_id=${this.pageId}`);
                    const result = await response.json();

                    if (result.status === 'success') {
                        this.displayAnalysis(result.data);
                    } else {
                        this.showError(result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showError('分析結果の読み込み中にエラーが発生しました');
                }
            }

            displayAnalysis(data) {
                const container = document.getElementById('analysisContainer');
                
                const html = `
                    <div class="row">
                        <div class="col-12">
                            <div class="card analysis-card mb-4">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-file-text"></i> ページ基本情報
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title">${this.escapeHtml(data.page.title || '無題')}</h6>
                                    <p class="card-text text-muted">
                                        <a href="${data.page.url}" target="_blank" class="text-decoration-none">
                                            ${this.escapeHtml(data.page.url)}
                                        </a>
                                    </p>
                                    ${data.page.meta_description ? 
                                        `<p class="card-text">${this.escapeHtml(data.page.meta_description)}</p>` : 
                                        '<p class="card-text text-muted">メタディスクリプションが設定されていません</p>'
                                    }
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card analysis-card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="bi bi-graph-up"></i> 分析スコア
                                    </h5>
                                </div>
                                <div class="card-body text-center">
                                    <div class="score-circle mx-auto mb-3" style="background-color: ${this.getScoreColor(data.analysis.analysis_score)}">
                                        ${data.analysis.analysis_score}
                                    </div>
                                    <p class="text-muted">総合スコア (100点満点)</p>
                                    
                                    <div class="row text-start mt-4">
                                        <div class="col-6">
                                            <h6>タイトル</h6>
                                            <div class="progress mb-2">
                                                <div class="progress-bar" style="width: ${data.analysis.title_score || 0}%"></div>
                                            </div>
                                            <small class="text-muted">${data.analysis.title_score || 0}/100</small>
                                        </div>
                                        <div class="col-6">
                                            <h6>メタ説明</h6>
                                            <div class="progress mb-2">
                                                <div class="progress-bar" style="width: ${data.analysis.meta_description_score || 0}%"></div>
                                            </div>
                                            <small class="text-muted">${data.analysis.meta_description_score || 0}/100</small>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <h6>コンテンツ品質</h6>
                                            <div class="progress mb-2">
                                                <div class="progress-bar" style="width: ${data.analysis.content_quality_score || 0}%"></div>
                                            </div>
                                            <small class="text-muted">${data.analysis.content_quality_score || 0}/100</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card analysis-card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="bi bi-tags"></i> 主要キーワード
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <p><strong>メイントピック:</strong> ${this.escapeHtml(data.analysis.main_topic)}</p>
                                    <div class="mt-3">
                                        ${this.renderKeywords(data.analysis.keywords)}
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            <i class="bi bi-info-circle"></i> 
                                            コンテンツ文字数: ${data.analysis.content_length?.toLocaleString() || 0} 文字
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    ${data.analysis.seo_recommendations && data.analysis.seo_recommendations.length > 0 ? `
                    <div class="row">
                        <div class="col-12">
                            <div class="card analysis-card mb-4">
                                <div class="card-header bg-warning">
                                    <h5 class="mb-0">
                                        <i class="bi bi-exclamation-triangle"></i> SEO改善提案
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled mb-0">
                                        ${data.analysis.seo_recommendations.map(rec => 
                                            `<li class="mb-2"><i class="bi bi-arrow-right text-warning"></i> ${this.escapeHtml(rec)}</li>`
                                        ).join('')}
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    ` : ''}

                    <div class="row">
                        <div class="col-12">
                            <div class="card analysis-card mb-4">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-diagram-3"></i> トピッククラスター提案
                                    </h5>
                                </div>
                                <div class="card-body">
                                    ${this.renderTopicClusterProposals(data.proposals)}
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                container.innerHTML = html;
            }

            renderKeywords(keywords) {
                if (!keywords || Object.keys(keywords).length === 0) {
                    return '<span class="text-muted">キーワードが検出されませんでした</span>';
                }

                return Object.entries(keywords)
                    .slice(0, 10)
                    .map(([keyword, count]) => 
                        `<span class="badge bg-primary keyword-tag">${this.escapeHtml(keyword)} (${count})</span>`
                    ).join(' ');
            }

            renderTopicClusterProposals(proposals) {
                if (!proposals || proposals.length === 0) {
                    return '<p class="text-muted">提案がありません</p>';
                }

                return proposals.map(proposal => `
                    <div class="card proposal-card ${proposal.cluster_type} mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="card-title">
                                        <i class="bi bi-${proposal.cluster_type === 'pillar' ? 'diagram-2' : 'circle'}"></i>
                                        ${this.escapeHtml(proposal.title)}
                                        <span class="badge bg-${proposal.cluster_type === 'pillar' ? 'danger' : 'success'} ms-2">
                                            ${proposal.cluster_type === 'pillar' ? 'ピラー' : 'クラスター'}
                                        </span>
                                    </h6>
                                    <p class="card-text text-muted">${this.escapeHtml(proposal.description)}</p>
                                    <small class="text-muted">
                                        作成日: ${new Date(proposal.created_at).toLocaleString('ja-JP')}
                                    </small>
                                </div>
                                <div class="btn-group-vertical">
                                    ${proposal.status === 'pending' ? `
                                        <button class="btn btn-success btn-sm" onclick="viewer.approveProposal(${proposal.id})">
                                            <i class="bi bi-check"></i> 採用
                                        </button>
                                        <button class="btn btn-outline-secondary btn-sm" onclick="viewer.rejectProposal(${proposal.id})">
                                            <i class="bi bi-x"></i> 却下
                                        </button>
                                    ` : proposal.status === 'approved' ? `
                                        <button class="btn btn-primary btn-sm" onclick="viewer.viewArticleProposals(${proposal.id})">
                                            <i class="bi bi-eye"></i> 記事提案を見る
                                        </button>
                                    ` : `
                                        <span class="badge bg-secondary">却下済み</span>
                                    `}
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }

            async approveProposal(proposalId) {
                try {
                    const response = await fetch('api/proposals.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            proposal_id: proposalId,
                            action: 'approve'
                        })
                    });

                    const result = await response.json();

                    if (result.status === 'success') {
                        this.showAlert('提案を採用しました', 'success');
                        this.loadAnalysis();
                    } else {
                        this.showAlert(result.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showAlert('エラーが発生しました', 'danger');
                }
            }

            viewArticleProposals(proposalId) {
                window.open(`articles.php?proposal_id=${proposalId}`, '_blank');
            }

            async rejectProposal(proposalId) {
                try {
                    const response = await fetch('api/proposals.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            proposal_id: proposalId,
                            action: 'reject'
                        })
                    });

                    const result = await response.json();

                    if (result.status === 'success') {
                        this.showAlert('提案を却下しました', 'info');
                        this.loadAnalysis();
                    } else {
                        this.showAlert(result.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showAlert('エラーが発生しました', 'danger');
                }
            }

            getScoreColor(score) {
                if (score >= 80) return '#28a745';
                if (score >= 60) return '#ffc107';
                if (score >= 40) return '#fd7e14';
                return '#dc3545';
            }

            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            showError(message) {
                document.getElementById('analysisContainer').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> ${message}
                    </div>
                `;
            }

            showAlert(message, type = 'info') {
                const alertId = 'alert-' + Date.now();
                const alertHtml = `
                    <div id="${alertId}" class="alert alert-${type} alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `;
                
                document.body.insertAdjacentHTML('beforeend', alertHtml);
                
                setTimeout(() => {
                    const alert = document.getElementById(alertId);
                    if (alert) {
                        alert.remove();
                    }
                }, 5000);
            }
        }

        const viewer = new AnalysisViewer();
    </script>
</body>
</html>