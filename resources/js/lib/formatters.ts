export interface MovementLike {
    type: string;
    quantity: number;
    before_quantity?: number | null;
    after_quantity?: number | null;
}

export function formatNumber(value: number): string {
    return new Intl.NumberFormat().format(value);
}

export function formatShortDate(dateInput: string): string {
    const date = new Date(dateInput);

    if (Number.isNaN(date.getTime())) {
        return dateInput;
    }

    const now = new Date();
    const sameYear = date.getFullYear() === now.getFullYear();

    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        ...(sameYear ? {} : { year: 'numeric' }),
    }).format(date);
}

export function formatFullDateTime(dateInput: string): string {
    const date = new Date(dateInput);

    if (Number.isNaN(date.getTime())) {
        return dateInput;
    }

    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(date);
}

export function formatRelativeTime(dateInput: string): string {
    const date = new Date(dateInput);

    if (Number.isNaN(date.getTime())) {
        return dateInput;
    }

    const diffMs = Date.now() - date.getTime();
    const diffSec = Math.floor(diffMs / 1000);

    if (diffSec < 60) {
        return 'Just now';
    }

    const diffMin = Math.floor(diffSec / 60);

    if (diffMin < 60) {
        return `${diffMin} ${diffMin === 1 ? 'min' : 'mins'} ago`;
    }

    const diffHours = Math.floor(diffMin / 60);

    if (diffHours < 24) {
        return `${diffHours} ${diffHours === 1 ? 'hour' : 'hours'} ago`;
    }

    const diffDays = Math.floor(diffHours / 24);

    if (diffDays === 1) {
        return 'Yesterday';
    }

    if (diffDays < 7) {
        return `${diffDays} days ago`;
    }

    return formatShortDate(dateInput);
}

export function formatMovementLabel(type: string): string {
    switch (type) {
        case 'in':
            return 'Stock In';
        case 'out':
            return 'Stock Out';
        case 'adjustment':
            return 'Adjustment';
        case 'initial':
            return 'Initial Stock';
        default:
            return type;
    }
}

export function formatMovementActivityPrefix(type: string): string {
    switch (type) {
        case 'in':
            return 'Stock-in';
        case 'out':
            return 'Stock-out';
        case 'adjustment':
            return 'Adjustment';
        case 'initial':
            return 'Initial stock';
        default:
            return type;
    }
}

export function getMovementDelta(movement: MovementLike): number {
    if (movement.type === 'in' || movement.type === 'initial') {
        return Math.abs(movement.quantity);
    }

    if (movement.type === 'out') {
        return -Math.abs(movement.quantity);
    }

    if (
        typeof movement.after_quantity === 'number' &&
        typeof movement.before_quantity === 'number'
    ) {
        return movement.after_quantity - movement.before_quantity;
    }

    return movement.quantity;
}

export function formatSignedDelta(movement: MovementLike): string {
    const delta = getMovementDelta(movement);

    if (delta > 0) {
        return `+${formatNumber(delta)}`;
    }

    return formatNumber(delta);
}

export function getDeltaTone(
    movement: MovementLike,
): 'positive' | 'negative' | 'neutral' {
    if (movement.type === 'adjustment') {
        return 'neutral';
    }

    const delta = getMovementDelta(movement);

    if (delta > 0) {
return 'positive';
}

    if (delta < 0) {
return 'negative';
}

    return 'neutral';
}
