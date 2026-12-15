FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
COPY . /var/www/html/
# Khóa Gemini truyền qua biến môi trường GEMINI_API_KEY (không đóng gói vào image)
