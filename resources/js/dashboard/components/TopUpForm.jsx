import { useState } from 'react';

export default function TopUpForm({ account, onSubmit, busy }) {
    const [amount, setAmount] = useState('');
    return <form className="grid gap-3" onSubmit={(event) => { event.preventDefault(); onSubmit(Math.round(Number(amount) * 100)); }}>
        <div>
            <label className="block text-xs font-medium text-slate-500 mb-1" htmlFor="topup-amount">Сумма пополнения, ¥</label>
            <input className="w-full rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-800 outline-none transition focus:bg-slate-50" id="topup-amount" type="number" min="0.01" step="0.01" placeholder="0.00" value={amount} onChange={(event) => setAmount(event.target.value)} required />
        </div>
        <button type="submit" className="w-full rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-40" disabled={busy}>{busy ? 'Пополнение…' : 'Пополнить счёт'}</button>
    </form>;
}
