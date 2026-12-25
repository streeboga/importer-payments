import { useEffect, useState } from 'react';

export default function RateForm({ rateKopecks = 1150, onSubmit, busy }) {
    const [value, setValue] = useState((rateKopecks / 100).toFixed(2));
    useEffect(() => setValue((rateKopecks / 100).toFixed(2)), [rateKopecks]);

    return <form className="flex items-end gap-2 rounded-lg bg-slate-100 px-4 py-2.5" onSubmit={(event) => {
        event.preventDefault();
        onSubmit(Math.round(Number(value) * 100));
    }}>
        <div>
            <label className="block text-xs text-slate-400" htmlFor="rate">Курс, ₽ за 1 ¥</label>
            <input className="mt-1 w-24 rounded-md bg-white px-2 py-1 font-mono text-sm text-slate-700 outline-none" id="rate" type="number" min="1" max="100000" step="0.01" value={value} onChange={(event) => setValue(event.target.value)} required />
        </div>
        <button className="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700 disabled:opacity-40" disabled={busy} type="submit">{busy ? '…' : 'Сохранить'}</button>
    </form>;
}
