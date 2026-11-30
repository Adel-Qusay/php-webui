<?php

declare(strict_types=1);

use App\Services\Security\InputValidator;

$esc = static fn (string $v): string => InputValidator::esc($v);
$isAdmin = ($user['role'] ?? '') === 'admin';
?>
<!-- Knowledge base modal -->
<div class="modal fade" id="knowledgeModal" tabindex="-1" aria-labelledby="knowledgeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content ec-settings-modal">
            <div class="modal-header border-0">
                <div>
                    <h2 class="h6 mb-1" id="knowledgeModalTitle" data-i18n="knowledge"><?= $esc($i18n['knowledge']) ?></h2>
                    <div class="small text-secondary" data-i18n="knowledge_hint"><?= $esc($i18n['knowledge_hint']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $esc($i18n['close']) ?>"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="ec-admin-list" id="kbList"></div>
                        <button type="button" class="btn btn-sm ec-btn-outline w-100 mt-2" id="kbNewBtn">
                            <i class="bi bi-plus-lg"></i> <span data-i18n="new_knowledge_base"><?= $esc($i18n['new_knowledge_base']) ?></span>
                        </button>

                        <form id="kbCreateForm" class="mt-2 d-none">
                            <input type="text" class="form-control form-control-sm ec-input mb-2" id="kbNameInput" maxlength="60" placeholder="<?= $esc($i18n['knowledge_name']) ?>">
                            <?php if ($isAdmin): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="kbSharedInput">
                                    <label class="form-check-label small" for="kbSharedInput" data-i18n="shared_knowledge"><?= $esc($i18n['shared_knowledge']) ?></label>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm ec-btn-accent flex-fill" data-i18n="save"><?= $esc($i18n['save']) ?></button>
                                <button type="button" class="btn btn-sm ec-btn-outline" id="kbCancelBtn" data-i18n="cancel"><?= $esc($i18n['cancel']) ?></button>
                            </div>
                        </form>
                    </div>

                    <div class="col-md-8">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div class="fw-semibold text-truncate" id="kbTitle">—</div>
                            <div class="d-flex gap-2">
                                <input type="file" id="kbFileInput" class="d-none" multiple accept=".pdf,.docx,.pptx,.txt,.md,.csv,.json,.png,.jpg,.jpeg,.webp">
                                <button type="button" class="btn btn-sm ec-btn-accent d-none" id="kbUploadBtn">
                                    <i class="bi bi-upload"></i> <span data-i18n="upload_documents"><?= $esc($i18n['upload_documents']) ?></span>
                                </button>
                                <button type="button" class="btn btn-sm ec-btn-outline d-none" id="kbDeleteBtn">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                        <div class="small text-secondary mb-2" id="kbReadyHint"></div>
                        <div class="ec-admin-list" id="kbDocsList"></div>

                        <?php if ($isAdmin): ?>
                            <div class="ec-provider-card mt-3 d-none" id="ragAdminSettings">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="ec-setting-name" data-i18n="rag_enabled"><?= $esc($i18n['rag_enabled']) ?></span>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="ragEnabledInput">
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="ec-label" for="ragEmbedProvider" data-i18n="embedding_provider"><?= $esc($i18n['embedding_provider']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="ragEmbedProvider"></select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="ec-label" for="ragEmbedModel" data-i18n="embedding_model"><?= $esc($i18n['embedding_model']) ?></label>
                                        <input type="text" class="form-control form-control-sm ec-input" id="ragEmbedModel" dir="ltr">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="ec-label" for="ragEmbedDim" data-i18n="embedding_dim"><?= $esc($i18n['embedding_dim']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="ragEmbedDim">
                                            <option value="768">768</option>
                                            <option value="1536">1536</option>
                                            <option value="3072">3072</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="ec-label" for="ragOcrProvider" data-i18n="ocr_provider"><?= $esc($i18n['ocr_provider']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="ragOcrProvider"></select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="ragOcrPurpose" data-i18n="ocr_purpose"><?= $esc($i18n['ocr_purpose']) ?></label>
                                        <select class="form-select form-select-sm ec-input" id="ragOcrPurpose">
                                            <option value="text_recognition" data-i18n="ocr_text"><?= $esc($i18n['ocr_text']) ?></option>
                                            <option value="rich_layout_recognition" data-i18n="ocr_rich"><?= $esc($i18n['ocr_rich']) ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="ragTopK" data-i18n="rag_top_k"><?= $esc($i18n['rag_top_k']) ?></label>
                                        <input type="number" min="1" max="20" class="form-control form-control-sm ec-input" id="ragTopK">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="ragMaxContext" data-i18n="rag_max_context"><?= $esc($i18n['rag_max_context']) ?></label>
                                        <input type="number" min="500" max="20000" step="100" class="form-control form-control-sm ec-input" id="ragMaxContext">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="ec-label" for="ragMaxPages" data-i18n="rag_max_pages"><?= $esc($i18n['rag_max_pages']) ?></label>
                                        <input type="number" min="1" max="1000" class="form-control form-control-sm ec-input" id="ragMaxPages">
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-2">
                                    <button type="button" class="btn btn-sm ec-btn-accent" id="ragSaveSettingsBtn" data-i18n="save"><?= $esc($i18n['save']) ?></button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
