import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table';
import { useEffect, useState } from 'react';
import { accountsQuery, activityQuery, createDeal, dashboardQuery, payDeal, topUpAccount, transactionsQuery, updateExchangeRate, updateFakeBank } from './api';
import DealForm from './components/DealForm';
import RateForm from './components/RateForm';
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

    return <div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead className="bg-slate-50/80 text-xs uppercase tracking-wider text-slate-400"><tr>{table.getHeaderGroups()[0].headers.map((header) => <th className="px-5 py-3 font-medium" key={header.id}>{flexRender(header.column.columnDef.header, header.getContext())}</th>)}</tr></thead><tbody>{table.getRowModel().rows.map((row) => <tr className={`cursor-pointer transition hover:bg-slate-50 ${onRowClick ? 'hover:shadow-sm' : ''}`} key={row.id} onClick={() => onRowClick?.(row.original)}>{row.getVisibleCells().map((cell) => <td className="px-5 py-4 text-slate-600" key={cell.id}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</td>)}</tr>)}</tbody></table></div>;
}

function Panel({ eyebrow, title, children, className = '', pastel = 'bg-white' }) {
    return <section className={`overflow-hidden rounded-xl ${pastel} shadow-sm ${className}`}><div className="px-5 py-4"><p className="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">{eyebrow}</p><h2 className="mt-1 text-lg font-semibold text-slate-800">{title}</h2></div>{children}</section>;
}



