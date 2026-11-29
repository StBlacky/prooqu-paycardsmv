# Prooqu.kz — кастомные WordPress-плагины

Исходники плагинов для маркетплейса курсов [prooqu.kz](https://prooqu.kz/) (LearnPress + WooCommerce).

## Плагины

| Папка | Назначение | Версия в архиве |
|-------|------------|-----------------|
| `plugins/paycardsmv` | WooCommerce-шлюз оплаты картой / СБП (APPEX Universal API: `payment/init`, HMAC-SHA256), мультивалюта KZT/EUR/USD/RUB | 1.2.0 |
| `plugins/learnpress-woo-payment` | Аддон ThimPress: покупка курсов LearnPress через WooCommerce | 4.1.4 |

Секреты шлюза (`secret_1_*`, `secret_2_*`, URL gateway, счета) хранятся в настройках WooCommerce на сервере, **не** в файлах репозитория.

Purchase code аддона LearnPress Woo Payment в git **не** кладётся (см. `.gitignore`). На проде он остаётся в `wp-content/plugins/learnpress-woo-payment/purchase-code.txt`.

## Установка на сервер

1. Скопируйте папки в `wp-content/plugins/`:
   - `paycardsmv`
   - `learnpress-woo-payment`
2. В админке WordPress активируйте оба плагина (нужны LearnPress и WooCommerce).
3. **WooCommerce → Settings → Payments → mygate** — URL должен быть `…/api/payment/init` (не `payment/start`). Счета и секреты — из ЛК шлюза.
4. На checkout обязательны **email и phone** в биллинге (иначе шлюз отвечает `311`).
5. Callback URL (показывает сам плагин в настройках):
   - checkURL: `https://prooqu.kz/wc-api/mygate_check`
   - payURL: `https://prooqu.kz/wc-api/mygate_pay`
   - start (внутренний): `https://prooqu.kz/wc-api/mygate_start`
6. На странице возврата с оплаты должны стоять шорткоды `mygate_return_success` и `mygate_return_error`.

## Как работаем с Git

1. Правки делаем в этом репозитории.
2. После ревью копируем обновлённую папку плагина на прод (FTP/SFTP/SSH) **поверх** существующей.
3. Перед деплоем — бэкап текущей папки плагина на сервере.
4. Ядро WordPress, LearnPress и WooCommerce сюда не коммитим — обновляются через админку WP.

## Структура

```text
plugins/
  paycardsmv/                 # ваш платёжный шлюз
  learnpress-woo-payment/     # интеграция LP ↔ Woo
```
