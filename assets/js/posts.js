/**
 * UniConnect - Posts, Feed Pagination, Likes, Comments, Save & Share
 */
(function () {
    'use strict';

    let currentFeed = 'latest';
    let currentPage = 1;
    let currentCommunityId = null;

    function togglePostMenu(postId) {
        const menu = document.getElementById('postMenu-' + postId);
        if (!menu) return;
        const wasHidden = menu.hidden;
        document.querySelectorAll('.post-card .dropdown-menu').forEach(el => { el.hidden = true; });
        menu.hidden = !wasHidden;
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.post-card .user-menu-wrap')) {
            document.querySelectorAll('.post-card .dropdown-menu').forEach(el => { el.hidden = true; });
        }
    });

    async function toggleLike(postId) {
        const res = await UniConnect.api('api/likes.php', {
            method: 'POST',
            body: JSON.stringify({ type: 'post', id: postId }),
        });
        if (!res.success) {
            UniConnect.toast(res.message || 'Could not update like.', 'error');
            return;
        }
        const btn = document.getElementById('likeBtn-' + postId);
        const countEl = document.getElementById('likeCount-' + postId);
        if (btn) {
            btn.classList.toggle('liked', res.liked);
            const icon = btn.querySelector('i');
            if (icon) icon.className = (res.liked ? 'fa-solid' : 'fa-regular') + ' fa-heart';
        }
        if (countEl) countEl.textContent = res.count;
    }

    async function toggleSave(postId) {
        const res = await UniConnect.api('api/posts.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'save', post_id: postId }),
        });
        if (!res.success) {
            UniConnect.toast(res.message || 'Could not save post.', 'error');
            return;
        }
        const btn = document.getElementById('saveBtn-' + postId);
        if (btn) {
            btn.classList.toggle('saved', res.saved);
            const icon = btn.querySelector('i');
            const label = btn.querySelector('span');
            if (icon) icon.className = (res.saved ? 'fa-solid' : 'fa-regular') + ' fa-bookmark';
            if (label) label.textContent = res.saved ? 'Saved' : 'Save';
        }
        UniConnect.toast(res.saved ? 'Post saved to bookmarks.' : 'Removed from saved posts.', 'success');
    }

    async function sharePost(postId) {
        const note = prompt('Add a note to share this post with your network (optional):', 'Worth checking out!');
        if (note === null) return;
        const res = await UniConnect.api('api/posts.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'share', post_id: postId, note }),
        });
        if (!res.success) {
            UniConnect.toast(res.message || 'Could not share post.', 'error');
            return;
        }
        const countEl = document.getElementById('shareCount-' + postId);
        if (countEl) countEl.textContent = Number(countEl.textContent || 0) + 1;
        const feedList = document.getElementById('feedList');
        if (feedList && res.html) {
            feedList.insertAdjacentHTML('afterbegin', res.html);
        }
        UniConnect.toast('Post shared to your feed!', 'success');
    }

    async function deletePost(postId) {
        if (!confirm('Are you sure you want to delete this post?')) return;
        const res = await UniConnect.api('api/posts.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', post_id: postId }),
        });
        if (!res.success) {
            UniConnect.toast(res.message || 'Could not delete post.', 'error');
            return;
        }
        const card = document.getElementById('post-' + postId);
        if (card) card.remove();
        UniConnect.toast('Post deleted.', 'success');
    }

    function openEditPost(postId) {
        const titleEl = document.getElementById('postTitle-' + postId);
        const contentEl = document.getElementById('postContent-' + postId);
        document.getElementById('editPostId').value = postId;
        document.getElementById('editPostTitle').value = titleEl ? titleEl.textContent.trim() : '';
        document.getElementById('editPostContent').value = contentEl ? contentEl.textContent.trim() : '';
        UniConnect.openModal('editPostModal');
    }

    async function loadComments(postId) {
        const list = document.getElementById('commentsList-' + postId);
        if (!list) return;
        list.innerHTML = '<div class="text-xs text-muted">Loading comments...</div>';
        const res = await UniConnect.api('api/comments.php?post_id=' + postId);
        if (!res.success) {
            list.innerHTML = '<div class="text-xs text-danger">Failed to load comments.</div>';
            return;
        }
        if (!res.comments.length) {
            list.innerHTML = '<div class="text-xs text-muted">No comments yet. Be the first to reply!</div>';
            return;
        }
        list.innerHTML = res.comments.map(c => `
            <div class="comment-item ${c.parent_id ? 'reply' : ''}" id="comment-${c.id}">
                <span class="avatar-xs avatar-initials">${UniConnect.escapeHtml(c.initials)}</span>
                <div class="comment-bubble">
                    <div class="comment-meta">
                        <strong class="text-xs">${UniConnect.escapeHtml(c.author_name)}</strong>
                        <span class="text-xs text-muted">${UniConnect.escapeHtml(c.time_ago)}</span>
                    </div>
                    <div>${UniConnect.escapeHtml(c.content)}</div>
                    <div class="flex gap-1 mt-1">
                        <button type="button" class="btn-ghost text-xs" style="border:none;cursor:pointer;padding:0;" onclick="UniConnectPosts.replyToComment(${postId}, ${c.id}, '${UniConnect.escapeHtml(c.author_name)}')">Reply</button>
                        ${c.can_delete ? `<button type="button" class="btn-ghost text-xs text-danger" style="border:none;cursor:pointer;padding:0;" onclick="UniConnectPosts.deleteComment(${c.id}, ${postId})">Delete</button>` : ''}
                    </div>
                </div>
            </div>
        `).join('');
    }

    function toggleComments(postId) {
        const box = document.getElementById('commentsBox-' + postId);
        if (!box) return;
        box.hidden = !box.hidden;
        if (!box.hidden) {
            loadComments(postId);
        }
    }

    function replyToComment(postId, parentId, authorName) {
        const input = document.getElementById('commentInput-' + postId);
        if (!input) return;
        input.dataset.parentId = parentId;
        input.placeholder = 'Replying to ' + authorName + '...';
        input.focus();
    }

    async function submitComment(e, postId) {
        e.preventDefault();
        const input = document.getElementById('commentInput-' + postId);
        const content = input.value.trim();
        if (!content) return false;

        const parentId = input.dataset.parentId ? parseInt(input.dataset.parentId, 10) : null;
        const res = await UniConnect.api('api/comments.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'create', post_id: postId, parent_id: parentId, content }),
        });
        if (!res.success) {
            UniConnect.toast(res.message || 'Could not post comment.', 'error');
            return false;
        }
        input.value = '';
        delete input.dataset.parentId;
        input.placeholder = 'Write a helpful comment...';
        const countEl = document.getElementById('commentCount-' + postId);
        if (countEl) countEl.textContent = res.comments_count;
        await loadComments(postId);
        return false;
    }

    async function deleteComment(commentId, postId) {
        const res = await UniConnect.api('api/comments.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', comment_id: commentId }),
        });
        if (res.success) {
            await loadComments(postId);
            const countEl = document.getElementById('commentCount-' + postId);
            if (countEl) countEl.textContent = Math.max(0, Number(countEl.textContent || 1) - 1);
        }
    }

    async function fetchFeed(feed, page, append = false) {
        const feedList = document.getElementById('feedList');
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        if (!feedList) return;

        let query = `api/posts.php?feed=${encodeURIComponent(feed)}&page=${page}`;
        if (currentCommunityId) query += `&community_id=${currentCommunityId}`;

        const res = await UniConnect.api(query);
        if (!res.success) {
            UniConnect.toast('Failed to load posts.', 'error');
            return;
        }

        if (append) {
            feedList.insertAdjacentHTML('beforeend', res.html);
        } else {
            feedList.innerHTML = res.html || '<div class="card empty-state"><i class="fa-regular fa-newspaper"></i><p>No posts found in this feed yet.</p></div>';
        }

        if (loadMoreBtn) {
            loadMoreBtn.hidden = !res.has_more;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const feedList = document.getElementById('feedList');
        if (feedList && feedList.dataset.communityId) {
            currentCommunityId = parseInt(feedList.dataset.communityId, 10);
        }

        // Composer form
        const composerForm = document.getElementById('createPostForm');
        if (composerForm) {
            composerForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = composerForm.querySelector('button[type="submit"]');
                btn.disabled = true;
                const formData = new FormData(composerForm);
                formData.append('action', 'create');

                const res = await UniConnect.api('api/posts.php', {
                    method: 'POST',
                    body: formData,
                });
                btn.disabled = false;

                if (!res.success) {
                    UniConnect.toast(res.message || 'Could not publish post.', 'error');
                    return;
                }
                composerForm.reset();
                const empty = feedList.querySelector('.empty-state');
                if (empty) empty.remove();
                if (res.html) feedList.insertAdjacentHTML('afterbegin', res.html);
                UniConnect.toast('Post published!', 'success');
            });
        }

        // Edit post form
        const editForm = document.getElementById('editPostForm');
        if (editForm) {
            editForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const postId = parseInt(document.getElementById('editPostId').value, 10);
                const title = document.getElementById('editPostTitle').value.trim();
                const content = document.getElementById('editPostContent').value.trim();

                const res = await UniConnect.api('api/posts.php', {
                    method: 'POST',
                    body: JSON.stringify({ action: 'edit', post_id: postId, title, content }),
                });
                if (!res.success) {
                    UniConnect.toast(res.message || 'Could not update post.', 'error');
                    return;
                }
                const titleEl = document.getElementById('postTitle-' + postId);
                const contentEl = document.getElementById('postContent-' + postId);
                if (titleEl) titleEl.textContent = title;
                if (contentEl) contentEl.textContent = content;
                UniConnect.closeModal('editPostModal');
                UniConnect.toast('Post updated.', 'success');
            });
        }

        // Feed tabs
        document.querySelectorAll('.feed-tabs .tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.feed-tabs .tab-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentFeed = btn.dataset.feed;
                currentPage = 1;
                fetchFeed(currentFeed, currentPage, false);
            });
        });

        // Load more
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', () => {
                currentPage += 1;
                fetchFeed(currentFeed, currentPage, true);
            });
        }
    });

    window.UniConnectPosts = {
        togglePostMenu,
        toggleLike,
        toggleSave,
        sharePost,
        deletePost,
        openEditPost,
        toggleComments,
        replyToComment,
        submitComment,
        deleteComment,
    };
})();
