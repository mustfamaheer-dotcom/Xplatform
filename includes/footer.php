    <!-- Report Content Modal -->
    <div class="modal-backdrop" id="reportModal" hidden>
        <div class="modal-card">
            <div class="modal-header">
                <h3><i class="fa-regular fa-flag text-danger"></i> Report Content</h3>
                <button type="button" class="icon-btn" onclick="UniConnect.closeModal('reportModal')">&times;</button>
            </div>
            <form id="reportForm">
                <input type="hidden" name="target_type" id="reportTargetType">
                <input type="hidden" name="target_id" id="reportTargetId">
                <div class="form-group">
                    <label for="reportReason">Reason</label>
                    <select name="reason" id="reportReason" class="form-control" required>
                        <option value="">Select a reason...</option>
                        <option value="Spam or self-promotion">Spam or self-promotion</option>
                        <option value="Harassment or hate speech">Harassment or hate speech</option>
                        <option value="Academic dishonesty">Academic dishonesty</option>
                        <option value="Inappropriate content">Inappropriate content</option>
                        <option value="Off-topic">Off-topic / Misleading</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reportDetails">Additional details (optional)</label>
                    <textarea name="details" id="reportDetails" class="form-control" rows="3" placeholder="Provide context for moderators..."></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="UniConnect.closeModal('reportModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Submit Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="toastContainer" class="toast-container" aria-live="polite"></div>

    <!-- Mobile Bottom Navigation -->
    <?php if (!empty($currentUser)): ?>
    <nav class="mobile-bottom-nav" aria-label="Mobile navigation">
        <a href="<?= e(url('dashboard.php')) ?>" class="<?= ($activeNav ?? '') === 'home' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i><span>Feed</span></a>
        <a href="<?= e(url('pages/explore.php')) ?>" class="<?= ($activeNav ?? '') === 'explore' ? 'active' : '' ?>"><i class="fa-solid fa-compass"></i><span>Explore</span></a>
        <a href="<?= e(url('pages/communities.php')) ?>" class="<?= ($activeNav ?? '') === 'communities' ? 'active' : '' ?>"><i class="fa-solid fa-users"></i><span>Groups</span></a>
        <a href="<?= e(url('pages/messages.php')) ?>" class="<?= ($activeNav ?? '') === 'messages' ? 'active' : '' ?>"><i class="fa-regular fa-comment-dots"></i><span>Chat</span></a>
        <a href="<?= e(url('pages/resources.php')) ?>" class="<?= ($activeNav ?? '') === 'resources' ? 'active' : '' ?>"><i class="fa-solid fa-book-open"></i><span>Files</span></a>
    </nav>
    <?php endif; ?>

    <script src="<?= e(url('assets/js/main.js')) ?>"></script>
    <script src="<?= e(url('assets/js/search.js')) ?>"></script>
    <script src="<?= e(url('assets/js/notifications.js')) ?>"></script>
    <?php if (!empty($extraJs) && is_array($extraJs)): ?>
        <?php foreach ($extraJs as $jsFile): ?>
            <script src="<?= e(url($jsFile)) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
