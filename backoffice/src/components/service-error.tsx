import { Card, CardContent, CardHeader } from '@/components/ui/card';

type Props = {
  title: string;
  code: string;
  status: number | null;
  message: string;
};

export function ServiceError({ title, code, status, message }: Props) {
  return (
    <Card className='border-destructive/40'>
      <CardHeader>
        <h2 className='font-semibold text-destructive'>{title}</h2>
      </CardHeader>
      <CardContent className='space-y-1 text-sm'>
        <p className='font-mono text-xs text-muted-foreground'>
          {code}
          {status === null ? '' : ` (HTTP ${status})`}
        </p>
        <p>{message}</p>
      </CardContent>
    </Card>
  );
}
