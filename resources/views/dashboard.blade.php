<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard - Books Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .search-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            padding: 25px;
            margin-bottom: 30px;
        }
        .book-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .book-image {
            height: 250px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 80px;
            color: #667eea;
        }
        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }
        .spinner-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 400px;
        }
        .no-books {
            text-align: center;
            padding: 60px 20px;
        }
        .badge-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-book-open me-2"></i>Books Library
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="{{ route('dashboard') }}">
                            <i class="fas fa-home me-1"></i>All Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('borrowed-books') }}">
                            <i class="fas fa-hand-holding me-1"></i>My Borrowed Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <span class="navbar-text text-white me-3">
                            <i class="fas fa-user-circle me-1"></i>
                            <span id="userName">User</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-outline-light btn-sm" onclick="logout()">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Alert Container -->
        <div id="alert-container"></div>

        <!-- Search Section -->
        <div class="search-card">
            <h4 class="mb-4"><i class="fas fa-search me-2"></i>Search Books</h4>
            <form id="searchForm">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="searchTitle" class="form-label">Title</label>
                        <input type="text" class="form-control" id="searchTitle" placeholder="Search by title...">
                    </div>
                    <div class="col-md-4">
                        <label for="searchAuthor" class="form-label">Author</label>
                        <input type="text" class="form-control" id="searchAuthor" placeholder="Search by author...">
                    </div>
                    <div class="col-md-2">
                        <label for="perPage" class="form-label">Per Page</label>
                        <select class="form-select" id="perPage">
                            <option value="6">6</option>
                            <option value="12" selected>12</option>
                            <option value="24">24</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i>Search
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="spinner-container d-none">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>

        <!-- Books Grid -->
        <div id="booksContainer" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
            <!-- Books will be loaded here -->
        </div>

        <!-- Pagination -->
        <div id="paginationContainer" class="pagination-container"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentPage = 1;
        let currentFilters = {};

        // Check authentication on page load
        document.addEventListener('DOMContentLoaded', function() {
            const token = localStorage.getItem('auth_token');
            console.log('Token found:', token ? 'Yes' : 'No'); // Debug log
            
            if (!token) {
                console.log('No token, redirecting to login');
                window.location.href = "{{ route('login') }}";
                return;
            }
            loadBooks();
        });

        // Search form handler
        document.getElementById('searchForm').addEventListener('submit', function(e) {
            e.preventDefault();
            currentPage = 1;
            loadBooks();
        });

        // Logout function
        function logout() {
            localStorage.removeItem('auth_token');
            window.location.href = "{{ route('login') }}";
        }

        // Load books function
        async function loadBooks(page = 1) {
            const token = localStorage.getItem('auth_token');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const booksContainer = document.getElementById('booksContainer');
            const alertContainer = document.getElementById('alert-container');
            
            // Show loading
            loadingSpinner.classList.remove('d-none');
            booksContainer.innerHTML = '';
            alertContainer.innerHTML = '';
            
            // Build query parameters
            const params = new URLSearchParams();
            params.append('page', page);
            params.append('per_page', document.getElementById('perPage').value);
            
            const title = document.getElementById('searchTitle').value.trim();
            const author = document.getElementById('searchAuthor').value.trim();
            
            if (title) params.append('title', title);
            if (author) params.append('author', author);
            
            try {
                const response = await fetch(`http://localhost:8000/api/books?${params.toString()}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                console.log('API Response Status:', response.status); // Debug log
                
                if (response.status === 401) {
                    // Unauthorized - redirect to login
                    console.log('Unauthorized - clearing token and redirecting');
                    localStorage.removeItem('auth_token');
                    showAlert('danger', 'Session expired. Please login again.');
                    setTimeout(() => {
                        window.location.href = "{{ route('login') }}";
                    }, 1500);
                    return;
                }
                
                const data = await response.json();
                console.log('API Response Data:', data); // Debug log
                
                if (response.ok) {
                    currentPage = page;
                    displayBooks(data);
                    displayPagination(data);
                } else {
                    showAlert('danger', data.message || 'Failed to load books');
                }
            } catch (error) {
                console.error('Fetch error:', error);
                showAlert('danger', 'Network error. Please check your connection.');
            } finally {
                loadingSpinner.classList.add('d-none');
            }
        }

        // Display books
        function displayBooks(data) {
            const booksContainer = document.getElementById('booksContainer');
            console.log('Full API Response:', data); // Debug log
            
            // Try different possible response structures
            let books = [];
            if (data.data && Array.isArray(data.data)) {
                books = data.data;
            } else if (data.books && Array.isArray(data.books)) {
                books = data.books;
            } else if (Array.isArray(data)) {
                books = data;
            } else if (data.data && data.data.data && Array.isArray(data.data.data)) {
                books = data.data.data;
            }
            
            console.log('Books array:', books); // Debug log
            console.log('Number of books:', books.length); // Debug log
            
            if (books.length === 0) {
                booksContainer.innerHTML = `
                    <div class="col-12">
                        <div class="no-books">
                            <i class="fas fa-book-open" style="font-size: 80px; color: #ccc;"></i>
                            <h3 class="mt-4">No books found</h3>
                            <p class="text-muted">Try adjusting your search criteria</p>
                            <p class="text-muted small">Debug: Check console for API response structure</p>
                        </div>
                    </div>
                `;
                return;
            }
            
            // Ensure books is an array before mapping
            if (!Array.isArray(books)) {
                console.error('Books is not an array:', books);
                booksContainer.innerHTML = `
                    <div class="col-12">
                        <div class="no-books">
                            <i class="fas fa-exclamation-triangle" style="font-size: 80px; color: #ffc107;"></i>
                            <h3 class="mt-4">Error loading books</h3>
                            <p class="text-muted">Unexpected data format received</p>
                        </div>
                    </div>
                `;
                return;
            }
            
            booksContainer.innerHTML = books.map(book => `
                <div class="col">
                    <div class="book-card">
                        <div class="book-image">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title text-truncate" title="${escapeHtml(book.title || 'Untitled')}">
                                ${escapeHtml(book.title || 'Untitled')}
                            </h5>
                            <p class="card-text">
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>${escapeHtml(book.author || 'Unknown Author')}
                                </small>
                            </p>
                            ${book.genre ? `<span class="badge badge-custom mb-2">${escapeHtml(book.genre)}</span>` : ''}
                            ${book.published_year ? `<p class="card-text mt-2"><small class="text-muted"><i class="fas fa-calendar me-1"></i>${book.published_year}</small></p>` : ''}
                            ${book.description ? `<p class="card-text mt-2"><small>${escapeHtml(book.description.substring(0, 80))}${book.description.length > 80 ? '...' : ''}</small></p>` : ''}
                            <div class="mt-3">
                                <button class="btn btn-primary btn-sm w-100" onclick="borrowBook(${book.id}, '${escapeHtml(book.title).replace(/'/g, "\\'")}')">
                                    <i class="fas fa-hand-holding me-1"></i>Borrow Book
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Display pagination
        function displayPagination(data) {
            const paginationContainer = document.getElementById('paginationContainer');
            
            console.log('Pagination data:', data); // Debug log
            
            // Handle different pagination response structures
            let paginationInfo = data.data || data;
            
            const current = paginationInfo.current_page || paginationInfo.page || 1;
            const last = paginationInfo.last_page || paginationInfo.total_pages || 1;
            const total = paginationInfo.total || 0;
            
            console.log('Pagination:', { current, last, total }); // Debug log
            
            if (last <= 1) {
                paginationContainer.innerHTML = total > 0 ? `<p class="text-center text-muted mt-2">Total Books: ${total}</p>` : '';
                return;
            }
            
            let paginationHTML = '<nav><ul class="pagination">';
            
            // Previous button
            paginationHTML += `
                <li class="page-item ${current === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="loadBooks(${current - 1}); return false;">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
            `;
            
            // Page numbers
            const range = 2;
            let start = Math.max(1, current - range);
            let end = Math.min(last, current + range);
            
            if (start > 1) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="loadBooks(1); return false;">1</a></li>`;
                if (start > 2) paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
            
            for (let i = start; i <= end; i++) {
                paginationHTML += `
                    <li class="page-item ${i === current ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="loadBooks(${i}); return false;">${i}</a>
                    </li>
                `;
            }
            
            if (end < last) {
                if (end < last - 1) paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="loadBooks(${last}); return false;">${last}</a></li>`;
            }
            
            // Next button
            paginationHTML += `
                <li class="page-item ${current === last ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="loadBooks(${current + 1}); return false;">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            `;
            
            paginationHTML += '</ul></nav>';
            paginationHTML += `<p class="text-center text-muted mt-2">Total Books: ${total}</p>`;
            
            paginationContainer.innerHTML = paginationHTML;
        }

        // Show alert
        function showAlert(type, message) {
            const alertContainer = document.getElementById('alert-container');
            alertContainer.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }

        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Borrow book function
        async function borrowBook(bookId, bookTitle) {
            const token = localStorage.getItem('auth_token');
            const alertContainer = document.getElementById('alert-container');
            
            if (!token) {
                window.location.href = "{{ route('login') }}";
                return;
            }
            
            // Confirm before borrowing
            if (!confirm(`Are you sure you want to borrow "${bookTitle}"?`)) {
                return;
            }
            
            try {
                const response = await fetch('http://localhost:8000/api/borrow', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({ book_id: bookId })
                });
                
                const data = await response.json();
                console.log('Borrow response:', data); // Debug log
                
                if (response.ok || data.success) {
                    const borrowData = data.data;
                    const dueDate = borrowData?.due_at ? new Date(borrowData.due_at).toLocaleDateString() : '';
                    const message = data.message || 'Book borrowed successfully!';
                    const fullMessage = dueDate ? `${message} Due date: ${dueDate}` : message;
                    
                    showAlert('success', fullMessage);
                    
                    // Scroll to top to see the alert
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    
                    // Show link to borrowed books page
                    setTimeout(() => {
                        const alertContainer = document.getElementById('alert-container');
                        alertContainer.innerHTML += `
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                <i class="fas fa-info-circle me-2"></i>
                                View your borrowed books <a href="{{ route('borrowed-books') }}" class="alert-link">here</a>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        `;
                    }, 2000);
                    
                    // Optionally reload books to update availability
                    // loadBooks(currentPage);
                } else {
                    if (response.status === 401) {
                        localStorage.removeItem('auth_token');
                        showAlert('danger', 'Session expired. Please login again.');
                        setTimeout(() => {
                            window.location.href = "{{ route('login') }}";
                        }, 1500);
                    } else {
                        showAlert('danger', data.message || 'Failed to borrow book');
                    }
                }
            } catch (error) {
                console.error('Borrow error:', error);
                showAlert('danger', 'Network error. Please try again.');
            }
        }
    </script>
</body>
</html>