FROM php:8.3-apache

RUN docker-php-ext-install mysqli

# Cho phép tải tối đa 20 ảnh x 2 MB trong một lần gửi form.
# max_file_uploads để cao hơn 20 vì PHP tự bỏ các tệp vượt số này mà không báo lỗi.
RUN { \
        echo 'upload_max_filesize = 4M'; \
        echo 'post_max_size = 48M'; \
        echo 'max_file_uploads = 50'; \
    } > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html

# Thư mục uploads được mount từ máy chủ; cấp quyền ghi cho Apache (www-data) khi khởi động
CMD ["sh", "-c", "mkdir -p /var/www/html/uploads/products && chown -R www-data:www-data /var/www/html/uploads && exec apache2-foreground"]
