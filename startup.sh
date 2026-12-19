#!/bin/sh
# Azure App Service (PHP 8.x on Linux) startup: install the WordPress nginx config and start PHP-FPM.
cp /home/site/wwwroot/nginx/default.conf /etc/nginx/sites-available/default
service nginx reload
