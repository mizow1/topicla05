<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>記事提案 - SEO トピッククラスターツール</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .proposal-card {
            transition: transform 0.2s ease-in-out;
            cursor: pointer;
        }
        .proposal-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .proposal-card.recommended {
            border: 2px solid #28a745;
            background: linear-gradient(135deg, #f8fff8 0%, #e8f5e8 100%);
        }
        .recommendation-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            z-index: 10;
        }
        .outline-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .subsection {
            color: #6c757d;
            font-size: 0.9rem;
            margin-left: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-graph-up"></i> SEO トピッククラスターツール
            </a>
            <span class="navbar-text">記事提案</span>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> 提案内容について
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2">
                            <strong>採用された提案：</strong> 
                            <span id="proposalTitle" class="text-primary">読み込み中...</span>
                        </p>
                        <p class="mb-0">
                            以下の記事タイトル、メタディスクリプション、見出し構成から1つを選択してください。
                            推奨案には理由も表示されています。
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div id="articleProposalsContainer">
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">読み込み中...</span>
                </div>
                <p class="mt-2 text-muted">記事提案を読み込み中...</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        class ArticleProposalsViewer {
            constructor() {
                this.proposalId = this.getUrlParameter('proposal_id');
                if (!this.proposalId) {
                    this.showError('提案IDが指定されていません');
                    return;
                }
                this.loadProposal();
            }

            getUrlParameter(name) {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get(name);
            }

            async loadProposal() {
                try {
                    const response = await fetch(`api/article-proposals.php?proposal_id=${this.proposalId}`);
                    const result = await response.json();

                    if (result.status === 'success') {
                        this.displayProposals(result.data);
                    } else {
                        this.showError(result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showError('記事提案の読み込み中にエラーが発生しました');
                }
            }

            displayProposals(data) {
                document.getElementById('proposalTitle').textContent = data.cluster_proposal.title;

                const container = document.getElementById('articleProposalsContainer');
                
                if (!data.article_proposals || data.article_proposals.length === 0) {
                    container.innerHTML = `
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> まだ記事提案が生成されていません。
                        </div>
                    `;
                    return;
                }

                const proposalsHtml = data.article_proposals.map(proposal => `
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 proposal-card ${proposal.is_recommended ? 'recommended' : ''}" 
                             onclick="proposals.selectProposal(${proposal.id})">
                            ${proposal.is_recommended ? `
                                <div class="recommendation-badge">
                                    <span class="badge bg-success">
                                        <i class="bi bi-star-fill"></i> 推奨
                                    </span>
                                </div>
                            ` : ''}
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    提案 ${proposal.proposal_number}
                                    ${proposal.status === 'approved' ? '<span class="badge bg-success ms-2">採用済み</span>' : ''}
                                </h6>
                            </div>
                            <div class="card-body">
                                <h5 class="text-primary mb-3">${this.escapeHtml(proposal.title)}</h5>
                                
                                <div class="mb-3">
                                    <small class="text-muted fw-bold">メタディスクリプション:</small>
                                    <p class="text-secondary small mt-1">${this.escapeHtml(proposal.meta_description)}</p>
                                </div>

                                <div class="mb-3">
                                    <small class="text-muted fw-bold">記事構成:</small>
                                    <div class="mt-2">
                                        ${this.renderOutline(proposal.outline)}
                                    </div>
                                </div>

                                ${proposal.is_recommended && proposal.recommendation_reason ? `
                                    <div class="alert alert-success py-2">
                                        <small><i class="bi bi-lightbulb"></i> <strong>推奨理由:</strong><br>
                                        ${this.escapeHtml(proposal.recommendation_reason)}</small>
                                    </div>
                                ` : ''}
                            </div>
                            <div class="card-footer">
                                ${proposal.status === 'pending' ? `
                                    <button class="btn btn-success w-100" onclick="event.stopPropagation(); proposals.approveProposal(${proposal.id})">
                                        <i class="bi bi-check-circle"></i> この提案を採用して記事作成
                                    </button>
                                ` : proposal.status === 'approved' ? `
                                    <button class="btn btn-primary w-100" onclick="event.stopPropagation(); proposals.viewArticle(${proposal.id})">
                                        <i class="bi bi-eye"></i> 作成された記事を確認
                                    </button>
                                ` : `
                                    <span class="text-muted">
                                        <i class="bi bi-x-circle"></i> 却下された提案
                                    </span>
                                `}
                            </div>
                        </div>
                    </div>
                `).join('');

                container.innerHTML = `
                    <div class="row">
                        ${proposalsHtml}
                    </div>
                `;
            }

            renderOutline(outline) {
                if (!outline || typeof outline !== 'object') return '';

                let html = `<div class="outline-section">`;
                
                if (outline.h1) {
                    html += `<h6 class="text-dark">${this.escapeHtml(outline.h1)}</h6>`;
                }

                if (outline.sections && Array.isArray(outline.sections)) {
                    outline.sections.forEach(section => {
                        html += `<div class="mt-2"><strong>${this.escapeHtml(section.h2)}</strong></div>`;
                        if (section.subsections && Array.isArray(section.subsections)) {
                            section.subsections.forEach(sub => {
                                html += `<div class="subsection">・ ${this.escapeHtml(sub)}</div>`;
                            });
                        }
                    });
                }

                html += `</div>`;
                return html;
            }

            selectProposal(proposalId) {
                document.querySelectorAll('.proposal-card').forEach(card => {
                    card.classList.remove('border-primary');
                });
                event.currentTarget.classList.add('border-primary');
            }

            async approveProposal(proposalId) {
                const confirmMessage = 'この提案を採用して記事作成を開始しますか？\n記事の生成には少し時間がかかる場合があります。';
                if (!confirm(confirmMessage)) {
                    return;
                }

                try {
                    const response = await fetch('api/article-generator.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            proposal_id: proposalId,
                            action: 'generate'
                        })
                    });

                    const result = await response.json();

                    if (result.status === 'success') {
                        this.showAlert('記事の生成が完了しました！', 'success');
                        this.loadProposal(); // リロードして状態更新
                    } else {
                        this.showAlert(result.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showAlert('記事生成中にエラーが発生しました', 'danger');
                }
            }

            async viewArticle(proposalId) {
                try {
                    const response = await fetch(`api/articles.php?proposal_id=${proposalId}`);
                    const result = await response.json();

                    if (result.status === 'success' && result.data.length > 0) {
                        const article = result.data[0];
                        window.open(`article-viewer.php?article_id=${article.id}`, '_blank');
                    } else {
                        this.showAlert('記事が見つかりませんでした', 'warning');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.showAlert('記事の取得中にエラーが発生しました', 'danger');
                }
            }

            escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            showError(message) {
                document.getElementById('articleProposalsContainer').innerHTML = `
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

        const proposals = new ArticleProposalsViewer();
    </script>
</body>
</html>