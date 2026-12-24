import { useState } from 'react';

const number = (value, digits = 2) => Number(value ?? 0).toLocaleString('ru-RU', { minimumFractionDigits: digits, maximumFractionDigits: digits });

export default function DealForm({ importers = [], exporters = [], rateKopecks = 1150, onSubmit, busy }) {
    const [form, setForm] = useState({ importer_id: importers[0]?.id ?? '', exporter_id: exporters[0]?.id ?? '', amount_cny: '' });
    const update = (event) => setForm({ ...form, [event.target.name]: event.target.value });

    const cnyFen = Math.round(Number(form.amount_cny || 0) * 100);
    const rubKopeks = Math.floor((cnyFen * rateKopecks + 50) / 100);

    const submit = (event) => {
        event.preventDefault();
        onSubmit({
            importer_id: Number(form.importer_id),
            exporter_id: Number(form.exporter_id),
            amount_cny_fen: cnyFen,
        });
    };

    const inputCls = 'w-full rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-800 outline-none transition focus:bg-slate-50';
    const labelCls = 'block text-xs font-medium text-slate-500 mb-1';

    return <form className="grid gap-4" onSubmit={submit}>
        <div>
            <label className={labelCls} htmlFor="importer">Импортёр</label>
            <select className={inputCls} id="importer" name="importer_id" value={form.importer_id} onChange={update} required>
                {importers.map((item) => <option key={item.id} value={item.id}>{item.name} — баланс {number(item.balance_rub_kopeks)} ₽</option>)}
            </select>
        </div>
        <div>
            <label className={labelCls} htmlFor="exporter">Поставщик</label>
            <select className={inputCls} id="exporter" name="exporter_id" value={form.exporter_id} onChange={update} required>
                {exporters.map((item) => <option key={item.id} value={item.id}>{item.name} — {item.bank_account} · {number(item.balance_cny_fen)} ¥</option>)}
            </select>
        </div>
        <div>
            <label className={labelCls} htmlFor="amount_cny">Сумма, ¥</label>
            <input className={inputCls} id="amount_cny" name="amount_cny" type="number" min="0.01" step="0.01" placeholder="0.00" value={form.amount_cny} onChange={update} required />
        </div>
        <p className="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
            К списанию с импортёра: <span className="font-semibold text-slate-800">{number(rubKopeks / 100)} ₽</span>
            <span className="text-slate-400"> · курс {number(rateKopecks / 100)} ₽/¥</span>
        </p>
        <button type="submit" className="w-full rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-40" disabled={busy}>{busy ? 'Создание…' : 'Создать сделку'}</button>
    </form>;
}
