import React, { useEffect, useState, createContext, useContext, useCallback } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Link, NavLink, Navigate, useNavigate, useParams } from 'react-router-dom';
import { api, csrfClient } from './services/api';
import './style.css';
type Row = Record<string, any>;
type User = {
    id: number;
    name: string;
    email: string;
    phone?: string;
    avatar?: string;
    roles: string[];
    permissions: string[];
    last_login_at?: string;
};
const Auth = createContext<{
    user: User | null;
    loading: boolean;
    setUser: (u: User | null) => void;
}>({ user: null, loading: true, setUser: () => { } });
function can(u: User | null, p: string) { return !!u && (u.roles.includes('super_admin') || u.permissions.includes(p)); }
const roles = ['super_admin', 'admin', 'manager', 'receptionist', 'housekeeping', 'accountant', 'guest'];
const labels: Record<string, string> = { available: 'Свободен', occupied: 'Занят', cleaning: 'Уборка', maintenance: 'Обслуживание', out_of_service: 'Выведен из эксплуатации', pending: 'Ожидает', confirmed: 'Подтверждено', checked_in: 'Заселён', checked_out: 'Выселен', cancelled: 'Отменено', no_show: 'Неявка', paid: 'Оплачено', failed: 'Ошибка', refunded: 'Возвращено', partially_refunded: 'Частичный возврат', assigned: 'Назначено', in_progress: 'В работе', completed: 'Завершено', checkout_cleaning: 'Уборка после выезда', scheduled_cleaning: 'Плановая уборка', inspection: 'Инспекция', repair: 'Ремонт', low: 'Низкий', normal: 'Обычный', high: 'Высокий', urgent: 'Срочный', cash: 'Наличные', card: 'Карта', transfer: 'Перевод', super_admin: 'Супер-администратор', admin: 'Администратор', manager: 'Менеджер', receptionist: 'Ресепшен', housekeeping: 'Уборка', accountant: 'Бухгалтер', guest: 'Гость' };
const tr = (x: any) => labels[String(x)] || String(x ?? '—');
const nameOf = (g: Row) => `${g.first_name ?? ''} ${g.last_name ?? ''}`.trim();
function money(v: unknown) { const s = String(v ?? '0.00'); const m = /^(-?)(\d+)(?:\.(\d{1,2}))?$/.exec(s); if (!m)
    return '—'; const whole = BigInt(m[2]); const fraction = (m[3] ?? '').padEnd(2, '0'); const f = new Intl.NumberFormat('ru-KZ', { style: 'currency', currency: 'KZT', minimumFractionDigits: 2, maximumFractionDigits: 2 }); const parts = f.formatToParts(whole); return (m[1] || '') + parts.map(p => p.type === 'fraction' ? fraction : p.value).join(''); }
