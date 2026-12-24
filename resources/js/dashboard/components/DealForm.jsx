import { useState } from 'react';

export default function DealForm({ importers = [], exporters = [], onSubmit, busy }) {
    const [form, setForm] = useState({ importer_id: importers[0]?.id ?? '', exporter_id: exporters[0]?.id ?? '', amount_rub: '', amount_cny: '' });
    const update = (event) => setForm({ ...form, [event.target.name]: event.target.value });

    const submit = (event) => {
        event.preventDefault();
        onSubmit({
            importer_id: Number(form.importer_id),
            exporter_id: Number(form.exporter_id),
            amount_rub_kopeks: Math.round(Number(form.amount_rub) * 100),
            amount_cny_fen: Math.round(Number(form.amount_cny) * 100),
        });
    };

    const inputCls = 'w-full rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-800 outline-none transition focus:bg-slate-50';
    const labelCls = 'block text-xs font-medium text-slate-500 mb-1';

    return <form className="grid gap-4" onSubmit={submit}>
        <div>
            <label className={labelCls} htmlFor="importer">Импортёр</label>
            <select className={inputCls} id="importer" name="importer_id" value={form.importer_id} onChange={update} required>
                {importers.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
            </select>
        </div>
        <div>
            <label className={labelCls} htmlFor="exporter">Поставщик</label>
            <select className={inputCls} id="exporter" name="exporter_id" value={form.exporter_id} onChange={update} required>
                {exporters.map((item) => <option key={item.id} value={item.id}>{item.name} — {item.bank_account}</option>)}
            </select>
        </div>
        <div className="grid grid-cols-2 gap-3">
            <div>
                <label className={labelCls} htmlFor="amount_rub">Сумма, ₽</label>
                <input className={inputCls} id="amount_rub" name="amount_rub" type="number" min="0.01" step="0.01" placeholder="0.00" value={form.amount_rub} onChange={update} required />
            </div>
            <div>
                <label className={labelCls} htmlFor="amount_cny">Сумма, ¥</label>
                <input className={inputCls} id="amount_cny" name="amount_cny" type="number" min="0.01" step="0.01" placeholder="0.00" value={form.amount_cny} onChange={update} required />
            </div>
        </div>
        <button type="submit" className="w-full rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-40" disabled={busy}>{busy ? 'Создание…' : 'Создать сделку'}</button>
    </form>;
}
