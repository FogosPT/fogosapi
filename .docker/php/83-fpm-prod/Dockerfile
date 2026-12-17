# Pinned to the patch release: >= 8.3.36 fixes CVE-2026-109618 / CVE-2026-109619 (RCE); 8.3.38 is the 2026-12-17 critical security release.
FROM php:8.3.38-fpm-bookworm

LABEL description="Fogos.pt API Production PHP 8.3 image"
LABEL org.opencontainers.image.source="https://github.com/FogosPT/fogosapi"

SHELL ["/bin/bash", "-o", "pipefail", "-c"]

RUN apt-get update && \
    apt-get install -y --no-install-recommends locales && \
    cp /usr/share/i18n/SUPPORTED /etc/locale.gen && locale-gen && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

RUN curl -sL https://deb.nodesource.com/setup_20.x | bash - && \
    apt-get update && \
    apt-get install -y --no-install-recommends \
    git \
    libc-client-dev \
    libfreetype6-dev \
    libjpeg-dev \
    libkrb5-dev \
    libmcrypt-dev \
    libpng-dev \
    libpq-dev \
    libssl-dev \
    libwebp-dev \
    libzip-dev \
    nodejs \
    openssh-client \
    unzip \
    && apt-get clean && rm -rf /var/lib/apt/lists/* \
    && npm install --global chrome-remote-interface minimist

RUN docker-php-ext-configure \
    imap --with-kerberos --with-imap-ssl && \
    docker-php-ext-configure \
    gd --with-freetype --with-jpeg --with-webp

RUN docker-php-ext-install \
    bcmath \
    gd \
    imap \
    pcntl \
    zip && \
    pecl channel-update pecl.php.net \
    && printf "\n" | pecl install mcrypt \
    && printf "\n" | pecl install mongodb \
    && printf "\n" | pecl install timezonedb \
    && printf "\n" | pecl install redis && \
    docker-php-ext-enable \
    imap \
    mcrypt \
    mongodb \
    opcache \
    redis \
    timezonedb

# Production defaults (display_errors=Off, log_errors=On, ...); without a
# php.ini PHP falls back to built-in defaults with display_errors on.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf
COPY uploads.ini /usr/local/etc/php/conf.d/zz-uploads.ini
COPY opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY security.ini /usr/local/etc/php/conf.d/zz-security.ini
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
