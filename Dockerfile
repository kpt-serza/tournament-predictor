FROM node:22-bookworm-slim AS css
WORKDIR /build
COPY assets ./assets
COPY public ./public
COPY tailwind.config.cjs ./
RUN npm install --no-audit --no-fund --save-exact tailwindcss@3.4.17 && npx --no-install tailwindcss -i assets/input.css -o public/app.css --minify
FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf 'ServerTokens Prod\nServerSignature Off\n<Directory /var/www/html/public>\nOptions -Indexes\nAllowOverride None\n</Directory>\n' > /etc/apache2/conf-available/app-security.conf \
 && a2enconf app-security
WORKDIR /var/www/html
COPY public ./public
COPY src ./src
COPY scripts ./scripts
COPY --from=css /build/public/app.css ./public/app.css
