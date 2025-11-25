Library Management CRUD API (Laravel + Sanctum)

A RESTful API built using Laravel that supports:

✔ User registration and login
✔ Role-based authorization (User / Librarian)
✔ Book listing, borrowing & returning
✔ Rate limiting for API endpoints
✔ Laravel Sanctum token authentication


How to Run This Project Locally

Follow these steps to set up the project on your system.

📥 1. Clone the repository
git clone https://github.com/manasidhuri1/library-management.git

📦 2. Install dependencies
Install PHP dependencies:

composer install
⚙ 3. Create your .env file
cp .env.example .env


OR manually create .env and copy contents.

🔑 4. Generate app key
php artisan key:generate

🗄 5. Configure database

Open .env and update:


DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password


Create the database in MySQL if not created:

CREATE DATABASE your_database;

🗃 6. Run migrations + seeders
php artisan migrate --seed


🔥 7. Start the development server
php artisan serve


The API will run at:

http://127.0.0.1:8000



For front end routes:

for exp:http://127.0.0.1:8000/register

| Route           | Method | Description            |
| --------------- | ------ | ---------------------- |
| /register       | GET    | User registration page |
| /login          | GET    | User login page        |
| /dashboard      | GET    | Dashboard (protected)  |
| /borrowed-books | GET    | Borrowed books list    |
