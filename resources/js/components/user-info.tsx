import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { type User } from '@/types';

// --------------------------------------------------------------------------
// ACCOUNT AVATAR AND DETAILS
// --------------------------------------------------------------------------

export function UserInfo({ user, showEmail = false, showName = true }: { user: User; showEmail?: boolean; showName?: boolean }) {
    const getInitials = useInitials();

    return (
        <>
            <Avatar className="h-8 w-8 overflow-hidden rounded-full">
                <AvatarImage src={user.avatar} alt={user.name} />
                <AvatarFallback className="rounded-lg bg-emerald-100 text-emerald-950 dark:bg-emerald-900 dark:text-emerald-100">
                    {getInitials(user.name)}
                </AvatarFallback>
            </Avatar>
            {(showName || showEmail) && (
                <div className="grid min-w-0 flex-1 text-left text-sm leading-tight group-data-[collapsible=icon]:hidden">
                    {showName && <span className="truncate font-medium">{user.name}</span>}
                    {showEmail && <span className="text-muted-foreground truncate text-xs">{user.email}</span>}
                </div>
            )}
        </>
    );
}