export default function Dashboard() {
    const queryClient = useQueryClient();
    const [sidebar, setSidebar] = useState(null);
    const [showCreateDeal, setShowCreateDeal] = useState(false);
    const [toast, setToast] = useState(null);

    useEffect(() => {
        if (!toast) return undefined;
        const timer = setTimeout(() => setToast(null), 5000);
        return () => clearTimeout(timer);
    }, [toast]);

    const dashboardResult = useQuery({ queryKey: ['dashboard'], queryFn: dashboardQuery, refetchInterval: 5000 });
    const accountsResult = useQuery({ queryKey: ['bank-accounts'], queryFn: accountsQuery, refetchInterval: 5000 });
    const transactionsResult = useQuery({ queryKey: ['bank-transactions'], queryFn: transactionsQuery, refetchInterval: 5000 });
    const activityResult = useQuery({ queryKey: ['activity'], queryFn: activityQuery, refetchInterval: 5000 });

    const onError = (error) => setToast(error.message);
    const payMutation = useMutation({ mutationFn: payDeal, onSuccess: () => queryClient.invalidateQueries(), onError });
    const dealMutation = useMutation({ mutationFn: createDeal, onSuccess: () => { queryClient.invalidateQueries(); setShowCreateDeal(false); }, onError });
    const topUpMutation = useMutation({ mutationFn: ({ id, amount }) => topUpAccount(id, amount), onSuccess: () => { queryClient.invalidateQueries(); setSidebar(null); }, onError });
    const rateMutation = useMutation({ mutationFn: updateExchangeRate, onSuccess: () => queryClient.invalidateQueries(), onError });
    const bankMutation = useMutation({ mutationFn: updateFakeBank, onSuccess: () => queryClient.invalidateQueries(), onError });

    const isLoading = dashboardResult.isLoading;
    const isError = dashboardResult.isError;

    if (isLoading) return <main className="grid min-h-screen place-items-center bg-[#f7f7f4] text-slate-400">Загрузка консоли…</main>;
    if (isError) return <main className="grid min-h-screen place-items-center bg-[#f7f7f4] p-6 text-rose-500">Dashboard недоступен: {dashboardResult.error.message}</main>;

    const dashboard = dashboardResult.data?.data ?? dashboardResult.data ?? {};
    const deals = dashboard.deals ?? [];
    const accounts = accountsResult.data?.data ?? [];
    const transactions = transactionsResult.data?.data ?? [];
    const activity = activityResult.data?.data ?? [];
    const bankEnabled = dashboard.fake_bank_enabled ?? true;
    const stats = {
        balance_rub_kopeks: dashboard.balance_rub_kopeks,
        deals_count: deals.length,
        confirmed_count: activity.filter((item) => item.status === 'confirmed').length,
        unknown_count: activity.filter((item) => item.status === 'unknown').length,
    };

    const openDeal = (deal) => setSidebar({ type: 'deal', title: `Сделка #${deal.id}`, data: deal });
    const openAccount = (account) => setSidebar({ type: 'account', title: account.name ?? account.account, data: account });
    const openTransaction = (tx) => setSidebar({ type: 'transaction', title: `Транзакция #${tx.id}`, data: tx });
    const openActivity = (item) => setSidebar({ type: 'activity', title: `Попытка #${item.id ?? '—'}`, data: item });

    const dealColumns = [
        { accessorKey: 'id', header: 'ID' },
        { accessorKey: 'exporter', header: 'Поставщик', cell: ({ getValue }) => getValue() ? <div><p>{getValue().name}</p><p className="mt-0.5 font-mono text-xs text-slate-400">{getValue().bank_account}</p></div> : '—' },
        { accessorKey: 'amount_rub_kopeks', header: 'Сумма', cell: ({ row }) => <div><p>{money(row.original.amount_rub_kopeks, '₽')}</p><p className="mt-0.5 text-xs text-slate-400">{money(row.original.amount_cny_fen, '¥')}</p></div> },
        { accessorKey: 'status', header: 'Статус', cell: ({ getValue }) => <Status value={getValue()} /> },
        { id: 'action', header: '', cell: ({ row }) => <button disabled={payMutation.isPending || row.original.status !== 'pending'} onClick={(e) => { e.stopPropagation(); payMutation.mutate(row.original.id); }} className="rounded-xl bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-40">{payMutation.isPending ? '…' : 'Оплатить'}</button> },
    ];
    const transactionColumns = [
        { accessorKey: 'account', header: 'Банковский счёт' },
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
        const { type } = sidebar;
        const data = sidebar.type === 'deal'
            ? deals.find((deal) => deal.id === sidebar.data.id) ?? sidebar.data
            : sidebar.data;

        if (type === 'deal') return <>
            <DetailList entries={[
                ['ID', data.id],
                ['Поставщик', data.exporter?.name],
                ['Банковский счёт', data.exporter?.bank_account],
                ['Сумма CNY', money(data.amount_cny_fen, '¥')],
                ['Сумма RUB', money(data.amount_rub_kopeks, '₽')],
                ['Статус', <Status key="s" value={data.status} />],
                ['Payment ID', data.payment_id],
            ]} />
            {data.status === 'pending' && <button onClick={() => payMutation.mutate(data.id)} disabled={payMutation.isPending} className="mt-4 w-full rounded-lg bg-slate-800 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 disabled:opacity-50">{payMutation.isPending ? 'Отправка…' : 'Оплатить поставщику'}</button>}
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
            ['Банковский счёт', data.account],
            ['Сумма', money(data.amount_cny_fen, '¥')],
            ['Статус', <Status key="s" value={data.status} />],
            ['Ключ идемпотентности', data.idempotency_key],
            ['Дата', data.created_at ? new Date(data.created_at).toLocaleString('ru-RU') : '—'],
        ]} />;

        if (type === 'activity') return <DetailList entries={[
            ['ID попытки', data.id],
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
                    <p className="mb-3 text-xs font-bold uppercase tracking-[0.3em] text-slate-500">Importer payments / public demo</p>
                    <h1 className="text-4xl font-semibold tracking-tight text-slate-800">Панель управления платежами</h1>
                    <p className="mt-2 max-w-xl text-slate-400">Атомарные списания, идемпотентные банковские переводы и статусы сверки.</p>
                </div>
                <div className="flex flex-wrap items-end gap-3">
                    <button onClick={() => setShowCreateDeal(!showCreateDeal)} className="rounded-lg bg-slate-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">+ Сделка</button>
                    <button onClick={() => bankMutation.mutate(!bankEnabled)} disabled={bankMutation.isPending} className={`rounded-lg px-4 py-3 text-sm font-semibold shadow-sm transition disabled:opacity-50 ${bankEnabled ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200'}`}>{bankEnabled ? 'Банк: вкл' : 'Банк: выкл'}</button>
                    <RateForm rateKopecks={dashboard.cny_rub_rate_kopecks ?? 1150} onSubmit={(rate) => rateMutation.mutate(rate)} busy={rateMutation.isPending} />
                </div>
            </header>

            {showCreateDeal && <div className="mb-6 rounded-xl bg-white p-6 shadow-sm"><h3 className="mb-4 text-sm font-semibold text-slate-700">Новая сделка</h3><DealForm importers={dashboard.importers ?? []} exporters={dashboard.exporters ?? []} rateKopecks={dashboard.cny_rub_rate_kopecks ?? 1150} onSubmit={(form) => dealMutation.mutate(form)} busy={dealMutation.isPending} />{dealMutation.isError && <p className="mt-3 text-sm text-rose-500">{dealMutation.error.message}</p>}</div>}

            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {[['Баланс импортёра', money(stats.balance_rub_kopeks, '₽'), 'Списывается при оплате сделки', 'bg-white'], ['Сделки', stats.deals_count, 'Отслеживаемые поставки', 'bg-white'], ['Подтверждено', stats.confirmed_count, 'Завершённые платежи', 'bg-white'], ['Требуют проверки', stats.unknown_count, 'Неизвестный результат', 'bg-white']].map(([label, value, hint, bg]) => <div className={`rounded-xl ${bg} p-5`} key={label}><p className="text-sm text-slate-400">{label}</p><p className="mt-3 text-2xl font-semibold tracking-tight text-slate-800">{value}</p><p className="mt-1 text-xs text-slate-400">{hint}</p></div>)}
            </div>

            <div className="grid gap-6 xl:grid-cols-[1.55fr_1fr]">
                <Panel eyebrow="01 / очередь расчётов" title="Сделки к оплате" pastel="bg-white">
                    <Table columns={dealColumns} data={deals} empty="Нет сделок." onRowClick={openDeal} />
                    {payMutation.isError && <p className="px-5 py-3 text-sm text-rose-500">{payMutation.error.message}</p>}
                </Panel>
                <Panel eyebrow="02 / fake bank" title="Банковские счета" pastel="bg-white">
                    <div className="grid gap-3 p-5">
                        {accounts.length ? accounts.map((account, i) => <button key={account.id ?? account.account} onClick={() => openAccount(account)} className={`flex items-center justify-between rounded-lg bg-slate-50 p-4 text-left transition hover:shadow-md`}><div><p className="font-medium text-slate-800">{account.name ?? account.account}</p><p className="mt-1 font-mono text-xs text-slate-400">{account.account}</p></div><p className="font-semibold text-slate-700">{money(account.balance_cny_fen, '¥')}</p></button>) : <p className="text-sm text-slate-400">Нет счетов.</p>}
                    </div>
                </Panel>
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                <Panel eyebrow="03 / внешний реестр" title="Банковские транзакции" pastel="bg-white">
                    <Table columns={transactionColumns} data={transactions} empty="Нет переводов." onRowClick={openTransaction} />
                </Panel>
                <Panel eyebrow="04 / наблюдаемость" title="Попытки списания" pastel="bg-white">
                    <Table columns={activityColumns} data={activity} empty="Нет попыток." onRowClick={openActivity} />
                </Panel>
            </div>

            <footer className="mt-8 flex flex-col gap-2 pt-5 text-xs text-slate-400 sm:flex-row sm:justify-between">
                <span>Атомарное обновление баланса · job после commit · ключ идемпотентности</span>
                <span>Laravel + React + TanStack</span>
            </footer>
        </div>

        <Sidebar item={sidebar} onClose={() => setSidebar(null)}>{sidebarContent()}</Sidebar>

        {toast && <div role="alert" className="fixed bottom-5 left-1/2 z-50 flex max-w-[92vw] -translate-x-1/2 items-center gap-3 rounded-xl bg-rose-100 px-5 py-3 text-sm font-medium text-rose-700 shadow-lg">
            <span>{toast}</span>
            <button aria-label="Закрыть уведомление" className="rounded-full px-1 text-rose-500 hover:text-rose-700" onClick={() => setToast(null)}>×</button>
        </div>}
    </main>;
}
