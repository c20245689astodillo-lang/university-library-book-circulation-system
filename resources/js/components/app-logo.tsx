import AppLogoIcon from './app-logo-icon';

// --------------------------------------------------------------------------
// LIBRARY BRANDING
// --------------------------------------------------------------------------

export default function AppLogo() {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-950 text-white shadow-sm ring-1 ring-emerald-950/10 group-data-[collapsible=icon]:size-8 dark:bg-emerald-300 dark:text-emerald-950 dark:ring-emerald-200/20">
                <AppLogoIcon className="size-6 object-contain invert group-data-[collapsible=icon]:size-5 dark:invert-0" />
            </div>
            <div className="grid min-w-0 flex-1 text-left group-data-[collapsible=icon]:hidden">
                <span className="truncate text-xs leading-tight font-semibold tracking-tight">University Library BCS</span>
            </div>
        </div>
    );
}
