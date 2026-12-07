# Розробка SecondSeal

Документ для роботи з кодом. Публічний опис плагіна — у `README.md`.

## Структура

```
secondseal.php               хедер, константи, активаційні хуки, завантаження класів
includes/
  class-plugin.php         boot(), опції, меню
  class-totp.php           Base32 + HOTP/TOTP (RFC 6238)
  class-crypto.php         AES-256-GCM для секретів
  class-user.php           методи, секрети, бекап-коди
  class-providers.php      реєстр методів (фільтр secondseal_providers)
  class-mailer.php         email-коди: відправка, ліміти, перевірка
  class-auth.php           логін: пароль → окремий крок, довіра пристрою
  class-api.php            публічні функції secondseal_*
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

- **Секрети шифруються** AES-256-GCM, ключ = `hash('sha256', wp_salt('auth') . '|secondseal')`. Змінився salt — секрети не читаються, 2FA треба підключити заново.
- **Статичний пароль — bcrypt**, бекап-коди — HMAC-SHA256 (коди мають 40 біт ентропії, повільний хеш тут нічого не додає).
- **Анти-replay**: останній використаний timeslice зберігається, повторний TOTP-код відхиляється.
- **Другий крок — окремий екран** з токеном у HttpOnly cookie + transient: 5 хв, 5 спроб.
- **Довіра пристрою** — підписана cookie на 90 днів; підпис включає `user_pass`, тому зміна пароля знімає довіру з усіх браузерів.
- **Форми не всередині профілю**: `show_user_profile` рендериться всередині `<form id="your-profile">`, тому керування винесено на власну сторінку `profile.php?page=secondseal-profile`. Інакше браузер викидає вкладені `<form>`.
- **`register_activation_hook` на рівні файлу**, не в `plugins_loaded`: під час активації WP підключає файл уже після `plugins_loaded`.
- **`authenticate` не чіпає XML-RPC/REST/WP-CLI** — інакше ламаються application passwords.

## Перевірки

```powershell
php -l **\*.php
.\tools\package.ps1
```

WPCS security-сніфи (escaping / sanitization / nonce) мають давати 0 зауважень.

## Переклади

```powershell
php make-pot.php .        # POT з коду
php build-uk-map.php .    # українська з uk-map.json
```

Решта локалей — машинний переклад, позначений `X-Generator` у заголовку. Плейсхолдери й множину перевіряти після кожної зміни POT.

## Реліз

1. Підняти `Version` у `secondseal.php` і `Stable tag` у `readme.txt`.
2. `.\tools\package.ps1`
3. Залити ZIP у SVN `trunk/`, тег `tags/<version>/`.
4. Оновлені іконки/банер — у SVN `assets/` (див. `assets-src/README.md`).
