import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 42" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 2L38 18H34V40H24V28H16V40H6V18H2L20 2Z" />
        </svg>
    );
}
