import { useState } from 'react';

const number = (value, digits = 2) => Number(value ?? 0).toLocaleString('ru-RU', { minimumFractionDigits: digits, maximumFractionDigits: digits });
const rubKopeksFromFen = (fen, rateKopecks) => Math.floor((fen * rateKopecks + 50) / 100);

export default function DealForm({ importers = [], exporters = [], rateKopecks = 1150, onSubmit, busy }) {
    const [form, setForm] = useState({ importer_id: importers[0]?.id ?? '', exporter_id: exporters[0]?.id ?? '', amount_cny: '', amount_rub: '' });
    const update = (event) => setForm({ ...form, [event.target.name]: event.target.value });

    const onCnyChange = (event) => {
        const amountCny = event.target.value;
        const fen = Math.round(Number(amountCny || 0) * 100);
        setForm({ ...form, amount_cny: amountCny, amount_rub: amountCny === '' ? '' : (rubKopeksFromFen(fen, rateKopecks) / 100).toFixed(2) });
    };

    const onRubChange = (event) => {
        const amountRub = event.target.value;
        const fen = Math.round(Number(amountRub || 0) * 100 * 100 / rateKopecks);
        setForm({ ...form, amount_rub: amountRub, amount_cny: amountRub === '' ? '' : (fen / 100).toFixed(2) });
    };

    const cnyFen = Math.round(Number(form.amount_cny || 0) * 100);
    const rubKopeks = rubKopeksFromFen(cnyFen, rateKopecks);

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
        <div className="grid grid-cols-2 gap-3">
            <div>
                <label className={labelCls} htmlFor="amount_cny">Сумма, ¥</label>
                <input className={inputCls} id="amount_cny" name="amount_cny" type="number" min="0.01" step="0.01" placeholder="0.00" value={form.amount_cny} onChange={onCnyChange} required />
            </div>
            <div>
                <label className={labelCls} htmlFor="amount_rub">К списанию, ₽</label>
                <input className={inputCls} id="amount_rub" name="amount_rub" type="number" min="0.01" step="0.01" placeholder="0.00" value={form.amount_rub} onChange={onRubChange} required />
            </div>
        </div>
        <p className="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
            Спишется с импортёра: <span className="font-semibold text-slate-800">{number(rubKopeks / 100)} ₽</span>
            <span className="text-slate-400"> · зачислим поставщику {number(cnyFen / 100)} ¥ · курс {number(rateKopecks / 100)} ₽/¥</span>
        </p>
        <button type="submit" className="w-full rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-40" disabled={busy}>{busy ? 'Создание…' : 'Создать сделку'}</button>
    </form>;
}
