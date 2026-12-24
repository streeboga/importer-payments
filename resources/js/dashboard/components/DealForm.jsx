import { useState } from 'react';

export default function DealForm({ importers = [], exporters = [], onSubmit, busy }) {
    const [form, setForm] = useState({ importer_id: importers[0]?.id ?? '', exporter_id: exporters[0]?.id ?? '', amount_cny_fen: '', amount_rub_kopeks: '' });
    const update = (event) => setForm({ ...form, [event.target.name]: event.target.value });

    return <form className="grid gap-3" onSubmit={(event) => { event.preventDefault(); onSubmit(form); }}>
        <select className="rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none focus:bg-violet-50" name="importer_id" value={form.importer_id} onChange={update} required><option value="">Импортёр</option>{importers.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>
        <select className="rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none focus:bg-violet-50" name="exporter_id" value={form.exporter_id} onChange={update} required><option value="">Поставщик</option>{exporters.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select>
        <input className="rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none focus:bg-violet-50" name="amount_cny_fen" type="number" min="1" placeholder="Сумма в fen" value={form.amount_cny_fen} onChange={update} required />
        <input className="rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none focus:bg-violet-50" name="amount_rub_kopeks" type="number" min="1" placeholder="Сумма в копейках" value={form.amount_rub_kopeks} onChange={update} required />
        <button className="rounded-2xl bg-violet-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-violet-200 transition hover:bg-violet-600 disabled:opacity-50" disabled={busy}>Создать сделку</button>
    </form>;
}
