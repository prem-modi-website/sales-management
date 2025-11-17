# Project Setup and CSV Import Guide

This guide will help you set up the Laravel project, configure the database, run migrations, start the queue worker, and import CSV records.

And demofile.csv are uploaded in git repository for demo purpose.

---
## 1. Project Requirements
PHP Version: 7.4
Laravel Version: 8.0
Mysql Version : 9.1

## 1. Open the Project

Open your terminal and navigate to the project folder:

bash
cd /path/to/your/laravel/project
 

## 2.env File

Rename .env.example to .env file:
 example : .env

## 3. Update Database Configuration
Open the .env file and update the database section:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

## 4. install the vendor folder
composer install

## 5. Clear Cache and Config

Run the following commands to clear old caches and configuration:
php artisan config:clear
php artisan cache:clear

## 6. Run Migrations and Seed Database

This will create the tables and seed initial data:
php artisan migrate:fresh --seed

## 7. Start Queue Worker

Run the queue worker to handle CSV import jobs:
php artisan queue:work --queue=default --timeout=900 --memory=512

## 8. Start Laravel Development Server

Open a new terminal and run:
php artisan serve

By default, the server runs at:
http://127.0.0.1:8000

## 9. Import CSV Records

Open the browser and go to:
http://127.0.0.1:8000/import-csv

Upload your CSV file to import records.

During import, you can see the progress below the import form.

After import completes, refresh to refresh the page to view all imported records and shown import progress.




