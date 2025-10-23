#!/bin/bash

# Initialize Laravel project
echo "Creating Laravel project..."
composer create-project laravel/laravel temp-laravel

# Move Laravel files to current directory
echo "Moving Laravel files..."
shopt -s dotglob
mv temp-laravel/* .
rm -rf temp-laravel

# Install Laravel Breeze for authentication
echo "Installing Laravel Breeze..."
composer require laravel/breeze --dev
php artisan breeze:install blade

# Install additional dependencies
echo "Installing additional packages..."
composer require predis/predis

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

echo "Laravel project initialized successfully!"
echo "Next steps:"
echo "1. Run 'docker-compose build' to build containers"
echo "2. Run 'docker-compose up -d' to start containers"
echo "3. Run 'docker-compose exec app php artisan migrate' to run migrations"

