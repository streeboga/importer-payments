export default function Sidebar({ item, onClose, children }) {
    if (!item) return null;

    return <>
        <button aria-label="Закрыть панель" className="fixed inset-0 z-30 bg-slate-900/10 backdrop-blur-[2px]" onClick={onClose} />
        <aside className="fixed inset-x-0 bottom-0 z-40 max-h-[82vh] overflow-y-auto rounded-t-[2rem] bg-white p-6 shadow-[0_-18px_60px_rgba(73,63,48,0.18)] sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-[27rem] sm:rounded-none sm:rounded-l-[2rem] sm:p-8">
            <div className="mb-7 flex items-start justify-between gap-4">
                <div><p className="text-[11px] font-bold uppercase tracking-[0.2em] text-violet-500">Детали объекта</p><h2 className="mt-2 text-2xl font-semibold text-slate-800">{item.title}</h2></div>
                <button aria-label="Закрыть" className="grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-slate-500 transition hover:bg-slate-200" onClick={onClose}>×</button>
            </div>
            {children}
        </aside>
    </>;
}

export function DetailList({ entries }) {
    return <dl className="grid gap-3">{entries.map(([label, value]) => <div className="rounded-2xl bg-slate-50 px-4 py-3" key={label}><dt className="text-xs text-slate-400">{label}</dt><dd className="mt-1 break-all text-sm font-medium text-slate-700">{value ?? '—'}</dd></div>)}</dl>;
}
