## Установка и запуск

### 1. Установка проекта
```shell
git clone git@github.com:Vladsg/wowvendortest.git
cd wowvendortest
composer install
```
### 2. Настройка окружения
- Скопировать .env.example и переименовать в .env
- в ``APP_NAME`` указать название проекта
- в ``APP_URL`` указать url проекта
- в параметрах ``DB_*`` указать данные от базы данных
- в параметрах ``REDIS_*`` указать данные от сервера Redis
- Скопировать файл в файл .env.testing и заменить базу данных для проведения тестов

### 3. Запуск миграций
В терминале в корне сайта выполнить команду:
```shell
php artisan migrate
```

### 4. Запуск тестов
В терминале в корне сайта выполнить команду:
```shell
php artisan test
```
или
```shell
php "vendor/phpunit/phpunit/phpunit" --configuration phpunit.xml
```

### 5.Запуск Swagger
- Запустить сервер (например в терминале ```php artisan serve```)
- Перейти в браузере по url ```${APP_URL}/api-documentation```

### 6. Обязательные переменные окружения
- APP_URL
- DB_CONNECTION
- DB_HOST
- DB_PORT
- DB_DATABASE
- DB_USERNAME
- DB_PASSWORD
- REDIS_CLIENT
- REDIS_HOST
- REDIS_PASSWORD
- REDIS_PORT

### 7. Redis
Redis используется для ограничения запросов по апи, а так же для кэширования списка задач пользователя

### 8. Архитектурные решения
- Репозитории - для взаимодействия с данными моделей из базы данных
- Сервисы - для вынесения логики из контроллеров
- Перечисления (Enums) - для лучшего взаимодействия с полями-перечислениями
