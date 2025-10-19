FROM redhat/ubi8:8.6

LABEL maintainer="Andre Breier <andre@breier.ie>" version="1.0"

RUN dnf install -y php-cli php-fpm php-pecl-zip php-json php-xml nginx && dnf upgrade -y

ADD entrypoint.sh /usr/sbin/entrypoint.sh
ADD fpm-status.conf /etc/nginx/conf.d/fpm-status.conf
ADD website.conf /etc/nginx/conf.d/website.conf

ARG WEB_DOMAIN=${WEB_DOMAIN:-localhost}
RUN sed -i "s/WEB_DOMAIN/${WEB_DOMAIN}/" /etc/nginx/conf.d/website.conf

RUN useradd -s /bin/bash -d /home/web_user -g users -G nginx -m web_user \
    && ln -sf /usr/share/zoneinfo/Europe/Dublin /etc/localtime \
    && ln -sf /proc/1/fd/1 /var/log/nginx/access.log \
    && ln -sf /proc/1/fd/2 /var/log/nginx/error.log \
    && ln -sf /proc/1/fd/1 /var/log/php-fpm/error.log \
    && ln -sf /proc/1/fd/2 /var/log/php-fpm/www-error.log \
    && sed -i 's/^variables_order = "G/variables_order = "EG/' /etc/php.ini \
    && sed -i 's/^expose_php = On/expose_php = Off/' /etc/php.ini \
    && sed -i 's/^;clear_env/clear_env/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^;catch_workers_output/catch_workers_output/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^;pm.status_path = \//pm.status_path = \/fpm-/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^php_value\[soap.wsdl_cache_dir\]/;php_value\[soap.wsdl_cache_dir\]/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^;listen.owner = nobody/listen.owner = nginx/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^;listen.group = nobody/listen.group = nginx/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^;listen.mode = 0660/listen.mode = 0660/' /etc/php-fpm.d/www.conf \
    && sed -i 's/^listen.acl_users =/;listen.acl_users =/' /etc/php-fpm.d/www.conf \
    && sed -i 's/apache/nginx/' /etc/php-fpm.d/www.conf \
    && chmod +x /usr/sbin/entrypoint.sh \
    && mkdir -p /run/php-fpm

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php -r "if (hash_file('sha384', 'composer-setup.php') === 'ed0feb545ba87161262f2d45a633e34f591ebb3381f2e0063c345ebea4d228dd0043083717770234ec00c5a9f9593792') { echo 'Installer verified'.PHP_EOL; } else { echo 'Installer corrupt'.PHP_EOL; unlink('composer-setup.php'); exit(1); }"
RUN php composer-setup.php --install-dir=/usr/bin --filename=composer \
    && php -r "unlink('composer-setup.php');"

ENTRYPOINT [ "/usr/sbin/entrypoint.sh" ]

HEALTHCHECK --interval=5s --timeout=1s --start-period=2s --retries=2 \
    CMD curl -s http://fpm-status.localhost/fpm-status | grep 'total processes:' || exit 1

EXPOSE 80
