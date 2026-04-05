document.addEventListener('DOMContentLoaded', () => {
    console.log('LikeReact.js loaded successfully');
    // Initialize reactions and comments for all posts
    initializeReactionsAndComments();
});

function initializeReactionsAndComments() {
    // Get all post containers
    const postContainers = document.querySelectorAll('.post-container');
    console.log(`Found ${postContainers.length} post containers`);
    
    postContainers.forEach((postContainer, index) => {
        console.log(`Initializing post ${index + 1}`);
        // Initialize reactions for this post
        initializeReactions(postContainer, index);
        
        // Initialize comments for this post
        initializeComments(postContainer, index);
    });
}

function initializeReactions(postContainer, postIndex) {
    const likeWrapper = postContainer.querySelector('.like-button-wrapper');
    const reactionsContainer = postContainer.querySelector('.reactions-container');
    const actionButton = postContainer.querySelector('.action-button');
    const actionText = postContainer.querySelector('.action-text');
    const reactions = postContainer.querySelectorAll('.reaction');
    const postId = postContainer.getAttribute('data-post-id');
    
    console.log(`Post ${postIndex + 1} - Found elements:`, {
        likeWrapper: !!likeWrapper,
        reactionsContainer: !!reactionsContainer,
        actionButton: !!actionButton,
        reactionsCount: reactions.length
    });
    
    if (!likeWrapper || !reactionsContainer || !actionButton) {
        console.log(`Post ${postIndex + 1} - Missing required elements, skipping`);
        return;
    }
    
    let hideTimeout;
    let currentReaction = null;
    
    // Show/hide reactions on hover
    likeWrapper.addEventListener('mouseenter', () => {
        console.log(`Post ${postIndex + 1} - Showing reactions`);
        clearTimeout(hideTimeout);
        reactionsContainer.classList.add('visible');
    });
    
    likeWrapper.addEventListener('mouseleave', () => {
        hideTimeout = setTimeout(() => {
            console.log(`Post ${postIndex + 1} - Hiding reactions`);
            reactionsContainer.classList.remove('visible');
        }, 300);
    });
    
    // Handle reaction selection
    reactions.forEach(reaction => {
        reaction.addEventListener('click', () => {
            const reactionType = reaction.getAttribute('data-reaction');
            const reactionColor = reaction.getAttribute('data-color');
            const reactionIconSrc = reaction.querySelector('img').src;
            const reactionText = reaction.getAttribute('data-text');
            
            console.log(`Post ${postIndex + 1} - Reaction selected:`, reactionText);
            
            // Send AJAX to PHP
            sendReaction(postId, reactionType, (data) => {
                if (data.success) {
                    // Update main action button
                    const actionButtonImg = actionButton.querySelector('img');
                    if (actionButtonImg) {
                        actionButtonImg.src = reactionIconSrc;
                        actionButtonImg.style.width = '16px';
                    }
                    if (actionText) {
                        actionText.textContent = reactionText;
                        actionText.style.color = reactionColor;
                    }
                    currentReaction = reactionType;
                    updateReactionCountsUI(postContainer, data.counts, data.user_reaction);
                } else {
                    alert(data.error || 'Failed to react.');
                }
            });
            reactionsContainer.classList.remove('visible');
        });
    });

    // Handle default Like button click
    actionButton.addEventListener('click', function() {
        // If the current reaction is 'like', remove it; otherwise, set to 'like'
        if (currentReaction === 'like') {
    // Remove reaction
    sendReaction(postId, 'like', (data) => {
        if (data.success) {
            // Reset main action button to original thumbs up
            const actionButtonImg = actionButton.querySelector('img');
            if (actionButtonImg) {
                actionButtonImg.src = 'reaction/thumbsup.svg'; // Use your original thumbs up SVG
                actionButtonImg.style.width = '16px';
            }
            if (actionText) {
                actionText.textContent = 'Like';
                actionText.style.color = '#666'; // Default gray color
            }
            currentReaction = null;
            updateReactionCountsUI(postContainer, data.counts, data.user_reaction);
        } else {
            alert(data.error || 'Failed to remove reaction.');
        }
    }, 'remove');
} else {
        // Add/update to 'like'
        sendReaction(postId, 'like', (data) => {
            if (data.success) {
                const actionButtonImg = actionButton.querySelector('img');
                if (actionButtonImg) {
                    actionButtonImg.src = 'reaction/like.svg';
                    actionButtonImg.style.width = '16px';
                }
                if (actionText) {
                    actionText.textContent = 'Like';
                    actionText.style.color = '#0a66c2';
                }
                currentReaction = 'like';
                updateReactionCountsUI(postContainer, data.counts, data.user_reaction);
            } else {
                alert(data.error || 'Failed to react.');
            }
        });
    }
    reactionsContainer.classList.remove('visible');
});
}

function sendReaction(postId, reactionType, callback, action = 'add') {
    const formData = new FormData();
    formData.append('post_id', postId);
    formData.append('reaction_type', reactionType);
    formData.append('action', action);
    fetch('react.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        callback(data);
    })
    .catch(() => {
        callback({ success: false, error: 'Network error' });
    });
}

function updateReactionCountsUI(postContainer, counts, userReaction) {
    // Update the reaction counts in the .reactions span (total) and icons if you want
    const reactionsSpan = postContainer.querySelector('.reactions span');
    if (reactionsSpan) {
        const total = Object.values(counts).reduce((a, b) => a + b, 0);
        reactionsSpan.textContent = total;
    }
    // Optionally, update each icon's count or highlight user's reaction
    // You can add logic here to highlight the user's current reaction if desired
}

