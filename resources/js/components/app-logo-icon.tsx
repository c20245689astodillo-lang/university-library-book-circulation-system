import type { ImgHTMLAttributes } from 'react';

// --------------------------------------------------------------------------
// LIBRARY LOGO IMAGE
// --------------------------------------------------------------------------

export default function AppLogoIcon(props: ImgHTMLAttributes<HTMLImageElement>) {
    return <img src="/library-logo.webp" alt="University Library BCS" {...props} />;
}
