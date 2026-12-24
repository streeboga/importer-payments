import { useState } from 'react';

export default function TopUpForm({ account, onSubmit, busy }) {
    const [amount, setAmount] = useState('');
    return <form className="grid gap-3" onSubmit={(event) => { event.preventDefault(); onSubmit(amount); }}>
        <p className="text-sm text-slate-500">Пополнение счёта {account.account}</p>
        <input className="rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none focus:bg-emerald-50" type="number" min="1" placeholder="Сумма в fen" value={amount} onChange={(event) => setAmount(event.target.value)} required />
        <button className="rounded-2xl bg-emerald-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-200 transition hover:bg-emerald-600 disabled:opacity-50" disabled={busy}>Пополнить счёт</button>
    </form>;
}
