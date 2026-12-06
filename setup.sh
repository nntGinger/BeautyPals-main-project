#!/bin/bash
set -e

echo "==================================================================="
echo "  KHOI TAO MOI TRUONG DO AN TU DONG (LARAVEL + DOCKER)"
echo "==================================================================="
echo ""

echo "[*] Kiem tra Docker..."
if ! docker info >/dev/null 2>&1; then
    echo "[!] LOI: Docker chua duoc bat! Vui long bat Docker Desktop truoc."
    exit 1
fi
echo "    -> Docker dang hoat dong tot."

echo ""
echo "[1/7] Kiem tra file cau hinh .env..."
if [ ! -f .env ]; then
    cp .env.example .env
    echo "    -> Da tao file .env tu .env.example."
else
    echo "    -> File .env da co san, bo qua."
fi

echo ""
echo "[2/7] Khoi dong va build cac container Docker..."
docker compose up -d --build

echo ""
echo "[3/7] Cai dat cac goi thu vien Composer..."
docker compose exec -T -e COMPOSER_PROCESS_TIMEOUT=0 app composer install --no-interaction --prefer-dist --optimize-autoloader
if ! docker compose exec -T app test -f vendor/autoload.php; then
    echo "[!] LOI: Thieu vendor/autoload.php sau khi cai Composer."
    exit 1
fi

echo ""
echo "[4/7] Kiem tra APP_KEY va cap quyen thu muc..."
if ! docker compose exec -T app php -r '$e=@file_get_contents(".env")?:""; exit(preg_match("/^APP_KEY=\S+/m",$e)?0:1);'; then
    docker compose exec -T app php artisan key:generate --force
    echo "    -> Da tao APP_KEY moi trong .env."
else
    echo "    -> APP_KEY da ton tai, giu nguyen."
fi
docker compose exec -T app sh -c "chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwx storage bootstrap/cache" || true

echo ""
echo "[5/7] Dang cho co so du lieu MySQL san sang..."
docker compose exec -T app php -r 'for($i=0;$i<30;$i++){try{new PDO("mysql:host=db;port=3306;dbname=laravel","root","root");exit(0);}catch(Exception $e){sleep(1);}}exit(1);' || sleep 5

echo ""
echo "[6/7] Chay Migration, kiem tra schema va nap du lieu demo..."
docker compose exec -T app php artisan config:clear
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan catalog:check-schema
docker compose exec -T app php artisan db:seed --force

echo ""
echo "[7/7] Tao lien ket storage (public/storage)..."
docker compose exec -T app sh -c '[ -L public/storage ] || php artisan storage:link'

echo ""
echo "==================================================================="
echo "  CHUC MUNG! BAN DA THIET LAP THANH CONG!"
echo "  - Web App:   http://localhost:8081"
echo "  - MySQL DB:  localhost:3308 (User: root / Pass: root / DB: laravel)"
echo "  - Demo Pass: Password123! (admin/vendor/customer@beautypals.test)"
echo "==================================================================="
