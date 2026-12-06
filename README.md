# Розробка Kuba's 2FA

Документ для роботи з кодом. Публічний опис плагіна — у `README.md`.

## Структура

```
kuba-2fa.php               хедер, константи, активаційні хуки, завантаження класів
includes/
  class-plugin.php         boot(), опції, меню
  class-totp.php           Base32 + HOTP/TOTP (RFC 6238)
  class-crypto.php         AES-256-GCM для секретів
  class-user.php           методи, секрети, бекап-коди
  class-providers.php      реєстр методів (фільтр kuba2fa_providers)
  class-mailer.php         email-коди: відправка, ліміти, перевірка
  class-auth.php           логін: пароль → окремий крок, довіра пристрою
  class-api.php            публічні функції kuba2fa_*
  class-donate.php         Whop / Paymento посилання
providers/                 TOTP, email, static — по класу на метод
admin/
  class-admin.php          меню, список юзерів, налаштування
  class-manager.php        усі POST-дії + спільний UI методів
  class-profile.php        статус у профілі + перехід на свою сторінку
  views/                   розмітка
assets/                    адмін-CSS, login-CSS, рендер QR, копіювання промпта
languages/                 POT, uk (ручний), 8 машинних локалей
docs/                      цей файл
tools/                     make-assets.py, package.ps1
```

## Ключові рішення

- **Секрети шифруються** AES-256-GCM, ключ = `hash('sha256', wp_salt('auth') . '|kuba-2fa')`. Змінився salt — секрети не читаються, 2FA треба підключити заново.
- **Статичний пароль — bcrypt**, бекап-коди — HMAC-SHA256 (коди мають 40 біт ентропії, повільний хеш тут нічого не додає).
- **Анти-replay**: останній використаний timeslice зберігається, повторний TOTP-код відхиляється.
- **Другий крок — окремий екран** з токеном у HttpOnly cookie + transient: 5 хв, 5 спроб.
- **Довіра пристрою** — підписана cookie на 90 днів; підпис включає `user_pass`, тому зміна пароля знімає довіру з усіх браузерів.
- **Форми не всередині профілю**: `show_user_profile` рендериться всередині `<form id="your-profile">`, тому керування винесено на власну сторінку `profile.php?page=twofactor-wp-profile`. Інакше браузер викидає вкладені `<form>`.
- **`register_activation_hook` на рівні файлу**, не в `plugins_loaded`: під час активації WP підключає файл уже після `plugins_loaded`.
- **`authenticate` не чіпає XML-RPC/REST/WP-CLI** — інакше ламаються application passwords.

## Перевірки

```powershell
# синтаксис
php -l **\*.php

# ядро TOTP за векторами RFC 6238
php ..\..\..\totp-test.php .

# збірка ZIP (виключає .git, tools, assets-src, кеші)
.\tools\package.ps1
```

WPCS security-сніфи (escaping / sanitization / nonce) мають давати 0 зауважень.

## Переклади

```powershell
# POT з коду
php ..\..\..\make-pot.php .

# uk — з uk-map.json
php ..\..\..\build-uk-map.php .
```

Решта локалей — машинний переклад, позначений `X-Generator` у заголовку. Плейсхолдери й множину перевіряти після кожної зміни POT.

## Реліз

1. Підняти `Version` у `kuba-2fa.php` і `Stable tag` у `readme.txt`.
2. `.\tools\package.ps1`
3. Залити ZIP у SVN `trunk/`, тег `tags/<version>/`.
4. Оновлені іконки/банер — у SVN `assets/` (див. `assets-src/README.md`).
