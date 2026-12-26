// The words of the demos; what must come out of them is in data/demos.json, the PHP is in scripts/php/demo-<id>/.
type Text = [en: string, ru: string]
export type Outcome = Record<string, number>
interface Row {
    label: Text
    /** null: shown as text, without a verdict */
    good: ((o: Outcome) => boolean) | null
    value: (o: Outcome) => Text
}
export interface DemoText {
    button: Text
    again: Text
    without: Text
    with: Text
    /** shown after each step but the last */
    between: { status: Text; mark: Text }[]
    done: Text
    rows: Row[]
    /** one label per distinct script */
    code: Record<string, Text>
}

export const DEMOS: Record<string, DemoText> = {
    outbox: {
        button: ['Place an order and crash the server', 'Оформить заказ и уронить сервер'],
        again: ['Crash it again', 'Уронить ещё раз'],
        without: ['Without outbox', 'Без outbox'],
        with: ['With outbox', 'С outbox'],
        between: [{ status: ['The order is saved. The server went down before the letter was sent.', 'Заказ сохранён. Сервер упал раньше, чем ушло письмо.'], mark: ['server down', 'сервер упал'] }],
        done: ['The server is back. This is what the two databases hold.', 'Сервер снова работает. Вот что лежит в двух базах.'],
        rows: [
            { label: ['Order', 'Заказ'], good: null, value: () => ['saved', 'сохранён'] },
            { label: ['Letter to the customer', 'Письмо клиенту'], good: (o) => o.letters > 0, value: (o) => (o.letters > 0 ? ['sent after the restart', 'отправлено после перезапуска'] : ['lost for good', 'потеряно навсегда']) },
        ],
        code: { order: ['The order', 'Заказ'], restart: ['After the restart', 'После перезапуска'] },
    },
    'double-pay': {
        button: ['Press “Pay” twice', 'Нажать «Оплатить» дважды'],
        again: ['Pay again', 'Оплатить ещё раз'],
        without: ['Without idempotency', 'Без idempotency'],
        with: ['With idempotency', 'С idempotency'],
        between: [{ status: ['The first click went through, but the answer is slow. The customer presses again.', 'Первое нажатие прошло, но ответ задержался. Клиент нажимает ещё раз.'], mark: ['second click', 'второе нажатие'] }],
        done: ['Both clicks are handled. This is what the two databases hold.', 'Оба нажатия обработаны. Вот что лежит в двух базах.'],
        rows: [
            { label: ['Clicks on “Pay”', 'Нажатий «Оплатить»'], good: null, value: () => ['2', '2'] },
            { label: ['Charged for an order of 990', 'Списано за заказ на 990'], good: (o) => o.charges === 1, value: (o) => (o.charges === 1 ? [`${o.total}, once`, `${o.total}, один раз`] : [`${o.total}, ${o.charges} times`, `${o.total}, ${o.charges} раза`]) },
        ],
        code: { click: ['Each click', 'Каждое нажатие'] },
    },
    'partner-down': {
        button: ['Take the partner down and let 100 visitors in', 'Отключить партнёра и впустить 100 посетителей'],
        again: ['Take it down again', 'Отключить ещё раз'],
        without: ['Without circuit-breaker', 'Без circuit-breaker'],
        with: ['With circuit-breaker', 'С circuit-breaker'],
        between: [],
        done: ['A hundred visitors came while the partner was down.', 'Пока партнёр не работал, пришли сто посетителей.'],
        rows: [
            { label: ['Visitors who waited 3 seconds', 'Ждали по 3 секунды'], good: (o) => o.waited < 50, value: (o) => [`${o.waited} of 100`, `${o.waited} из 100`] },
            { label: ['Time lost in total', 'Всего потеряно на ожидание'], good: (o) => o.waited < 50, value: (o) => [`${o.seconds} s`, `${o.seconds} с`] },
        ],
        code: { day: ['A hundred visitors', 'Сто посетителей'] },
    },
    'foreign-link': {
        button: ['Send two malicious links', 'Прислать две вредоносные ссылки'],
        again: ['Send them again', 'Прислать ещё раз'],
        without: ['The usual link check', 'Обычная проверка ссылки'],
        with: ['With pinned-http-client', 'С pinned-http-client'],
        between: [],
        done: ['Both sites have looked at the links.', 'Оба сайта проверили ссылки.'],
        rows: [
            { label: ['Malicious links sent', 'Прислано вредоносных ссылок'], good: null, value: (o) => [`${o.links}`, `${o.links}`] },
            { label: ['Allowed into the internal network', 'Пропущено во внутреннюю сеть'], good: (o) => o.reached === 0, value: (o) => (o.reached === 0 ? ['none', 'ни одной'] : [`${o.reached} of ${o.links}`, `${o.reached} из ${o.links}`]) },
        ],
        code: { links: ['Checking the links', 'Проверка ссылок'] },
    },
}
