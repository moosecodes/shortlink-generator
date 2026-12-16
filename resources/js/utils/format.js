import dayjs from 'dayjs';

const numberFormat = new Intl.NumberFormat('en-US');
const compactFormat = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 });

export const formatNumber = (value) => numberFormat.format(value ?? 0);

export const compactNumber = (value) =>
    (value ?? 0) < 10000 ? formatNumber(value) : compactFormat.format(value);

export const formatDate = (value) => (value ? dayjs(value).format('MMM D, YYYY') : null);

export const isExpired = (link) => !!link.expires_at && dayjs(link.expires_at).isBefore(dayjs());

export const engagements = (link) => (link.total_clicks ?? 0) + (link.qr_scans ?? 0);

// "New" means created in the last 24 hours.
export const isNew = (link) => !!link.created_at && dayjs().diff(dayjs(link.created_at), 'hour') < 24;

export const displayUrl = (url) => (url ?? '').replace(/^https?:\/\//, '').replace(/\/$/, '');
