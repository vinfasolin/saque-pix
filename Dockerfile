FROM hyperf/hyperf:8.3-alpine-v3.19-swoole

LABEL maintainer="fasolin85" \
      description="Case técnico Saque PIX - Hyperf 3"

WORKDIR /opt/www

# Extensões necessárias para MySQL, dinheiro via BCMath, validação, logs e HTTP.
RUN set -eux \
    && apk add --no-cache \
        bash \
        git \
        tzdata \
        php83-bcmath \
        php83-curl \
        php83-dom \
        php83-fileinfo \
        php83-mbstring \
        php83-openssl \
        php83-pdo_mysql \
        php83-simplexml \
        php83-tokenizer \
        php83-xml \
        php83-xmlwriter \
        php83-zip \
    && cp /usr/share/zoneinfo/America/Sao_Paulo /etc/localtime \
    && echo "America/Sao_Paulo" > /etc/timezone

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

COPY . .

RUN mkdir -p runtime/logs runtime/container \
    && chmod -R 775 runtime

EXPOSE 9501

CMD ["php", "bin/hyperf.php", "start"]