function errorText(e: any) { return Object.values(e?.response?.data?.errors ?? {}).flat().join(' ') || e?.response?.data?.message || e?.message || 'Ошибка запроса'; }
function date(n = 0) { const d = new Date(); d.setDate(d.getDate() + n); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
const dateAdd = (d: string, n: number) => { const x = new Date(d + 'T00:00:00Z'); x.setUTCDate(x.getUTCDate() + n); return x.toISOString().slice(0, 10); };
function useLoad(path: string, params: Row = {}) { const [rows, setRows] = useState<Row[]>([]); const [meta, setMeta] = useState<Row>({}); const [error, setError] = useState(''); const [loading, setLoading] = useState(true); const [version, setVersion] = useState(0); const key = JSON.stringify(params); useEffect(() => { const c = new AbortController(); setLoading(true); setError(''); api.get(path, { params: JSON.parse(key), signal: c.signal }).then(({ data }) => { setRows(Array.isArray(data) ? data : data.data ?? []); setMeta(Array.isArray(data) ? {} : data.meta ?? data); }).catch(e => { if (!c.signal.aborted)
    setError(errorText(e)); }).finally(() => { if (!c.signal.aborted)
    setLoading(false); }); return () => c.abort(); }, [path, key, version]); return { rows, meta, error, loading, reload: () => setVersion(v => v + 1) }; }
function useOptions(path: string, format: (r: Row) => string, enabled = true) { const [opts, setOpts] = useState<Option[]>([]); const [err, setErr] = useState(''); useEffect(() => { if (!enabled)
    return; const c = new AbortController(); (async () => { try {
    let page = 1;
    let all: Row[] = [];
    while (true) {
        const { data } = await api.get(path, { params: { page }, signal: c.signal });
        all = all.concat(Array.isArray(data) ? data : data.data ?? []);
        const last = data.meta?.last_page ?? data.last_page ?? 1;
        if (page >= last)
            break;
        page++;
    }
    if (!c.signal.aborted)
        setOpts(all.map(r => ({ value: String(r.id), label: format(r) })));
}
catch (e) {
    if (!c.signal.aborted)
        setErr(errorText(e));
} })(); return () => c.abort(); }, [path, enabled]); return { opts, err }; }
type Option = {
    value: string;
    label: string;
};
type Field = {
    key: string;
    label: string;
    type?: string;
    options?: Option[];
    required?: boolean;
};
const options = (s: string[]): Option[] => s.map(v => ({ value: v, label: tr(v) }));
function Form({ fields, initial = {}, submit, button = 'Сохранить', onDone }: {
    fields: Field[];
    initial?: Row;
    submit: (d: Row) => Promise<any>;
    button?: string;
    onDone?: () => void;
}) { const [values, setValues] = useState<Row>(initial); const [err, setErr] = useState(''); const [busy, setBusy] = useState(false); return <form className="form" onSubmit={async (e) => { e.preventDefault(); setBusy(true); setErr(''); try {
    const d: Row = {};
    for (const f of fields) {
        const v = values[f.key] ?? '';
        if (f.type === 'password' && !v && !f.required)
            continue;
        d[f.key] = f.type === 'boolean' ? Boolean(v) : f.type === 'multi' ? (Array.isArray(v) ? v : []) : v === '' ? null : f.type === 'number' ? Number(v) : v;
    }
    await submit(d);
    onDone?.();
}
catch (e) {
    setErr(errorText(e));
}
finally {
    setBusy(false);
} }}>{fields.map(f => <label key={f.key}>{f.label}{f.type === 'boolean' ? <input type="checkbox" checked={!!values[f.key]} onChange={e => setValues({ ...values, [f.key]: e.target.checked })}/> : f.type === 'multi' ? <select multiple required={f.required} value={values[f.key] ?? []} onChange={e => setValues({ ...values, [f.key]: Array.from(e.target.selectedOptions).map(x => x.value) })}>{f.options?.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}</select> : f.options ? <select required={f.required} value={values[f.key] ?? ''} onChange={e => setValues({ ...values, [f.key]: e.target.value })}><option value="">Выберите</option>{f.options.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}</select> : f.type === 'textarea' ? <textarea value={values[f.key] ?? ''} onChange={e => setValues({ ...values, [f.key]: e.target.value })}/> : <input required={f.required} type={f.type === 'money' ? 'text' : f.type || 'text'} inputMode={f.type === 'money' ? 'decimal' : undefined} value={values[f.key] ?? ''} onChange={e => setValues({ ...values, [f.key]: e.target.value })}/>}</label>)}{err && <p className="error">{err}</p>}<button disabled={busy}>{busy ? 'Сохранение…' : button}</button></form>; }
function Table({ rows, cols, action }: {
    rows: Row[];
    cols: [
        string,
        (r: Row) => React.ReactNode
    ][];
    action?: (r: Row) => React.ReactNode;
}) { return <div className="table-wrap" tabIndex={0} role="region" aria-label="Таблица данных"><table><thead><tr>{cols.map(([k]) => <th scope="col" key={k}>{k}</th>)}{action && <th scope="col" className="no-print">Действия</th>}</tr></thead><tbody>{rows.map((r, i) => <tr key={r.id ?? i}>{cols.map(([k, render]) => <td key={k}>{render(r)}</td>)}{action && <td className="action-cell"><div className="actions">{action(r)}</div></td>}</tr>)}</tbody></table>{!rows.length && <p className="muted">Нет записей</p>}</div>; }
function PageNav({ meta, page, setPage }: {
    meta: Row;
    page: number;
    setPage: (n: number) => void;
}) { return meta.last_page > 1 ? <div className="actions pagination"><button disabled={page <= 1} onClick={() => setPage(page - 1)}>Назад</button><span>{page} / {meta.last_page}</span><button disabled={page >= meta.last_page} onClick={() => setPage(page + 1)}>Далее</button></div> : null; }
function Status({ value }: {
    value: string;
}) { return <span className={'status ' + value}>{tr(value)}</span>; }
function Health() { const [state, setState] = useState<Row>({}); useEffect(() => { api.get('health').then(r => setState(r.data)).catch(e => setState(e.response?.data ?? { success: false, database: errorText(e) })); }, []); return <section className="card health-card"><h1>Состояние системы</h1><p>{state.application ?? 'Hotel Management System'}</p><p className={state.success ? 'ok' : 'muted'}>{state.success === true ? 'Backend и база данных доступны' : state.success === false ? 'Нет связи с сервером или БД' : 'Проверка соединения…'}</p><pre>{JSON.stringify(state, null, 2)}</pre></section>; }
function Login({ register = false }: {
    register?: boolean;
}) { const { user, setUser } = useContext(Auth); const nav = useNavigate(); if (user)
    return <Navigate to="/profile" replace/>; const fields: Field[] = [...(register ? [{ key: 'name', label: 'Имя и фамилия', required: true }, { key: 'phone', label: 'Телефон' }] : []), { key: 'email', label: 'Электронная почта', type: 'email', required: true }, { key: 'password', label: 'Пароль', type: 'password', required: true }, ...(register ? [{ key: 'password_confirmation', label: 'Повторите пароль', type: 'password', required: true }] : [])]; return <section className="card auth"><div className="auth-mark"><Icon name="hotel"/></div><h1>{register ? 'Регистрация гостя' : 'Вход в систему'}</h1><Form fields={fields} button={register ? 'Зарегистрироваться' : 'Войти'} submit={async (d) => { await csrfClient.get('/sanctum/csrf-cookie'); const { data } = await api.post(register ? 'register' : 'login', d); setUser(data.data); nav('/profile'); }}/><Link className="auth-link" to={register ? '/login' : '/register'}>{register ? 'Уже есть аккаунт? Войти' : 'Регистрация гостя'}</Link></section>; }
function Guard({ permission, children }: {
    permission: string;
    children: React.ReactNode;
}) { const { user, loading } = useContext(Auth); if (loading)
    return <p>Загрузка…</p>; if (!user)
    return <Navigate to="/login" replace/>; return can(user, permission) ? <>{children}</> : <section className="card message-page"><div className="message-code" aria-hidden="true">403</div><h1>Доступ запрещён</h1><p>У вас нет разрешения {permission}</p></section>; }
// Форматирование только для отображения, исходное значение API не меняется.
function displayLogin(value?: string) {
    if (!value) return '—';
    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) return value;
    const day = new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' }).format(parsed).replace(/\s*г\.$/, '');
    const clock = new Intl.DateTimeFormat('ru-RU', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(parsed);
    return `${day}, ${clock}`;
}
function Profile() {
    const { user } = useContext(Auth);
    return <><div className="heading"><h1>Профиль</h1></div><section className="card profile-card">
        <div className="profile-summary"><div className="profile-avatar"><Icon name="profile"/></div><div className="profile-identity"><h2>{user?.name}</h2><p className="muted">{user?.email}</p><div className="profile-roles">{user?.roles.map(role => <span className="role-tag" key={role}>{tr(role)}</span>)}</div></div></div>
        <dl className="profile-fields"><div><dt>Имя и фамилия</dt><dd>{user?.name ?? '—'}</dd></div><div><dt>Электронная почта</dt><dd>{user?.email ?? '—'}</dd></div><div><dt>Телефон</dt><dd>{user?.phone ?? '—'}</dd></div><div><dt>Роли</dt><dd>{user?.roles.map(tr).join(', ') || '—'}</dd></div><div><dt>Последний вход</dt><dd>{displayLogin(user?.last_login_at)}</dd></div></dl>
    </section></>;
}
function Catalog({ kind }: {
    kind: string;
}) { const { user } = useContext(Auth); const service = kind === 'services'; const path = service ? 'services' : `catalog/${kind}`; const [page, setPage] = useState(1); const [filter, setFilter] = useState<Row>({}); const data = useLoad(path, { page, ...filter }); const [edit, setEdit] = useState<Row | null>(null); const [err, setErr] = useState(''); const manage = can(user, service ? 'services.manage' : 'rooms.manage'); const floors = useOptions('catalog/floors', r => r.name, kind === 'rooms'); const types = useOptions('catalog/room-types', r => r.name, kind === 'rooms'); const statusOpts = options(['available', 'occupied', 'cleaning', 'maintenance', 'out_of_service']); let fields: Field[] = []; let cols: [
    string,
    (r: Row) => React.ReactNode
][] = []; let title = ''; switch (kind) {
    case 'rooms':
        title = 'Номерной фонд';
        fields = [{ key: 'number', label: 'Номер', required: true }, { key: 'floor_id', label: 'Этаж', options: floors.opts, required: true }, { key: 'room_type_id', label: 'Категория', options: types.opts, required: true }, { key: 'status', label: 'Статус', options: statusOpts }, { key: 'notes', label: 'Заметки', type: 'textarea' }];
        cols = [['Номер', r => r.number], ['Этаж', r => r.floor?.name], ['Категория', r => r.room_type?.name], ['Цена / ночь', r => money(r.room_type?.nightly_price)], ['Статус', r => <Status value={r.status}/>]];
        break;
    case 'floors':
        title = 'Этажи';
        fields = [{ key: 'number', label: 'Номер этажа', type: 'number', required: true }, { key: 'name', label: 'Название', required: true }];
        cols = [['Этаж', r => r.number], ['Название', r => r.name]];
        break;
    case 'room-types':
        title = 'Категории номеров';
        fields = [{ key: 'name', label: 'Название', required: true }, { key: 'capacity', label: 'Вместимость', type: 'number', required: true }, { key: 'nightly_price', label: 'Цена за ночь, ₸', type: 'money', required: true }, { key: 'features', label: 'Характеристики', type: 'textarea' }];
        cols = [['Категория', r => r.name], ['Вместимость', r => r.capacity], ['Цена / ночь', r => money(r.nightly_price)], ['Характеристики', r => r.features]];
        break;
    default:
        title = 'Дополнительные услуги';
        fields = [{ key: 'name', label: 'Название', required: true }, { key: 'price', label: 'Цена, ₸', type: 'money', required: true }, { key: 'is_active', label: 'Активна', type: 'boolean' }];
        cols = [['Услуга', r => r.name], ['Цена', r => money(r.price)], ['Активна', r => r.is_active ? 'Да' : 'Нет']];
} return <><div className="heading"><h1>{title}</h1>{manage && <button onClick={() => setEdit(kind === 'rooms' ? { status: 'available' } : service ? { is_active: true } : {})}>Добавить</button>}</div>{kind === 'rooms' && <div className="filters"><input placeholder="Поиск по номеру" value={filter.search ?? ''} onChange={e => { setPage(1); setFilter({ ...filter, search: e.target.value || undefined }); }}/>{[{ key: 'floor_id', opts: floors.opts }, { key: 'room_type_id', opts: types.opts }, { key: 'status', opts: statusOpts }].map(f => <select key={f.key} value={filter[f.key] ?? ''} onChange={e => { setPage(1); setFilter({ ...filter, [f.key]: e.target.value || undefined }); }}><option value="">Все</option>{f.opts.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}</select>)}</div>}{(err || data.error || floors.err || types.err) && <p className="error">{err || data.error || floors.err || types.err}</p>}{edit && <section className="card"><h2>{edit.id ? 'Редактирование' : 'Новая запись'}</h2><Form key={edit.id ?? 'new'} fields={fields} initial={edit} submit={d => edit.id ? api.put(`${path}/${edit.id}`, d) : api.post(path, d)} onDone={() => { setEdit(null); data.reload(); }}/><button className="secondary" onClick={() => setEdit(null)}>Закрыть</button></section>}<Table rows={data.rows} cols={cols} action={manage ? r => <><button className="secondary" onClick={() => setEdit(r)}>Изменить</button><button className="danger" onClick={async () => { if (confirm('Удалить запись?'))
    try {
        await api.delete(`${path}/${r.id}`);
        data.reload();
    }
    catch (e) {
        setErr(errorText(e));
    } }}>Удалить</button></> : undefined}/><PageNav meta={data.meta} page={page} setPage={setPage}/></>; }
function Guests() { const { user } = useContext(Auth); const [page, setPage] = useState(1); const [search, setSearch] = useState(''); const [edit, setEdit] = useState<Row | null>(null); const [history, setHistory] = useState<Row[] | null>(null); const [err, setErr] = useState(''); const data = useLoad('guests', { search, page }); const fields: Field[] = [{ key: 'first_name', label: 'Имя', required: true }, { key: 'last_name', label: 'Фамилия', required: true }, { key: 'email', label: 'Email', type: 'email' }, { key: 'phone', label: 'Телефон' }, { key: 'preferences', label: 'Предпочтения', type: 'textarea' }, ...(can(user, 'guests.documents') ? [{ key: 'document_type', label: 'Тип документа' }, { key: 'document_number', label: 'Номер документа' }] : []), ...(can(user, 'guests.notes') ? [{ key: 'notes', label: 'Служебные заметки', type: 'textarea' }] : [])]; return <><div className="heading"><h1>Гости</h1>{can(user, 'guests.manage') && <button onClick={() => setEdit({})}>Новая карточка</button>}</div><input placeholder="Имя, фамилия, телефон, email" value={search} onChange={e => { setPage(1); setSearch(e.target.value); }}/>{(err || data.error) && <p className="error">{err || data.error}</p>}{edit && <section className="card"><Form key={edit.id ?? 'new'} fields={fields} initial={edit} submit={d => edit.id ? api.put(`guests/${edit.id}`, d) : api.post('guests', d)} onDone={() => { setEdit(null); data.reload(); }}/><button className="secondary" onClick={() => setEdit(null)}>Закрыть</button></section>}<Table rows={data.rows} cols={[["Гость", nameOf], ['Email', r => r.email], ['Телефон', r => r.phone]]} action={r => <><button className="secondary" onClick={async () => { try {
    const { data } = await api.get(`guests/${r.id}/history`);
    setHistory(data.data);
}
catch (e) {
    setErr(errorText(e));
} }}>История</button>{can(user, 'guests.manage') && <><button className="secondary" onClick={() => setEdit(r)}>Изменить</button><button className="danger" onClick={async () => { if (confirm('Архивировать гостя?'))
    try {
        await api.delete(`guests/${r.id}`);
        data.reload();
    }
    catch (e) {
        setErr(errorText(e));
    } }}>Архив</button></>}</>}/><PageNav meta={data.meta} page={page} setPage={setPage}/>{history && <section className="card"><h2>История бронирований и проживаний</h2><Table rows={history} cols={[["Номер", r => r.room?.number], ['Заезд', r => r.check_in], ['Выезд', r => r.check_out], ['Статус', r => tr(r.status)], ['Фактическое заселение', r => r.stay?.checked_in_at], ['Фактический выезд', r => r.stay?.checked_out_at]]}/><button onClick={() => setHistory(null)}>Закрыть</button></section>}</>; }
const bookingCols: [
    string,
    (r: Row) => React.ReactNode
][] = [['Бронь', r => r.id], ['Номер', r => r.room?.number], ['Гость', r => r.guest ? nameOf(r.guest) : '—'], ['Заезд', r => r.check_in], ['Выезд', r => r.check_out], ['Стоимость', r => money(r.total_amount)], ['Статус', r => <Status value={r.status}/>]];
function Bookings() { const { user } = useContext(Auth); const [page, setPage] = useState(1); const [status, setStatus] = useState(''); const data = useLoad('bookings', { page, status: status || undefined }); const [edit, setEdit] = useState(false); const [err, setErr] = useState(''); const guests = useOptions('guests', nameOf, can(user, 'bookings.manage')); const rooms = useOptions('rooms', r => `${r.number} · ${r.room_type?.name ?? ''}`, can(user, 'rooms.view')); const fields: Field[] = [...(can(user, 'bookings.manage') ? [{ key: 'guest_id', label: 'Гость', options: guests.opts, required: true }] : []), { key: 'room_id', label: 'Номер', options: rooms.opts, required: true }, { key: 'check_in', label: 'Заезд', type: 'date', required: true }, { key: 'check_out', label: 'Выезд', type: 'date', required: true }, { key: 'guests_count', label: 'Количество гостей', type: 'number', required: true }]; const act = async (id: number, path: string, d: Row = {}, method = 'post') => { try {
    await api.request({ url: `bookings/${id}/${path}`, method, data: d });
    data.reload();
}
catch (e) {
    setErr(errorText(e));
} }; return <><div className="heading"><h1>Бронирования</h1>{can(user, 'bookings.create') && <button onClick={() => setEdit(true)}>Создать бронь</button>}</div><div className="filters"><select value={status} onChange={e => { setStatus(e.target.value); setPage(1); }}><option value="">Все статусы</option>{options(['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show']).map(o => <option key={o.value} value={o.value}>{o.label}</option>)}</select></div>{(err || data.error || rooms.err || guests.err) && <p className="error">{err || data.error || rooms.err || guests.err}</p>}{edit && <section className="card"><h2>Новое бронирование</h2><Form fields={fields} initial={{ check_in: date(), check_out: date(1), guests_count: 1 }} submit={d => api.post('bookings', d)} onDone={() => { setEdit(false); data.reload(); }}/><button className="secondary" onClick={() => setEdit(false)}>Закрыть</button></section>}<Table rows={data.rows} cols={bookingCols} action={r => <><Link className="button secondary" to={`/bookings/${r.id}`}>Подробнее / счёт</Link>{can(user, 'bookings.manage') && r.status === 'pending' && <button onClick={() => act(r.id, 'status', { status: 'confirmed' }, 'patch')}>Подтвердить</button>}{can(user, 'bookings.status') && ['pending', 'confirmed'].includes(r.status) && <button className="danger" onClick={() => act(r.id, 'status', { status: 'cancelled' }, 'patch')}>Отменить</button>}{can(user, 'bookings.manage') && r.status === 'confirmed' && <button className="secondary" onClick={() => act(r.id, 'status', { status: 'no_show' }, 'patch')}>Неявка</button>}{can(user, 'stays.manage') && r.status === 'confirmed' && <button onClick={() => act(r.id, 'check-in')}>Заселить</button>}{can(user, 'stays.manage') && r.status === 'checked_in' && <button onClick={() => act(r.id, 'check-out')}>Выселить</button>}</>}/><PageNav meta={data.meta} page={page} setPage={setPage}/></>; }
function Calendar() { const [from, setFrom] = useState(date()); const [to, setTo] = useState(date(14)); const [params, setParams] = useState({ from, to }); const data = useLoad('calendar', params); const days: string[] = []; for (let d = params.from; d < params.to && days.length < 62; d = dateAdd(d, 1))
    days.push(d); return <><h1>Календарь занятости</h1><form className="filters" onSubmit={e => { e.preventDefault(); setParams({ from, to }); }}><label>С <input type="date" value={from} onChange={e => setFrom(e.target.value)}/></label><label>До <input type="date" value={to} onChange={e => setTo(e.target.value)}/></label><button>Показать</button></form><p className="calendar-legend"><span><i className="legend-booked"/>Синий: бронь,</span><span><i className="legend-blocked"/>красный: ремонт или исключение из фонда,</span><span><i className="legend-free"/>светлый: свободно.</span></p>{data.error && <p className="error">{data.error}</p>}<div className="table-wrap calendar-wrap" tabIndex={0} role="region" aria-label="Календарь занятости"><table className="calendar"><thead><tr><th scope="col">Номер</th>{days.map(d => <th scope="col" key={d}>{d.slice(5)}</th>)}</tr></thead><tbody>{data.rows.map(r => <tr key={r.id}><th scope="row">{r.number}</th>{days.map(d => { const blocked = ['maintenance', 'out_of_service'].includes(r.status); const booked = r.bookings.some((b: Row) => b.check_in <= d && b.check_out > d); return <td key={d} title={blocked ? 'Недоступен' : booked ? 'Забронирован' : 'Свободен'} className={blocked ? 'blocked' : booked ? 'booked' : 'free'}>{blocked ? '×' : booked ? '●' : '·'}</td>; })}</tr>)}</tbody></table></div></>; }
function Invoice() { const { id } = useParams(); const { user } = useContext(Auth); const [d, setD] = useState<Row | null>(null); const [err, setErr] = useState(''); const [version, setVersion] = useState(0); const [refund, setRefund] = useState<Row | null>(null); const [paymentKey, setPaymentKey] = useState(() => crypto.randomUUID()); const services = useOptions('services', r => `${r.name} · ${money(r.price)}`, can(user, 'payments.create')); const reload = () => setVersion(v => v + 1); useEffect(() => { const c = new AbortController(); api.get(`bookings/${id}/invoice`, { signal: c.signal }).then(r => setD(r.data)).catch(e => { if (!c.signal.aborted)
    setErr(errorText(e)); }); return () => c.abort(); }, [id, version]); if (!d)
    return <p className={err ? 'error' : ''}>{err || 'Загрузка…'}</p>; const b = d.booking; const path = `bookings/${id}`; return <><div className="heading"><h1>Счёт №{b.id}</h1><button onClick={() => window.print()}>Печать</button></div><section className="card invoice-card"><p>Гость: {nameOf(b.guest)} · Номер {b.room.number}</p><p>Период: {b.check_in} — {b.check_out} · {tr(b.status)}</p><div className="kpis">{[['Итого', d.amounts.total], ['Оплачено', d.amounts.paid], ['Остаток', d.amounts.balance]].map(([k, v]) => <div key={k}><small>{k}</small><strong>{money(v)}</strong></div>)}</div><h2>Начисления</h2><p>Проживание: {money(b.total_amount)}</p><Table rows={b.services} cols={[["Услуга", r => r.service?.name], ['Количество', r => r.quantity], ['Цена', r => money(r.unit_price)], ['Сумма', r => money(r.total_amount)]]}/><h2>Платежи</h2><Table rows={b.payments} cols={[["Сумма", r => money(r.amount)], ['Возвращено', r => money(r.refunded_amount)], ['Метод', r => tr(r.method)], ['Статус', r => tr(r.status)]]} action={can(user, 'payments.refund') ? r => ['paid', 'partially_refunded'].includes(r.status) && <button className="secondary" onClick={() => setRefund(r)}>Возврат</button> : undefined}/><h2>История операций</h2><Table rows={d.history} cols={[["Дата", r => r.created_at], ['Операция', r => r.event === 'refund' ? 'Возврат' : r.event === 'paid' ? 'Оплата' : r.event], ['Сумма', r => r.data?.amount ? money(r.data.amount) : '—']]}/></section>{err && <p className="error">{err}</p>}{can(user, 'payments.create') && !['cancelled', 'checked_out', 'no_show'].includes(b.status) && <div className="grid no-print"><section className="card"><h2>Принять оплату</h2><Form key={paymentKey} fields={[{ key: 'amount', label: 'Сумма, ₸', type: 'money', required: true }, { key: 'method', label: 'Способ', options: options(['cash', 'card', 'transfer']), required: true }, { key: 'status', label: 'Статус', options: options(['paid', 'pending']), required: true }]} initial={{ amount: d.amounts.balance, method: 'cash', status: 'paid' }} submit={v => api.post(`${path}/payments`, v, { headers: { 'Idempotency-Key': paymentKey } })} onDone={() => { setPaymentKey(crypto.randomUUID()); reload(); }}/></section><section className="card"><h2>Начислить услугу</h2><Form fields={[{ key: 'service_id', label: 'Услуга', options: services.opts, required: true }, { key: 'quantity', label: 'Количество', type: 'number', required: true }]} initial={{ quantity: 1 }} submit={v => api.post(`${path}/services`, v)} onDone={reload}/>{services.err && <p className="error">{services.err}</p>}</section></div>}{refund && <section className="card no-print"><h2>Возврат платежа</h2><Form key={refund.id} fields={[{ key: 'amount', label: 'Сумма возврата', type: 'money', required: true }]} submit={v => api.post(`${path}/payments/${refund.id}/refund`, v)} onDone={() => { setRefund(null); reload(); }}/><button onClick={() => setRefund(null)}>Закрыть</button></section>}{can(user, 'stays.override_debt') && b.status === 'checked_in' && <section className="card no-print"><h2>Выселение с задолженностью</h2><Form fields={[{ key: 'reason', label: 'Причина исключения', type: 'textarea', required: true }]} submit={v => api.post(`${path}/check-out`, v)} onDone={reload}/></section>}</>; }
function Tasks() { const { user } = useContext(Auth); const manage = can(user, 'tasks.manage'); const [page, setPage] = useState(1); const [filters, setFilters] = useState<Row>({}); const data = useLoad('tasks', { page, ...filters }); const [create, setCreate] = useState(false); const [assign, setAssign] = useState<Row | null>(null); const [err, setErr] = useState(''); const rooms = useOptions('rooms', r => r.number, manage); const floors = useOptions('catalog/floors', r => r.name, manage); const assignees = useOptions('assignees', r => r.name, manage); const fields: Field[] = [{ key: 'room_id', label: 'Номер', options: rooms.opts, required: true }, { key: 'assignee_id', label: 'Исполнитель', options: assignees.opts }, { key: 'type', label: 'Тип', options: options(['checkout_cleaning', 'scheduled_cleaning', 'inspection', 'maintenance', 'repair']), required: true }, { key: 'priority', label: 'Приоритет', options: options(['low', 'normal', 'high', 'urgent']), required: true }, { key: 'notes', label: 'Заметки', type: 'textarea' }]; const act = async (r: Row, status: string) => { try {
    await api.patch(`tasks/${r.id}/status`, { status });
    data.reload();
}
catch (e) {
    setErr(errorText(e));
} }; return <><div className="heading"><h1>Уборка и обслуживание</h1>{manage && <button onClick={() => setCreate(true)}>Создать задачу</button>}</div><div className="filters">{[{ key: 'floor_id', opts: floors.opts }, { key: 'room_id', opts: rooms.opts }, { key: 'status', opts: options(['pending', 'assigned', 'in_progress', 'completed', 'cancelled']) }].filter(f => manage || f.key === 'status').map(f => <select key={f.key} value={filters[f.key] ?? ''} onChange={e => { setPage(1); setFilters({ ...filters, [f.key]: e.target.value || undefined }); }}><option value="">Все</option>{f.opts.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}</select>)}</div>{(err || data.error) && <p className="error">{err || data.error}</p>}{create && <section className="card"><Form fields={fields} initial={{ priority: 'normal', type: 'scheduled_cleaning' }} submit={d => api.post('tasks', d)} onDone={() => { setCreate(false); data.reload(); }}/><button onClick={() => setCreate(false)}>Закрыть</button></section>}{assign && <section className="card"><h2>Назначить задачу №{assign.id}</h2><Form key={assign.id} fields={[{ key: 'assignee_id', label: 'Сотрудник', options: assignees.opts, required: true }]} submit={d => api.patch(`tasks/${assign.id}/assign`, d)} onDone={() => { setAssign(null); data.reload(); }}/><button onClick={() => setAssign(null)}>Закрыть</button></section>}<Table rows={data.rows} cols={[["Номер", r => r.room?.number], ['Тип', r => tr(r.type)], ['Приоритет', r => tr(r.priority)], ['Исполнитель', r => r.assignee?.name ?? '—'], ['Статус', r => <Status value={r.status}/>], ['Начало', r => r.started_at ?? '—'], ['Окончание', r => r.completed_at ?? '—']]} action={r => <>{manage && ['pending', 'assigned'].includes(r.status) && <button onClick={() => setAssign(r)}>Назначить</button>}{r.status === 'assigned' && <button onClick={() => act(r, 'in_progress')}>Начать</button>}{r.status === 'in_progress' && <button onClick={() => act(r, 'completed')}>Завершить</button>}{manage && ['pending', 'assigned', 'in_progress'].includes(r.status) && <button className="danger" onClick={() => act(r, 'cancelled')}>Отменить</button>}</>}/><PageNav meta={data.meta} page={page} setPage={setPage}/></>; }
function Users() { const [page, setPage] = useState(1); const data = useLoad('users', { page }); const [edit, setEdit] = useState<Row | null>(null); const fields: Field[] = [{ key: 'name', label: 'Имя', required: true }, { key: 'email', label: 'Email', type: 'email', required: true }, { key: 'phone', label: 'Телефон' }, { key: 'avatar', label: 'URL аватара' }, { key: 'password', label: 'Пароль (от 12 символов)', type: 'password', required: !edit?.id }, { key: 'is_active', label: 'Активен', type: 'boolean' }, { key: 'roles', label: 'Роли', type: 'multi', options: options(roles), required: true }]; return <><div className="heading"><h1>Пользователи</h1><button onClick={() => setEdit({ is_active: true, roles: [] })}>Добавить сотрудника</button></div>{data.error && <p className="error">{data.error}</p>}{edit && <section className="card"><Form key={edit.id ?? 'new'} fields={fields} initial={edit} submit={d => edit.id ? api.put(`users/${edit.id}`, d) : api.post('users', d)} onDone={() => { setEdit(null); data.reload(); }}/><button onClick={() => setEdit(null)}>Закрыть</button></section>}<Table rows={data.rows} cols={[["Имя", r => r.name], ['Email', r => r.email], ['Роли', r => r.roles.map(tr).join(', ')], ['Активен', r => r.is_active ? 'Да' : 'Нет']]} action={r => <button className="secondary" onClick={() => setEdit(r)}>Изменить</button>}/><PageNav meta={data.meta} page={page} setPage={setPage}/></>; }
function Reports() { const { user } = useContext(Auth); const [filter, setFilter] = useState<Row>({ from: date(), to: date(30) }); const [report, setReport] = useState<Row | null>(null); const [err, setErr] = useState(''); const floors = useOptions('catalog/floors', r => r.name, can(user, 'rooms.view')); const exp = useLoad('reports/exports'); const [format, setFormat] = useState('csv'); const fetchReport = useCallback(async (f: Row) => { setErr(''); try {
    setReport((await api.get('reports', { params: f })).data);
}
catch (e) {
    setErr(errorText(e));
} }, []); useEffect(() => { void fetchReport(filter); }, []); const fields: Field[] = [{ key: 'from', label: 'С', type: 'date', required: true }, { key: 'to', label: 'До (не включая)', type: 'date', required: true }, { key: 'floor_id', label: 'Этаж', options: floors.opts }]; const kpis: [
    string,
    string,
    boolean
][] = [['Загрузка, %', 'occupancy_percent', false], ['Номеро-ночи', 'room_nights', false], ['Доступные номеро-ночи', 'available_nights', false], ['Средняя длительность', 'average_stay', false], ['Отмены', 'cancellations', false], ['Выручка за номера', 'room_revenue', true], ['Задолженность', 'debt', true], ['ADR', 'adr', true], ['RevPAR', 'revpar', true]]; return <><h1>Панель управления и отчёты</h1><section className="card"><Form fields={fields} initial={filter} button="Показать отчёт" submit={async (f) => { setFilter(f); await fetchReport(f); }}/></section>{err && <p className="error">{err}</p>}{report && <><div className="kpis">{kpis.filter(([, k]) => k in report).map(([label, k, isMoney]) => <div key={k}><small>{label}</small><strong>{isMoney ? money(report[k]) : report[k]}</strong></div>)}</div><section className="card"><h2>Загрузка по дням</h2><div className="bars">{Object.entries(report.daily as Record<string, number>).map(([d, v]) => <div className="barrow" key={d}><span>{d}</span><div className="bartrack" aria-hidden="true"><div style={{ width: `${Math.min(100, v)}%` }}/></div><b>{v}</b></div>)}</div><h2>Статусы уборки</h2><p>{Object.entries(report.housekeeping).map(([k, v]) => `${tr(k)}: ${v}`).join(' · ') || 'Нет задач'}</p></section><div className="grid">{[['Заезды', 'arrivals'], ['Выезды', 'departures']].map(([n, k]) => <section className="card" key={k}><h2>{n}</h2><Table rows={report[k]} cols={[["Дата", r => r.date], ['Номер', r => r.room], ['Гость', r => r.guest], ['Статус', r => tr(r.status)]]}/></section>)}</div></>}{can(user, 'reports.export') && <section className="card"><h2>Экспорт отчёта</h2><div className="actions"><select value={format} onChange={e => setFormat(e.target.value)}><option value="csv">CSV</option><option value="xlsx">XLSX</option></select><button onClick={async () => { try {
    await api.post('reports/export', { ...filter, format });
    exp.reload();
}
catch (e) {
    setErr(errorText(e));
} }}>Создать файл</button><button className="secondary" onClick={exp.reload}>Обновить</button></div><Table rows={exp.rows} cols={[["Файл", r => r.format], ['Статус', r => tr(r.status)], ['Дата', r => r.created_at]]} action={r => r.status === 'completed' && <a className="button secondary" href={`${api.defaults.baseURL}/reports/exports/${r.id}/download`}>Скачать</a>}/></section>}</>; }
// Локальные SVG, без внешних библиотек.
const iconPaths: Record<string, string> = {
    hotel: 'M3 21h18M5 21V4h14v17M9 8h1m4 0h1M9 12h1m4 0h1M10 21v-5h4v5',
    profile: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
    rooms: 'M3 18v-9m18 9v-9M3 15h18M5 15V7h14v8M12 7v8M3 18v2m18-2v2',
    floors: 'M3 8l9-5 9 5-9 5-9-5Zm0 4l9 5 9-5M3 16l9 5 9-5',
    'room-types': 'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z',
    guests: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0m4-4a4 4 0 0 1 0 8m5 10v-2a4 4 0 0 0-3-3.9',
    bookings: 'M5 4h14v17H5zM9 4V2h6v2M8 9h8m-8 4h8m-8 4h5',
    calendar: 'M3 5h18v16H3zM3 10h18M8 3v4m8-4v4M8 14h2m4 0h2m-8 4h2',
    services: 'M3 18h18M5 15a7 7 0 0 1 14 0H5Zm7-8V4m-2 0h4M3 21h18',
    tasks: 'M9 3h6l1 2h3v16H5V5h3l1-2Zm-1 10 3 3 5-6',
    reports: 'M3 3v18h18M7 17v-5m5 5V8m5 9V4',
    users: 'M12 3 4 6v6c0 5 4 8 8 10 4-2 8-5 8-10V6l-8-3Zm-3 9 2 2 4-4',
    health: 'M3 12h4l3-7 4 14 3-7h4',
    logout: 'M10 17l5-5-5-5m5 5H3M13 3h8v18h-8'
};
function Icon({ name }: { name: string }) {
    return <svg className="ui-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false"><path d={iconPaths[name] ?? iconPaths.health}/></svg>;
}
function Footer() {
    return <footer className="site-footer"><div className="footer-brand"><Icon name="hotel"/><strong>Hotel Management System</strong></div><div><span>Адрес отеля</span><strong>—</strong></div><div><span>Телефон отеля</span><strong>—</strong></div></footer>;
}
const links: [
    string,
    string,
    string
][] = [['/profile', 'Профиль', 'profile.view'], ['/rooms', 'Номерной фонд', 'rooms.view'], ['/floors', 'Этажи', 'rooms.manage'], ['/room-types', 'Категории', 'rooms.manage'], ['/guests', 'Гости', 'guests.view'], ['/bookings', 'Бронирования', 'bookings.view'], ['/calendar', 'Календарь', 'rooms.view'], ['/services', 'Услуги', 'payments.view'], ['/tasks', 'Уборка и ТО', 'tasks.view'], ['/reports', 'Отчёты', 'reports.view'], ['/users', 'Пользователи', 'users.manage']];
function App() { const [user, setUser] = useState<User | null>(null); const [loading, setLoading] = useState(true); const [err, setErr] = useState(''); useEffect(() => { api.get('me').then(r => setUser(r.data.data)).catch(() => setUser(null)).finally(() => setLoading(false)); }, []); return <Auth.Provider value={{ user, loading, setUser }}><BrowserRouter><a className="skip-link" href="#main-content">К содержимому</a><header className="site-header"><div className="service-strip"><span>Информационная система гостиницы</span><span>100 номеров · KZT</span></div><div className="header-inner"><Link className="brand" to="/"><span className="brand-mark"><Icon name="hotel"/></span><span className="brand-name">Hotel <span>Management</span><small>System</small></span></Link><div className="header-user">{user ? <><div className="user-meta"><strong>{user.name}</strong><span>{user.roles.map(tr).join(', ')}</span></div><button className="secondary logout" onClick={async () => { try {
    await csrfClient.get('/sanctum/csrf-cookie');
    await api.post('logout');
    setUser(null);
}
catch (e) {
    setErr(errorText(e));
} }}><Icon name="logout"/>Выйти</button></> : <><Link className="button secondary" to="/login">Вход</Link><Link className="button" to="/register">Регистрация</Link></>}</div></div></header><div className={`layout${user ? '' : ' layout-public'}`}>{user && <aside className="sidebar"><nav aria-label="Основная навигация"><span className="nav-caption">Разделы системы</span>{links.filter(([, , p]) => can(user, p)).map(([path, label]) => <NavLink key={path} to={path}><Icon name={path.slice(1)}/><span>{label}</span></NavLink>)}<NavLink to="/" end><Icon name="health"/><span>Состояние системы</span></NavLink></nav></aside>}<main id="main-content" tabIndex={-1}>{err && <p className="error">{err}</p>}<Routes><Route path="/" element={<Health />}/><Route path="/login" element={<Login />}/><Route path="/register" element={<Login register/>}/><Route path="/profile" element={<Guard permission="profile.view"><Profile /></Guard>}/>{['rooms', 'floors', 'room-types', 'services'].map(k => <Route key={k} path={`/${k}`} element={<Guard permission={k === 'services' ? 'payments.view' : k === 'rooms' ? 'rooms.view' : 'rooms.manage'}><Catalog key={k} kind={k}/></Guard>}/>)}<Route path="/guests" element={<Guard permission="guests.view"><Guests /></Guard>}/><Route path="/bookings" element={<Guard permission="bookings.view"><Bookings /></Guard>}/><Route path="/bookings/:id" element={<Guard permission="bookings.view"><Invoice /></Guard>}/><Route path="/calendar" element={<Guard permission="rooms.view"><Calendar /></Guard>}/><Route path="/tasks" element={<Guard permission="tasks.view"><Tasks /></Guard>}/><Route path="/users" element={<Guard permission="users.manage"><Users /></Guard>}/><Route path="/reports" element={<Guard permission="reports.view"><Reports /></Guard>}/><Route path="*" element={<section className="card message-page"><div className="message-code" aria-hidden="true">404</div><h1>Страница не найдена</h1><Link className="button" to="/">На главную</Link></section>}/></Routes></main></div><Footer/></BrowserRouter></Auth.Provider>; }
createRoot(document.getElementById('root')!).render(<App />);
