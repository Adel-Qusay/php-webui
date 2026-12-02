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
                            <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width:0">
                                <div class="fw-semibold text-truncate" id="kbTitle">—</div>
                                <input type="text" id="kbRenameInput" class="form-control form-control-sm ec-input d-none" maxlength="60" style="max-width:280px" aria-label="<?= $esc($i18n['rename_knowledge_base']) ?>">
                            </div>
                            <div class="d-flex gap-2">
                                <input type="file" id="kbFileInput" class="d-none" multiple accept=".pdf,.docx,.pptx,.txt,.md,.csv,.json,.png,.jpg,.jpeg,.webp">
                                <?php if ($isAdmin): ?>
                                    <button type="button" class="btn btn-sm ec-btn-outline" id="kbProcessQueueBtn" title="<?= $esc($i18n['process_queue']) ?>" aria-label="<?= $esc($i18n['process_queue']) ?>">
                                        <i class="bi bi-play-fill"></i>
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm ec-btn-accent d-none" id="kbUploadBtn">
                                    <i class="bi bi-upload"></i> <span data-i18n="upload_documents"><?= $esc($i18n['upload_documents']) ?></span>
                                </button>
                                <button type="button" class="btn btn-sm ec-btn-accent d-none" id="kbRenameSaveBtn" title="<?= $esc($i18n['save']) ?>" aria-label="<?= $esc($i18n['save']) ?>">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                                <button type="button" class="btn btn-sm ec-btn-outline d-none" id="kbRenameCancelBtn" title="<?= $esc($i18n['cancel']) ?>" aria-label="<?= $esc($i18n['cancel']) ?>">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                                <button type="button" class="btn btn-sm ec-btn-outline d-none" id="kbRenameBtn" title="<?= $esc($i18n['rename']) ?>" aria-label="<?= $esc($i18n['rename']) ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-sm ec-btn-outline d-none" id="kbDeleteBtn">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                        <div class="small text-secondary mb-2" id="kbReadyHint"></div>
                        <div class="d-flex gap-2 align-items-center mb-2">
                            <input type="search" id="kbDocSearch" class="form-control form-control-sm ec-input" placeholder="<?= $esc($i18n['search']) ?>">
                            <span class="small text-secondary flex-shrink-0" id="kbDocMeta"></span>
                        </div>
                        <div class="ec-admin-list" id="kbDocsList"></div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <button type="button" class="btn btn-sm ec-btn-outline" id="kbDocsPrev" disabled aria-label="<?= $esc($i18n['previous']) ?>"><i class="bi bi-chevron-left"></i></button>
                            <button type="button" class="btn btn-sm ec-btn-outline" id="kbDocsNext" disabled aria-label="<?= $esc($i18n['next']) ?>"><i class="bi bi-chevron-right"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Knowledge document content preview -->
<div class="modal fade" id="kbPreviewModal" tabindex="-1" aria-labelledby="kbPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content ec-settings-modal">
            <div class="modal-header border-0">
                <div>
                    <h2 class="h6 mb-1" id="kbPreviewTitle">—</h2>
                    <div class="small text-secondary" id="kbPreviewMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $esc($i18n['close']) ?>"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex gap-2 align-items-center mb-2">
                    <input type="search" id="kbPreviewSearch" class="form-control form-control-sm ec-input" placeholder="<?= $esc($i18n['search']) ?>">
                    <span class="small text-secondary flex-shrink-0" id="kbPreviewCount"></span>
                </div>
                <div id="kbPreviewList"></div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <button type="button" class="btn btn-sm ec-btn-outline" id="kbPreviewPrev" disabled aria-label="<?= $esc($i18n['previous']) ?>"><i class="bi bi-chevron-left"></i></button>
                    <button type="button" class="btn btn-sm ec-btn-outline" id="kbPreviewNext" disabled aria-label="<?= $esc($i18n['next']) ?>"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>
