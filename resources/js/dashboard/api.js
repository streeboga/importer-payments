async function request(path, options = {}) {
    const response = await fetch(path, {
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...options.headers,
        },
        ...options,
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(payload.message ?? 'Request failed');
    }

    return payload;
}

export const dashboardQuery = () => request('/api/dashboard');

export const payDeal = (dealId) => request(`/deals/${dealId}/pay`, {
    method: 'POST',
    headers: {
        'Idempotency-Key': `demo-payment:${dealId}`,
    },
});

export const paymentQuery = (paymentId) => request(`/api/payments/${paymentId}`);
