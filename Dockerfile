# Sistem Inventori Dakwat Printer (MDM) - imej untuk Coolify
FROM php:8.3-apache

# Sambungan PHP yang diperlukan (pdo_mysql untuk PDO MySQL)
RUN docker-php-ext-install pdo_mysql

# Tetapan PHP dan zon waktu
ENV TZ=Asia/Kuala_Lumpur
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-ink.ini

# Sembunyikan versi Apache dan sekat fail tersembunyi (.git, .env dll.)
RUN { \
      echo 'ServerTokens Prod'; \
      echo 'ServerSignature Off'; \
      echo '<DirectoryMatch "/\.">'; \
      echo '    Require all denied'; \
      echo '</DirectoryMatch>'; \
    } > /etc/apache2/conf-available/zz-ink.conf \
 && a2enconf zz-ink

# Salin kod aplikasi
COPY . /var/www/html/

# config.php versi Docker (baca nilai dari pembolehubah persekitaran Coolify)
COPY docker/config.php /var/www/html/config.php

# Buang fail yang tidak patut dicapai melalui web
RUN rm -rf /var/www/html/docker /var/www/html/Dockerfile /var/www/html/*.md \
 && mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/ink-entrypoint
RUN chmod +x /usr/local/bin/ink-entrypoint

EXPOSE 80
ENTRYPOINT ["ink-entrypoint"]
CMD ["apache2-foreground"]
