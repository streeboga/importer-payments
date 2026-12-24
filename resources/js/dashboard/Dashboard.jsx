import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table';
import { useState } from 'react';
import { accountsQuery, activityQuery, createDeal, dashboardQuery, payDeal, topUpAccount, transactionsQuery } from './api';
import DealForm from './components/DealForm';
import Sidebar, { DetailList } from './components/Sidebar';
import TopUpForm from './components/TopUpForm';

const money = (minor, currency) => `${(Number(minor ?? 0) / 100).toLocaleString('ru-RU', { minimumFractionDigits: 2 })} ${currency}`;

const statusStyles = {
    paid: 'bg-emerald-100 text-emerald-700',
    confirmed: 'bg-emerald-100 text-emerald-700',
    processing: 'bg-amber-100 text-amber-700',
    pending: 'bg-sky-100 text-sky-700',
    unknown: 'bg-orange-100 text-orange-700',
    failed: 'bg-rose-100 text-rose-700',
};

function Status({ value }) {
    const status = String(value ?? 'unknown');
    return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusStyles[status] ?? statusStyles.unknown}`}>{status}</span>;
}

function Table({ columns, data, empty = 'Нет записей.', onRowClick }) {
    const table = useReactTable({ data, columns, getCoreRowModel: getCoreRowModel() });

    if (data.length === 0) return <p className="px-5 py-8 text-sm text-slate-400">{empty}</p>;

    return <div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead className="bg-slate-50/80 text-xs uppercase tracking-wider text-slate-400"><tr>{table.getHeaderGroups()[0].headers.map((header) => <th className="px-5 py-3 font-medium" key={header.id}>{flexRender(header.column.columnDef.header, header.getContext())}</th>)}</tr></thead><tbody className="divide-y divide-slate-100">{table.getRowModel().rows.map((row) => <tr className={`cursor-pointer transition hover:bg-violet-50/50 ${onRowClick ? 'hover:shadow-sm' : ''}`} key={row.id} onClick={() => onRowClick?.(row.original)}>{row.getVisibleCells().map((cell) => <td className="px-5 py-4 text-slate-600" key={cell.id}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</td>)}</tr>)}</tbody></table></div>;
}

function Panel({ eyebrow, title, children, className = '', pastel = 'bg-white' }) {
    return <section className={`overflow-hidden rounded-3xl ${pastel} shadow-[0_8px_30px_rgba(99,102,241,0.06)] ${className}`}><div className="px-5 py-4"><p className="text-[10px] font-bold uppercase tracking-[0.2em] text-violet-500">{eyebrow}</p><h2 className="mt-1 text-lg font-semibold text-slate-800">{title}</h2></div>{children}</section>;
}

const pastelCycle = ['bg-white', 'bg-violet-50/60', 'bg-sky-50/60', 'bg-emerald-50/60', 'bg-amber-50/60', 'bg-rose-50/60'];

export default function Dashboard() {
    const queryClient = useQueryClient();
    const [sidebar, setSidebar] = useState(null);
    const [showCreateDeal, setShowCreateDeal] = useState(false);

    const dashboardResult = useQuery({ queryKey: ['dashboard'], queryFn: dashboardQuery, refetchInterval: 5000 });
    const accountsResult = useQuery({ queryKey: ['bank-accounts'], queryFn: accountsQuery, refetchInterval: 5000 });
    const transactionsResult = useQuery({ queryKey: ['bank-transactions'], queryFn: transactionsQuery, refetchInterval: 5000 });
    const activityResult = useQuery({ queryKey: ['activity'], queryFn: activityQuery, refetchInterval: 5000 });

    const payMutation = useMutation({ mutationFn: payDeal, onSuccess: () => queryClient.invalidateQueries() });
    const dealMutation = useMutation({ mutationFn: createDeal, onSuccess: () => { queryClient.invalidateQueries(); setShowCreateDeal(false); } });
    const topUpMutation = useMutation({ mutationFn: ({ id, amount }) => topUpAccount(id, amount), onSuccess: () => { queryClient.invalidateQueries(); setSidebar(null); } });

    const isLoading = dashboardResult.isLoading;
    const isError = dashboardResult.isError;

    if (isLoading) return <main className="grid min-h-screen place-items-center bg-[#f7f7f4] text-slate-400">Загрузка консоли…</main>;
    if (isError) return <main className="grid min-h-screen place-items-center bg-[#f7f7f4] p-6 text-rose-500">Dashboard недоступен: {dashboardResult.error.message}</main>;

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

    const openDeal = (deal) => setSidebar({ type: 'deal', title: `Сделка #${deal.id}`, data: deal });
    const openAccount = (account) => setSidebar({ type: 'account', title: account.name ?? account.account, data: account });
    const openTransaction = (tx) => setSidebar({ type: 'transaction', title: `Транзакция #${tx.id}`, data: tx });
    const openActivity = (item) => setSidebar({ type: 'activity', title: `Попытка #${item.payment_id ?? '—'}`, data: item });

    const dealColumns = [
        { accessorKey: 'id', header: 'ID' },
        { accessorKey: 'exporter', header: 'Поставщик', cell: ({ getValue }) => getValue()?.name ?? getValue() ?? '—' },
        { accessorKey: 'amount_rub_kopeks', header: 'Сумма', cell: ({ getValue }) => money(getValue(), '₽') },
        { accessorKey: 'status', header: 'Статус', cell: ({ getValue }) => <Status value={getValue()} /> },
        { id: 'action', header: '', cell: ({ row }) => <button disabled={payMutation.isPending || row.original.status !== 'pending'} onClick={(e) => { e.stopPropagation(); payMutation.mutate(row.original.id); }} className="rounded-xl bg-violet-500 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-violet-600 disabled:cursor-not-allowed disabled:opacity-40">{payMutation.isPending ? '…' : 'Оплатить'}</button> },
    ];
    const transactionColumns = [
        { accessorKey: 'account', header: 'Счёт' },
        { accessorKey: 'amount_cny_fen', header: 'Сумма', cell: ({ getValue }) => money(getValue(), '¥') },
        { accessorKey: 'status', header: 'Статус', cell: ({ getValue }) => <Status value={getValue()} /> },
    ];
    const activityColumns = [
        { accessorKey: 'payment_id', header: 'Платёж' },
        { accessorKey: 'deal_id', header: 'Сделка' },
        { accessorKey: 'status', header: 'Результат', cell: ({ getValue }) => <Status value={getValue()} /> },
        { accessorKey: 'created_at', header: 'Время', cell: ({ getValue }) => getValue() ? new Date(getValue()).toLocaleString('ru-RU') : '—' },
    ];

    const sidebarContent = () => {
        if (!sidebar) return null;
        const { type, data } = sidebar;

        if (type === 'deal') return <>
            <DetailList entries={[
                ['ID', data.id],
                ['Поставщик', data.exporter?.name],
                ['Счёт', data.exporter?.bank_account],
                ['Сумма CNY', money(data.amount_cny_fen, '¥')],
                ['Сумма RUB', money(data.amount_rub_kopeks, '₽')],
                ['Статус', <Status key="s" value={data.status} />],
                ['Payment ID', data.payment_id],
            ]} />
            {data.status === 'pending' && <button onClick={() => payMutation.mutate(data.id)} disabled={payMutation.isPending} className="mt-4 w-full rounded-2xl bg-violet-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-violet-200 transition hover:bg-violet-600 disabled:opacity-50">{payMutation.isPending ? 'Отправка…' : 'Оплатить поставщику'}</button>}
        </>;

        if (type === 'account') return <>
            <DetailList entries={[
                ['Название', data.name],
                ['Номер счёта', data.account],
                ['Баланс CNY', money(data.balance_cny_fen, '¥')],
            ]} />
            <div className="mt-6"><TopUpForm account={data} onSubmit={(amount) => topUpMutation.mutate({ id: data.id, amount: Number(amount) })} busy={topUpMutation.isPending} /></div>
        </>;

        if (type === 'transaction') return <DetailList entries={[
            ['ID', data.id],
            ['Счёт', data.account],
            ['Сумма', money(data.amount_cny_fen, '¥')],
            ['Статус', <Status key="s" value={data.status} />],
            ['Ключ идемпотентности', data.idempotency_key],
            ['Дата', data.created_at ? new Date(data.created_at).toLocaleString('ru-RU') : '—'],
        ]} />;

        if (type === 'activity') return <DetailList entries={[
            ['Payment ID', data.payment_id],
            ['Deal ID', data.deal_id],
            ['Статус', <Status key="s" value={data.status} />],
            ['Сумма RUB', money(data.amount_rub_kopeks, '₽')],
            ['Сумма CNY', money(data.amount_cny_fen, '¥')],
            ['Ошибка', data.error_code],
            ['Время', data.created_at ? new Date(data.created_at).toLocaleString('ru-RU') : '—'],
        ]} />;

        return null;
    };

    return <main className="min-h-screen bg-[#f7f7f4] text-slate-800">
        <div className="mx-auto max-w-7xl px-5 py-8 lg:px-8">
            <header className="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p className="mb-3 text-xs font-bold uppercase tracking-[0.3em] text-violet-500">Importer payments / public demo</p>
                    <h1 className="text-4xl font-semibold tracking-tight text-slate-800">Панель управления платежами</h1>
                    <p className="mt-2 max-w-xl text-slate-400">Атомарные списания, идемпотентные банковские переводы и статусы сверки.</p>
                </div>
                <div className="flex gap-3">
                    <button onClick={() => setShowCreateDeal(!showCreateDeal)} className="rounded-2xl bg-violet-500 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-violet-200 transition hover:bg-violet-600">+ Сделка</button>
                    <div className="rounded-2xl bg-emerald-50 px-4 py-3 text-right">
                        <p className="text-xs text-slate-400">Окружение</p>
                        <p className="mt-1 font-mono text-sm text-emerald-600">FAKE BANK · LIVE</p>
                    </div>
                </div>
            </header>

            {showCreateDeal && <div className="mb-6 rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(99,102,241,0.06)]"><h3 className="mb-4 text-sm font-semibold text-slate-700">Новая сделка</h3><DealForm importers={dashboard.importers ?? []} exporters={dashboard.exporters ?? []} onSubmit={(form) => dealMutation.mutate(form)} busy={dealMutation.isPending} />{dealMutation.isError && <p className="mt-3 text-sm text-rose-500">{dealMutation.error.message}</p>}</div>}

            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {[['Доступный баланс', money(stats.balance_rub_kopeks, '₽'), 'Кошелёк импортёра', 'bg-violet-50'], ['Сделки', stats.deals_count, 'Отслеживаемые поставки', 'bg-sky-50'], ['Подтверждено', stats.confirmed_count, 'Завершённые платежи', 'bg-emerald-50'], ['Требуют проверки', stats.unknown_count, 'Неизвестный результат', 'bg-amber-50']].map(([label, value, hint, bg]) => <div className={`rounded-3xl ${bg} p-5`} key={label}><p className="text-sm text-slate-400">{label}</p><p className="mt-3 text-2xl font-semibold tracking-tight text-slate-800">{value}</p><p className="mt-1 text-xs text-slate-400">{hint}</p></div>)}
            </div>

            <div className="grid gap-6 xl:grid-cols-[1.55fr_1fr]">
                <Panel eyebrow="01 / очередь расчётов" title="Сделки к оплате" pastel="bg-white">
                    <Table columns={dealColumns} data={deals} empty="Нет сделок." onRowClick={openDeal} />
                    {payMutation.isError && <p className="px-5 py-3 text-sm text-rose-500">{payMutation.error.message}</p>}
                </Panel>
                <Panel eyebrow="02 / fake bank" title="Банковские счета" pastel="bg-violet-50/60">
                    <div className="grid gap-3 p-5">
                        {accounts.length ? accounts.map((account, i) => <button key={account.id ?? account.account} onClick={() => openAccount(account)} className={`flex items-center justify-between rounded-2xl ${pastelCycle[i % pastelCycle.length]} p-4 text-left transition hover:shadow-md`}><div><p className="font-medium text-slate-800">{account.name ?? account.account}</p><p className="mt-1 font-mono text-xs text-slate-400">{account.account}</p></div><p className="font-semibold text-emerald-600">{money(account.balance_cny_fen, '¥')}</p></button>) : <p className="text-sm text-slate-400">Нет счетов.</p>}
                    </div>
                </Panel>
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                <Panel eyebrow="03 / внешний реестр" title="Банковские транзакции" pastel="bg-sky-50/60">
                    <Table columns={transactionColumns} data={transactions} empty="Нет переводов." onRowClick={openTransaction} />
                </Panel>
                <Panel eyebrow="04 / наблюдаемость" title="Попытки списания" pastel="bg-emerald-50/60">
                    <Table columns={activityColumns} data={activity} empty="Нет попыток." onRowClick={openActivity} />
                </Panel>
            </div>

            <footer className="mt-8 flex flex-col gap-2 pt-5 text-xs text-slate-400 sm:flex-row sm:justify-between">
                <span>Атомарное обновление баланса · job после commit · ключ идемпотентности</span>
                <span>Laravel + React + TanStack</span>
            </footer>
        </div>

        <Sidebar item={sidebar} onClose={() => setSidebar(null)}>{sidebarContent()}</Sidebar>
    </main>;
}
