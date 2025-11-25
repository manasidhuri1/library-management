<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Borrowed Books</title>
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
        .page-header {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
        }
        .borrowed-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 20px;
        }
        .borrowed-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .status-badge {
            font-size: 0.85rem;
            padding: 6px 12px;
        }
        .status-borrowed {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .status-overdue {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .book-info {
            display: flex;
            align-items: center;
        }
        .book-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            color: #667eea;
            margin-right: 20px;
        }
        .spinner-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 400px;
        }
        .no-books {
            text-align: center;
            padding: 80px 20px;
        }
        .date-info {
            font-size: 0.9rem;
        }
        .overdue-warning {
            color: #dc3545;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('dashboard') }}">
                <i class="fas fa-book-open me-2"></i>Books Library
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('dashboard') }}">
                            <i class="fas fa-home me-1"></i>All Books
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="{{ route('borrowed-books') }}">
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

        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2">
                        <i class="fas fa-hand-holding text-primary me-2"></i>My Borrowed Books
                    </h2>
                    <p class="text-muted mb-0">Manage your borrowed books and track due dates</p>
                </div>
                <div class="text-end">
                    <h3 class="mb-0" id="totalBorrowed">
                        <span class="badge bg-primary">0</span>
                    </h3>
                    <small class="text-muted">Total Borrowed</small>
                </div>
            </div>
        </div>

        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="spinner-container d-none">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>

        <!-- Borrowed Books List -->
        <div id="borrowedBooksContainer">
            <!-- Books will be loaded here -->
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Check authentication on page load
        document.addEventListener('DOMContentLoaded', function() {
            const token = localStorage.getItem('auth_token');
            if (!token) {
                window.location.href = "{{ route('login') }}";
                return;
            }
            loadBorrowedBooks();
        });

        // Logout function
        function logout() {
            localStorage.removeItem('auth_token');
            window.location.href = "{{ route('login') }}";
        }

        // Load borrowed books
        async function loadBorrowedBooks() {
            const token = localStorage.getItem('auth_token');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const container = document.getElementById('borrowedBooksContainer');
            const alertContainer = document.getElementById('alert-container');
            
            loadingSpinner.classList.remove('d-none');
            container.innerHTML = '';
            alertContainer.innerHTML = '';
            
            try {
                const response = await fetch('http://localhost:8000/api/borrowed-books', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    }
                });
                
                console.log('Response Status:', response.status);
                
                if (response.status === 401) {
                    localStorage.removeItem('auth_token');
                    window.location.href = "{{ route('login') }}";
                    return;
                }
                
                const data = await response.json();
                console.log('API Response:', data);
                
                if (response.ok || data.success) {
                    displayBorrowedBooks(data);
                } else {
                    showAlert('danger', data.message || 'Failed to load borrowed books');
                }
            } catch (error) {
                console.error('Fetch error:', error);
                showAlert('danger', 'Network error. Please check your connection.');
            } finally {
                loadingSpinner.classList.add('d-none');
            }
        }

        // Display borrowed books
        function displayBorrowedBooks(data) {
            const container = document.getElementById('borrowedBooksContainer');
            const totalBadge = document.getElementById('totalBorrowed');
            
            // Try different possible response structures
            let books = [];
            if (data.data && Array.isArray(data.data)) {
                books = data.data;
            } else if (data.borrowings && Array.isArray(data.borrowings)) {
                books = data.borrowings;
            } else if (Array.isArray(data)) {
                books = data;
            }
            
            console.log('Borrowed books:', books);
            
            totalBadge.innerHTML = `<span class="badge bg-primary">${books.length}</span>`;
            
            if (books.length === 0) {
                container.innerHTML = `
                    <div class="no-books">
                        <i class="fas fa-book-open" style="font-size: 80px; color: #ccc;"></i>
                        <h3 class="mt-4">No Borrowed Books</h3>
                        <p class="text-muted mb-4">You haven't borrowed any books yet</p>
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Browse Books
                        </a>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = books.map(borrowing => {
                const book = borrowing.book || {};
                const dueDate = new Date(borrowing.due_at || borrowing.due_date);
                const borrowedDate = new Date(borrowing.borrowed_at || borrowing.created_at);
                const today = new Date();
                const isOverdue = dueDate < today && borrowing.status === 'borrowed';
                const daysRemaining = Math.ceil((dueDate - today) / (1000 * 60 * 60 * 24));
                
                return `
                    <div class="borrowed-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <div class="book-info">
                                        <div class="book-icon">
                                            <i class="fas fa-book"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-1">${escapeHtml(book.title || 'Untitled')}</h5>
                                            <p class="text-muted mb-1">
                                                <i class="fas fa-user me-1"></i>${escapeHtml(book.author || 'Unknown Author')}
                                            </p>
                                            ${book.genre ? `<span class="badge bg-secondary">${escapeHtml(book.genre)}</span>` : ''}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="date-info">
                                        <p class="mb-1">
                                            <i class="fas fa-calendar-check me-1"></i>
                                            <strong>Borrowed:</strong><br>
                                            <small>${borrowedDate.toLocaleDateString()}</small>
                                        </p>
                                        <p class="mb-0 ${isOverdue ? 'overdue-warning' : ''}">
                                            <i class="fas fa-calendar-times me-1"></i>
                                            <strong>Due:</strong><br>
                                            <small>${dueDate.toLocaleDateString()}</small>
                                            ${isOverdue ? '<br><small>(Overdue!)</small>' : daysRemaining <= 3 ? `<br><small>(${daysRemaining} days left)</small>` : ''}
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-3 text-end">
                                    <span class="badge status-badge ${isOverdue ? 'status-overdue' : 'status-borrowed'} mb-2">
                                        ${isOverdue ? '<i class="fas fa-exclamation-triangle me-1"></i>Overdue' : '<i class="fas fa-clock me-1"></i>Borrowed'}
                                    </span>
                                    <br>
                                    <button class="btn btn-success btn-sm" onclick="returnBook(${borrowing.id || borrowing.borrowing_id}, '${escapeHtml(book.title).replace(/'/g, "\\'")}')">
                                        <i class="fas fa-undo me-1"></i>Return Book
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Return book function
        async function returnBook(borrowingId, bookTitle) {
            const token = localStorage.getItem('auth_token');
            
            if (!confirm(`Are you sure you want to return "${bookTitle}"?`)) {
                return;
            }
            
            try {
                const response = await fetch('http://localhost:8000/api/return', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({ borrowing_id: borrowingId })
                });
                
                const data = await response.json();
                console.log('Return response:', data);
                
                if (response.ok || data.success) {
                    showAlert('success', data.message || 'Book returned successfully!');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    
                    // Reload the borrowed books list
                    setTimeout(() => {
                        loadBorrowedBooks();
                    }, 1000);
                } else {
                    if (response.status === 401) {
                        localStorage.removeItem('auth_token');
                        showAlert('danger', 'Session expired. Please login again.');
                        setTimeout(() => {
                            window.location.href = "{{ route('login') }}";
                        }, 1500);
                    } else {
                        showAlert('danger', data.message || 'Failed to return book');
                    }
                }
            } catch (error) {
                console.error('Return error:', error);
                showAlert('danger', 'Network error. Please try again.');
            }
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
    </script>
</body>
</html>