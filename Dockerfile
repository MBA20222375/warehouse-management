FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY vite.config.js tailwind.config.js postcss.config.js ./
RUN npm run build

FROM php:8.4-cli
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions gd zip bcmath intl pdo_sqlite mbstring \
    && apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
# Do not advertise the PHP version in responses.
RUN echo 'expose_php=Off' > /usr/local/etc/php/conf.d/zz-security.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
RUN composer install --optimize-autoloader --no-interaction --no-scripts
COPY --from=assets /app/public/build ./public/build
RUN chmod +x docker/start.sh
ENV COMPOSER_ALLOW_SUPERUSER=1 APP_ENV=production APP_DEBUG=false DB_CONNECTION=sqlite LOG_CHANNEL=stderr
EXPOSE 8000
CMD ["docker/start.sh"]
