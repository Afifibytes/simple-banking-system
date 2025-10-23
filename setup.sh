#!/bin/bash

echo "========================================="
echo "Bank ABC - Simple Banking System Setup"
echo "========================================="
echo ""

# Check if Docker is installed
if ! command -v docker &> /dev/null; then
    echo "❌ Docker is not installed. Please install Docker first."
    exit 1
fi

# Check if Docker Compose is installed
if ! command -v docker-compose &> /dev/null; then
    echo "❌ Docker Compose is not installed. Please install Docker Compose first."
    exit 1
fi

echo "✅ Docker and Docker Compose are installed"
echo ""

# Build Docker containers
echo "📦 Building Docker containers..."
docker-compose build

if [ $? -ne 0 ]; then
    echo "❌ Failed to build Docker containers"
    exit 1
fi

echo "✅ Docker containers built successfully"
echo ""

# Start Docker containers
echo "🚀 Starting Docker containers..."
docker-compose up -d

if [ $? -ne 0 ]; then
    echo "❌ Failed to start Docker containers"
    exit 1
fi

echo "✅ Docker containers started successfully"
echo ""

# Wait for MySQL to be ready
echo "⏳ Waiting for MySQL to be ready..."
sleep 10

# Install Composer dependencies
echo "📚 Installing Composer dependencies..."
docker-compose exec -T app composer install

if [ $? -ne 0 ]; then
    echo "❌ Failed to install Composer dependencies"
    exit 1
fi

echo "✅ Composer dependencies installed successfully"
echo ""

# Copy .env file
if [ ! -f .env ]; then
    echo "📝 Creating .env file..."
    docker-compose exec -T app cp .env.example .env
    echo "✅ .env file created"
else
    echo "ℹ️  .env file already exists, skipping..."
fi
echo ""

# Generate application key
echo "🔑 Generating application key..."
docker-compose exec -T app php artisan key:generate

echo "✅ Application key generated"
echo ""

# Run migrations and seed database
echo "🗄️  Running database migrations and seeders..."
docker-compose exec -T app php artisan migrate:fresh --seed --force

if [ $? -ne 0 ]; then
    echo "❌ Failed to run migrations"
    exit 1
fi

echo "✅ Database migrations and seeders completed"
echo ""

# Set permissions
echo "🔒 Setting permissions..."
docker-compose exec -T app chmod -R 777 storage bootstrap/cache

echo "✅ Permissions set"
echo ""

# Run tests
echo "🧪 Running tests..."
docker-compose exec -T app php artisan test

if [ $? -ne 0 ]; then
    echo "⚠️  Some tests failed, but setup is complete"
else
    echo "✅ All tests passed"
fi
echo ""

echo "========================================="
echo "✅ Setup completed successfully!"
echo "========================================="
echo ""
echo "🌐 Application URL: http://localhost:8080"
echo ""
echo "📧 Demo Accounts:"
echo "   Email: john@example.com | Password: password"
echo "   Email: jane@example.com | Password: password"
echo "   Email: bob@example.com  | Password: password"
echo ""
echo "📚 Useful Commands:"
echo "   View logs:        docker-compose logs -f"
echo "   Stop containers:  docker-compose down"
echo "   Run tests:        docker-compose exec app php artisan test"
echo "   Access shell:     docker-compose exec app bash"
echo ""
echo "📖 Documentation:"
echo "   README.md - General documentation"
echo "   API_DOCUMENTATION.md - API reference"
echo ""
echo "Happy banking! 🏦"

