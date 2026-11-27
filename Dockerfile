# Dockerfile untuk Deployment Cloud (Railway / Render / Fly.io / VPS Docker)
FROM php:8.2-cli-alpine

# Instal driver PostgreSQL (pdo_pgsql & pgsql) untuk koneksi SSL ke Supabase
RUN apk add --no-cache postgresql-dev \
    && docker-php-ext-install pdo_pgsql pgsql

WORKDIR /var/www/html
COPY . /var/www/html

# Jangan bawa .env lokal ke image (gunakan Environment Variables platform cloud)
RUN rm -f .env

ENV PORT=8000
EXPOSE 8000

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8000} router.php"]

