import { Badge } from '@/components/ui/badge';

export function StatusBadge({ status }: { status: string }) {
    return (
        <Badge
            variant={
                status === 'published' || status === 'active'
                    ? 'default'
                    : status === 'archived'
                      ? 'secondary'
                      : 'outline'
            }
            className="capitalize"
        >
            {status}
        </Badge>
    );
}

export const humanise = (value: string) =>
    value.replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase());
