# Norway/Nordics grocery Customer OS — публичный evidence ledger

Дата проверки: **2026-07-11**. Полная таблица: `bikube_nordic_grocery_public_evidence_2026-07-11.csv` (270 строк: 9 компаний × 30 функций).

## Метод и шкала
- Только общедоступные официальные страницы, FAQ/условия и официальные карточки приложений; без входа, обхода авторизации и выводов о закрытых экранах.
- `YES` — функция прямо описана публичным источником; `PARTIAL` — публично подтверждена лишь часть функции (в текущем консервативном ledger не использован); `NOT PUBLICLY VERIFIED` — подтверждения в просмотренном публичном материале нет; это **не означает отсутствия функции**; `NOT APPLICABLE` — публично позиционируемый продукт сети является loyalty/in-store app, а не собственным grocery-delivery checkout.
- Confidence относится к силе публичного подтверждения, не к качеству продукта.

## Краткий реестр источников
| Компания | Официальный источник | Что прямо видно публично |
|---|---|---|
| MENY | [Guide: Slik handler du i MENYs nettbutikk](https://meny.no/faq/slik-handler-du-i-nettbutikken) | Вход; доставка/самовывоз и слот; поиск/категории; корзина; checkout; замены; шт./кг; способы оплаты; e-mail/SMS; карта водителя; статус; изменение заказа; списки; Trumf. |
| MENY | [Bruker- og salgsbetingelser](https://meny.no/personvern/bruker-og-salgsbetingelser) | Отмена до lock, итог по фактическому весу, резерв средств, privacy/consent. |
| SPAR | [Bruker- og salgsbetingelser i SPAR Nettbutikk](https://spar.no/bruker-og-salgsbetingelser-i-spar-nettbutikk) | Доставка/самовывоз; замены; весовые товары; резерв и итоговое списание; изменение/отмена; Trumf; e-mail/SMS; privacy. |
| Joker | [Hvordan fungerer nettbutikken](https://joker.no/hvordan-fungerer-nettbutikken) | Доставка или самовывоз; заказ/изменение до 6 часов. |
| Coop | [Coop-appen / handleliste](https://www.coop.no/medlem/fordeler/coop-appen) | Приложение и совместный список; членский контур. |
| REMA 1000 | [Ofte stilte spørsmål](https://www.rema.no/kundeservice/ofte-stilte-sporsmal/) | FAQ по профилю/счёту и Æ; delivery checkout этим источником не подтверждён. |
| KIWI | [KIWI PLUSS-appen](https://kiwi.no/fordeler/kiwi-pluss-appen) | Цифровая карта Trumf, последние чеки, бонус, клиентская газета. |
| Oda | [Oda — App Store](https://apps.apple.com/at/app/oda-online-grocery-store/id1079537578) | Онлайн-магазин, 7000+ товаров, списки; закрытые flow не исследовались. |
| foodora Norway | [Kontakt](https://www.foodora.no/contents/contact.htm) | Help center охватывает заказ, оплату и изменение account data. |
| Wolt Norway | [Wolt — Google Play](https://play.google.com/store/apps/details?id=com.wolt.android&hl=en_US) | Discovery и заказ продуктов/товаров, tracking notifications, support. |

## Синтез паттернов
1. **Два разных класса Customer OS.** MENY/SPAR/Joker/Oda и delivery marketplaces ведут к транзакции; Coop/REMA/KIWI публично сильнее в loyalty, чеках, бонусах и списках. Смешивать их оценки нельзя.
2. **Самый доказательный публичный flow — MENY:** адрес/метод → резерв слота → поиск/каталог → корзина → review заказа → opt-in замен → оплата с резервом → e-mail/SMS → статус/карта → изменение до lock.
3. **Вес и замены требуют честной цены.** MENY и SPAR прямо описывают estimate для товара по весу, небольшой резерв и окончательное списание после комплектации; пользователь платит за фактически полученное.
4. **Order detail — центр post-checkout.** Статус, изменение до cutoff, сообщения об отклонениях и tracking должны жить вокруг одного заказа, а не в разрозненных экранах.
5. **Коммуникация многоуровневая:** e-mail подтверждает договор/изменение, SMS сообщает picking deviation и близкую доставку, in-app/web показывает состояние.
6. **Loyalty apps задают хороший account-home:** цифровая карта, последние чеки, бонус, купоны/газета и список. Это полезнее пустого «дашборда».
7. **Консервативный вывод для BiKuBe V1:** адрес и serviceability; каталог/поиск; корзина; явный слот; политика замен по позиции; estimate/actual для веса; резерв/итог; единая страница заказа; уведомления; cutoff изменения/отмены; рекламация через support. Live GPS/ETA, автоматический refund и retailer inventory нельзя обещать без реального backend-провайдера.

## Ограничения
- Search backend дал слабую индексацию Oda/Wolt/foodora; для них использованы официальные product/contact pages, поэтому многие клетки намеренно `NOT PUBLICLY VERIFIED`.
- `NOT PUBLICLY VERIFIED` нельзя преобразовывать в «NO». Для продуктового решения нужна отдельная ручная walkthrough-сессия с обычным аккаунтом и согласием владельца, либо дополнительные официальные help-center deep links.
- Доступность (WCAG), referrals и desktop-account редко описаны публично; отсутствие доказательства сохранено без догадок.
