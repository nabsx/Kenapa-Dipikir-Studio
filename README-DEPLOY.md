# Deploy Kenapa Dipikir? Studio

## Sekali saja (server baru, Ubuntu/Debian)
1. Pasang: PHP 8.2 (+ ekstensi mbstring, xml, curl, mysql, zip, gd/intl, bcmath), MySQL 8, nginx, composer,
   Node 20+, git, mysqldump (paket mysql-client).
2. Buat database dan user MySQL khusus (jangan pakai root).
3. Ambil kode: git clone <repo> /var/www/kdp, lalu cd /var/www/kdp. Folder harus milik user biasa
   (mis. deploy), bukan root: sudo chown -R deploy:www-data /var/www/kdp
4. cp .env.production.example .env, isi nilainya, lalu php artisan key:generate
5. nginx: root harus ke folder /public (contoh di bawah), pasang HTTPS (certbot --nginx).
6. Pertama kali: php artisan migrate --force && php artisan db:seed --force && php artisan kdp:create-owner
7. Sesudah itu cukup: ./deploy.sh

## Setiap deploy
    PHP_FPM_SERVICE=php8.2-fpm ./deploy.sh
Skrip: cek .env, backup DB, maintenance, composer --no-dev, build aset, migrate, cache, kdp:doctor, up.
Bila gagal di tengah, situs tetap maintenance supaya tidak melayani kode setengah jadi.

## nginx (contoh)
    server {
        listen 80; server_name studio.contoh.com;
        root /var/www/kdp/public; index index.php;
        client_max_body_size 100M;   # sesuaikan dengan batas upload aset
        location / { try_files $uri $uri/ /index.php?$query_string; }
        location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.2-fpm.sock; }
        location ~ /\.(?!well-known) { deny all; }
    }
Naikkan juga upload_max_filesize dan post_max_size di php.ini bila perlu.

## Cron & backup
- Tidak ada queue worker atau scheduler yang wajib (QUEUE_CONNECTION=sync).
- Backup DB otomatis dibuat tiap deploy di storage/backups. Untuk harian, tambahkan cron:
  0 2 * * * cd /var/www/kdp && MYSQL_PWD=... mysqldump ... | gzip > ...
- Backup juga storage/app (berkas upload aset). Salin ke luar server.