function initializeComments(postContainer, postIndex) {
    const commentBtn = postContainer.querySelector('.comment-btn');
    const commentsSection = postContainer.querySelector('.comments-section');
    const commentInput = postContainer.querySelector('.comment-input');
    const postCommentBtn = postContainer.querySelector('.post-comment-btn');
    const commentsList = postContainer.querySelector('.comments-list');
    
    console.log(`Post ${postIndex + 1} - Comment elements:`, {
        commentBtn: !!commentBtn,
        commentsSection: !!commentsSection,
        commentInput: !!commentInput,
        postCommentBtn: !!postCommentBtn,
        commentsList: !!commentsList
    });
    
    if (!commentBtn || !commentsSection || !commentInput || !postCommentBtn) {
        console.log(`Post ${postIndex + 1} - Missing comment elements, skipping`);
        return;
    }
    
    let commentCount = 0;
    
    // Toggle comments section
    commentBtn.addEventListener('click', () => {
        console.log(`Post ${postIndex + 1} - Comment button clicked`);
        commentsSection.classList.toggle('active');
        commentBtn.classList.toggle('active');
        
        if (commentsSection.classList.contains('active')) {
            setTimeout(() => {
                commentInput.focus();
            }, 100);
        }
    });
    
    // Handle comment input
    commentInput.addEventListener('input', function() {
        if (this.value.trim()) {
            postCommentBtn.classList.add('active');
        } else {
            postCommentBtn.classList.remove('active');
        }
    });
    
    // Handle Enter key in comment input
    commentInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && this.value.trim()) {
            postComment();
        }
    });
    
    // Handle post comment button click
    postCommentBtn.addEventListener('click', postComment);
    
    function postComment() {
        const commentText = commentInput.value.trim();
        if (!commentText) return;
        
        console.log(`Post ${postIndex + 1} - Posting comment:`, commentText);
        
        const newComment = createCommentElement(commentText);
        commentsList.insertBefore(newComment, commentsList.firstChild);
        
        // Update comment count
        commentCount++;
        updateCommentCount(postContainer, commentCount);
        
        // Clear input
        commentInput.value = '';
        postCommentBtn.classList.remove('active');
        
        // Animate new comment
        newComment.style.opacity = '0';
        newComment.style.transform = 'translateY(-10px)';
        setTimeout(() => {
            newComment.style.transition = 'all 0.3s ease';
            newComment.style.opacity = '1';
            newComment.style.transform = 'translateY(0)';
        }, 10);
    }
    
    function createCommentElement(text) {
        const comment = document.createElement('div');
        comment.className = 'comment';
        comment.innerHTML = `
            <img src="${document.querySelector('.profile-icon').src}" alt="Your profile" class="comment-avatar">
            <div class="comment-content">
                <div class="comment-header">
                    <span class="commenter-name">You</span>
                    <span class="comment-title">Member</span>
                    <span class="comment-time">now</span>
                </div>
                <p class="comment-text">${text}</p>
                <div class="comment-actions">
                    <button class="comment-action-btn comment-like-btn">Like</button>
                    <button class="comment-action-btn">Reply</button>
                    <span class="comment-likes">0 likes</span>
                </div>
            </div>
        `;
        
        // Add like button functionality to the new comment
        const likeBtn = comment.querySelector('.comment-like-btn');
        likeBtn.addEventListener('click', function(e) {
            const btn = e.target;
            const comment = btn.closest('.comment');
            const likesSpan = comment.querySelector('.comment-likes');
            
            if (btn.classList.contains('liked')) {
                btn.classList.remove('liked');
                btn.style.color = '#00000099';
                const currentLikes = parseInt(likesSpan.textContent);
                likesSpan.textContent = `${currentLikes - 1} likes`;
            } else {
                btn.classList.add('liked');
                btn.style.color = '#0a66c2';
                const currentLikes = parseInt(likesSpan.textContent);
                likesSpan.textContent = `${currentLikes + 1} likes`;
            }
        });
        
        return comment;
    }
}

function updateReactionCount(postContainer, count) {
    const reactionsSpan = postContainer.querySelector('.reactions span');
    if (reactionsSpan) {
        reactionsSpan.textContent = count;
        console.log(`Updated reaction count to ${count}`);
    }
}

function updateCommentCount(postContainer, count) {
    const engagementSpan = postContainer.querySelector('.engagement span:first-child');
    if (engagementSpan) {
        engagementSpan.textContent = `${count} comment${count !== 1 ? 's' : ''}`;
        console.log(`Updated comment count to ${count}`);
    }
}

// Initialize existing comment like buttons
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('comment-action-btn') && e.target.textContent === 'Like') {
        const comment = e.target.closest('.comment');
        const likesSpan = comment.querySelector('.comment-likes');
        
        if (e.target.classList.contains('liked')) {
            e.target.classList.remove('liked');
            e.target.style.color = '#00000099';
            const currentLikes = parseInt(likesSpan.textContent);
            likesSpan.textContent = `${currentLikes - 1} likes`;
        } else {
            e.target.classList.add('liked');
            e.target.style.color = '#0a66c2';
            const currentLikes = parseInt(likesSpan.textContent);
            likesSpan.textContent = `${currentLikes + 1} likes`;
        }
    }
});