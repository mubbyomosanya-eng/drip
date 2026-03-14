// Video Feed Functions
let currentPage = 1;
let loading = false;
let hasMore = true;

function loadFeed() {
    if (loading || !hasMore) return;
    
    loading = true;
    showLoading();
    
    fetch(`api/get_videos.php?page=${currentPage}`)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.error) {
                console.error(data.error);
                return;
            }
            
            if (data.videos.length > 0) {
                renderVideos(data.videos);
                currentPage++;
                hasMore = data.has_more;
            } else {
                hasMore = false;
            }
            
            loading = false;
        })
        .catch(error => {
            console.error('Error loading feed:', error);
            hideLoading();
            loading = false;
        });
}

function renderVideos(videos) {
    const container = document.getElementById('feedContainer');
    
    videos.forEach(video => {
        const videoElement = createVideoElement(video);
        container.appendChild(videoElement);
    });
    
    // Initialize video players
    initVideoPlayers();
}

function createVideoElement(video) {
    const div = document.createElement('div');
    div.className = 'video-item';
    div.dataset.videoId = video.id;
    
    div.innerHTML = `
        <video class="video-player" src="${video.video_path}" loop playsinline></video>
        
        <div class="video-info">
            <div class="video-user" onclick="event.stopPropagation(); window.location.href='profile.php?id=${video.user_id}'">
                <img src="assets/uploads/avatars/${video.avatar}" alt="${video.username}">
                <span>@${video.username}</span>
            </div>
            <div class="video-caption">
                <p>${video.title || ''}</p>
                <small>${video.created_at}</small>
            </div>
        </div>
        
        <div class="video-actions">
            <a href="#" class="action-btn drip-btn ${video.user_dripped ? 'active' : ''}" onclick="handleDrip(event, ${video.id})">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                <span class="drip-count">${video.drip_count}</span>
            </a>
            
            <a href="#" class="action-btn" onclick="event.stopPropagation(); openComments(${video.id})">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>${video.comment_count}</span>
            </a>
        </div>
    `;
    
    return div;
}

function initVideoPlayers() {
    const videos = document.querySelectorAll('.video-player');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.play().catch(e => console.log('Autoplay prevented:', e));
            } else {
                entry.target.pause();
            }
        });
    }, { threshold: 0.7 });
    
    videos.forEach(video => observer.observe(video));
}

function showLoading() {
    const container = document.getElementById('feedContainer');
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'loading';
    loadingDiv.id = 'loadingIndicator';
    loadingDiv.innerHTML = '<div class="loading-spinner"></div>';
    container.appendChild(loadingDiv);
}

function hideLoading() {
    const loadingDiv = document.getElementById('loadingIndicator');
    if (loadingDiv) {
        loadingDiv.remove();
    }
}

// Handle Drip (Like)
function handleDrip(event, videoId) {
    event.preventDefault();
    event.stopPropagation();
    
    const btn = event.currentTarget;
    const countSpan = btn.querySelector('.drip-count');
    
    fetch('api/like_video.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `video_id=${videoId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.action === 'dripped') {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
            countSpan.textContent = data.new_count;
        }
    })
    .catch(error => console.error('Error:', error));
}

// Search Function
function searchContent(query, type) {
    const resultsDiv = document.getElementById('searchResults');
    if (!resultsDiv) return;
    
    resultsDiv.innerHTML = '<div class="loading"><div class="loading-spinner"></div></div>';
    
    fetch(`api/search.php?q=${encodeURIComponent(query)}&type=${type}`)
        .then(response => response.json())
        .then(data => {
            if (data.results.length === 0) {
                resultsDiv.innerHTML = '<div class="no-activity">No results found</div>';
                return;
            }
            
            let html = '';
            data.results.forEach(item => {
                if (item.type === 'video') {
                    html += `
                        <div class="search-result video-result" onclick="window.location.href='video.php?id=${item.id}'">
                            <video src="${item.video_path}" class="result-thumbnail" preload="metadata"></video>
                            <div class="result-info">
                                <h3>${item.title || 'Untitled'}</h3>
                                <p>@${item.username} • ${item.drip_count} DRIP</p>
                            </div>
                        </div>
                    `;
                } else {
                    html += `
                        <div class="search-result user-result" onclick="window.location.href='profile.php?id=${item.id}'">
                            <img src="assets/uploads/avatars/${item.avatar}" class="result-avatar">
                            <div class="result-info">
                                <h3>@${item.username}</h3>
                                <p>${item.drip_points} DRIP points • ${item.bio || 'No bio'}</p>
                            </div>
                        </div>
                    `;
                }
            });
            
            resultsDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsDiv.innerHTML = '<div class="error-message">Search failed</div>';
        });
}

// Upload Preview
function setupUploadPreview() {
    const uploadArea = document.getElementById('uploadArea');
    const videoInput = document.getElementById('videoInput');
    const preview = document.getElementById('videoPreview');
    const previewVideo = preview.querySelector('video');
    
    if (uploadArea && videoInput) {
        uploadArea.addEventListener('click', () => {
            videoInput.click();
        });
        
        videoInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const url = URL.createObjectURL(file);
                previewVideo.src = url;
                preview.style.display = 'block';
                uploadArea.style.display = 'none';
            }
        });
    }
}

// Comments (to be implemented)
function openComments(videoId) {
    // You can implement a modal or navigate to a comments page
    window.location.href = `video.php?id=${videoId}#comments`;
}

// Scroll handling for infinite feed
if (document.getElementById('feedContainer')) {
    const feedContainer = document.getElementById('feedContainer');
    
    feedContainer.addEventListener('scroll', () => {
        if (feedContainer.scrollTop + feedContainer.clientHeight >= feedContainer.scrollHeight - 100) {
            loadFeed();
        }
    });
    
    // Initial load
    loadFeed();
}

// Initialize upload preview on upload page
if (document.getElementById('uploadArea')) {
    setupUploadPreview();
}

// Live search on search page
const searchInput = document.querySelector('.search-form input');
if (searchInput) {
    let searchTimeout;
    
    searchInput.addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        
        const query = e.target.value.trim();
        const type = document.querySelector('.tab.active')?.href?.includes('type=users') ? 'users' : 'videos';
        
        if (query.length > 0) {
            searchTimeout = setTimeout(() => {
                searchContent(query, type);
            }, 500);
        }
    });
}