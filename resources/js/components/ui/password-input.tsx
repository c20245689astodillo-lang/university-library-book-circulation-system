import { Eye, EyeOff } from 'lucide-react';
import * as React from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

const PasswordInput = React.forwardRef<HTMLInputElement, React.ComponentProps<'input'>>(({ className, disabled, ...props }, ref) => {
    const [visible, setVisible] = React.useState(false);
    const ToggleIcon = visible ? EyeOff : Eye;

    return (
        <span className="relative block">
            <Input {...props} ref={ref} type={visible ? 'text' : 'password'} disabled={disabled} className={cn('pr-12', className)} />
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="absolute top-1/2 right-2 size-8 -translate-y-1/2 rounded-full text-emerald-800 hover:text-emerald-950 dark:text-emerald-300 dark:hover:text-emerald-100"
                onClick={() => setVisible((current) => !current)}
                aria-label={visible ? 'Hide password' : 'Show password'}
                aria-pressed={visible}
                disabled={disabled}
            >
                <ToggleIcon className="size-4" aria-hidden="true" />
            </Button>
        </span>
    );
});

PasswordInput.displayName = 'PasswordInput';

export { PasswordInput };
