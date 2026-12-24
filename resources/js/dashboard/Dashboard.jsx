import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table';
import { accountsQuery, activityQuery, dashboardQuery, payDeal, transactionsQuery } from './api';

const money = (minor, currency) => `${(Number(minor ?? 0) / 100).toLocaleString('ru-RU', { minimumFractionDigits: 2 })} ${currency}`;

const statusStyles = {
    paid: 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/20',
    confirmed: 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/20',
    processing: 'bg-amber-400/10 text-amber-300 ring-amber-400/20',
    pending: 'bg-sky-400/10 text-sky-300 ring-sky-400/20',
    unknown: 'bg-orange-400/10 text-orange-300 ring-orange-400/20',
    failed: 'bg-rose-400/10 text-rose-300 ring-rose-400/20',
};

function Status({ value }) {
    const status = String(value ?? 'unknown');
    return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ${statusStyles[status] ?? statusStyles.unknown}`}>{status}</span>;
}

function Table({ columns, data, empty = 'No records yet.' }) {
    const table = useReactTable({ data, columns, getCoreRowModel: getCoreRowModel() });

    if (data.length === 0) return <p className="px-5 py-8 text-sm text-slate-500">{empty}</p>;

    return <div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead className="border-b border-white/10 text-xs uppercase tracking-wider text-slate-500"><tr>{table.getHeaderGroups()[0].headers.map((header) => <th className="px-5 py-3 font-medium" key={header.id}>{flexRender(header.column.columnDef.header, header.getContext())}</th>)}</tr></thead><tbody className="divide-y divide-white/5">{table.getRowModel().rows.map((row) => <tr className="transition hover:bg-white/[0.025]" key={row.id}>{row.getVisibleCells().map((cell) => <td className="px-5 py-4 text-slate-300" key={cell.id}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</td>)}</tr>)}</tbody></table></div>;
}

function Panel({ eyebrow, title, children, className = '' }) {
    return <section className={`overflow-hidden rounded-2xl border border-white/10 bg-slate-900/70 shadow-2xl shadow-black/10 ${className}`}><div className="border-b border-white/10 px-5 py-4"><p className="text-[10px] font-bold uppercase tracking-[0.2em] text-cyan-400">{eyebrow}</p><h2 className="mt-1 text-lg font-semibold text-white">{title}</h2></div>{children}</section>;
}

export default function Dashboard() {
    const queryClient = useQueryClient();
    const dashboardResult = useQuery({ queryKey: ['dashboard'], queryFn: dashboardQuery, refetchInterval: 5000 });
    const accountsResult = useQuery({ queryKey: ['bank-accounts'], queryFn: accountsQuery, refetchInterval: 5000 });
    const transactionsResult = useQuery({ queryKey: ['bank-transactions'], queryFn: transactionsQuery, refetchInterval: 5000 });
    const activityResult = useQuery({ queryKey: ['activity'], queryFn: activityQuery, refetchInterval: 5000 });
    const mutation = useMutation({ mutationFn: payDeal, onSuccess: () => queryClient.invalidateQueries() });

    if (dashboardResult.isLoading) return <main className="grid min-h-screen place-items-center bg-[#07111f] text-slate-300">Loading payment console…</main>;
    if (dashboardResult.isError) return <main className="grid min-h-screen place-items-center bg-[#07111f] p-6 text-rose-300">Dashboard unavailable: {dashboardResult.error.message}</main>;

    const dashboard = dashboardResult.data?.data ?? dashboardResult.data ?? {};
    const deals = dashboard.deals ?? [];
    const accounts = accountsResult.data?.data ?? [];
    const transactions = transactionsResult.data?.data ?? [];
    const activity = activityResult.data?.data ?? [];
    const stats = {
        balance_rub_kopeks: dashboard.balance_rub_kopeks,
        deals_count: deals.length,
        confirmed_count: activity.filter((item) => item.status === 'confirmed').length,
        unknown_count: activity.filter((item) => item.status === 'unknown').length,
    };
    const columns = [
        { accessorKey: 'id', header: 'Deal' },
        { accessorKey: 'exporter', header: 'Exporter', cell: ({ getValue }) => getValue()?.name ?? getValue() ?? '—' },
        { accessorKey: 'amount_rub_kopeks', header: 'Amount', cell: ({ getValue }) => money(getValue(), '₽') },
        { accessorKey: 'status', header: 'Status', cell: ({ getValue }) => <Status value={getValue()} /> },
        { id: 'action', header: '', cell: ({ row }) => <button disabled={mutation.isPending || row.original.status !== 'pending'} onClick={() => mutation.mutate(row.original.id)} className="rounded-lg bg-cyan-400 px-3 py-2 text-xs font-bold text-slate-950 transition hover:bg-cyan-300 disabled:cursor-not-allowed disabled:opacity-40">{mutation.isPending ? 'Sending…' : 'Pay exporter'}</button> },
    ];
    const transactionColumns = [
        { accessorKey: 'account', header: 'Account' },
        { accessorKey: 'amount_cny_fen', header: 'Amount', cell: ({ getValue }) => money(getValue(), '¥') },
        { accessorKey: 'status', header: 'Status', cell: ({ getValue }) => <Status value={getValue()} /> },
    ];
    const activityColumns = [
        { accessorKey: 'event', header: 'Event' },
        { accessorKey: 'payment_id', header: 'Payment' },
        { accessorKey: 'status', header: 'Result', cell: ({ getValue }) => <Status value={getValue()} /> },
        { accessorKey: 'created_at', header: 'When', cell: ({ getValue }) => getValue() ? new Date(getValue()).toLocaleString('ru-RU') : '—' },
    ];

    return <main className="min-h-screen bg-[#07111f] text-slate-100"><div className="mx-auto max-w-7xl px-5 py-8 lg:px-8"><header className="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"><div><p className="mb-3 text-xs font-bold uppercase tracking-[0.3em] text-cyan-400">Importer payments / public demo</p><h1 className="text-4xl font-semibold tracking-tight text-white">Payment control room</h1><p className="mt-2 max-w-xl text-slate-400">A transparent view of atomic debits, idempotent bank transfers, and reconciliation states.</p></div><div className="rounded-xl border border-emerald-400/20 bg-emerald-400/5 px-4 py-3 text-right"><p className="text-xs text-slate-500">Environment</p><p className="mt-1 font-mono text-sm text-emerald-300">FAKE BANK · LIVE</p></div></header><div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">{[['Available balance', money(stats.balance_rub_kopeks, '₽'), 'Importer wallet'], ['Deals', stats.deals_count ?? deals.length, 'Tracked shipments'], ['Confirmed', stats.confirmed_count ?? '—', 'Settled payments'], ['Needs review', stats.unknown_count ?? '—', 'Unknown outcomes']].map(([label, value, hint]) => <div className="rounded-2xl border border-white/10 bg-slate-900/70 p-5" key={label}><p className="text-sm text-slate-500">{label}</p><p className="mt-3 text-2xl font-semibold tracking-tight text-white">{value}</p><p className="mt-1 text-xs text-slate-500">{hint}</p></div>)}</div><div className="grid gap-6 xl:grid-cols-[1.55fr_1fr]"><Panel eyebrow="01 / settlement queue" title="Deals ready to pay"><Table columns={columns} data={deals} empty="No deals available." />{mutation.isError && <p className="border-t border-rose-400/20 px-5 py-3 text-sm text-rose-300">{mutation.error.message}</p>}</Panel><Panel eyebrow="02 / fake bank" title="Accounts"><div className="grid gap-3 p-5">{accounts.length ? accounts.map((account) => <div className="flex items-center justify-between rounded-xl border border-white/10 bg-white/[0.03] p-4" key={account.id ?? account.account}><div><p className="font-medium text-white">{account.name ?? account.account}</p><p className="mt-1 font-mono text-xs text-slate-500">{account.account}</p></div><p className="font-semibold text-cyan-300">{money(account.balance_cny_fen, '¥')}</p></div>) : <p className="text-sm text-slate-500">No bank accounts yet.</p>}</div></Panel></div><div className="mt-6 grid gap-6 xl:grid-cols-2"><Panel eyebrow="03 / external ledger" title="Bank transactions"><Table columns={transactionColumns} data={transactions} empty="No transfers yet." /></Panel><Panel eyebrow="04 / observability" title="Debit attempts"><Table columns={activityColumns} data={activity} empty="No attempts recorded yet." /></Panel></div><footer className="mt-8 flex flex-col gap-2 border-t border-white/10 pt-5 text-xs text-slate-600 sm:flex-row sm:justify-between"><span>Atomic balance update · after-commit job · idempotency key</span><span>Laravel + React + TanStack</span></footer></div></main>;
}
