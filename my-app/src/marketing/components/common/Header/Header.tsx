'use client';

import Link from 'next/link';
import Image from 'next/image';
import { useRouter } from 'next/navigation';
import clsx from 'clsx';
import { ROUTES } from '@/marketing/constants';
import { Button, ButtonColor, UIComponentSize } from '@/marketing/ui';
import { MobileMenu, DesktopMenu } from '@/marketing/components/common/Header/components';
import { NavItem } from '@/marketing/components/common/Header/types';
import styles from './Header.module.scss';

const navItems: NavItem[] = [
  {
    label: 'Product',
    subItems: [
      { label: 'Site Auditor', href: ROUTES.DASHBOARD },
      { label: 'Keyword Intelligence', href: ROUTES.DASHBOARD },
      { label: 'Automation', href: ROUTES.DASHBOARD },
    ],
  },
  {
    label: 'Pricing',
    href: ROUTES.PRICING_SECTION,
  },
  {
    label: 'Resources',
    subItems: [
      { label: 'Docs', href: ROUTES.DOCS },
      { label: 'Blog', href: ROUTES.BLOG },
    ],
  },
  {
    label: 'Contact',
    href: ROUTES.CONTACT,
  },
];

type HeaderProps = {
  className?: string;
};

export const Header = ({ className }: HeaderProps) => {
  const router = useRouter();

  const handleDashboardClick = () => {
    router.push("/login");
  };

  return (
    <header className={clsx(styles.root, className)}>
      <div className={styles.wrapper}>
        <Link
          className={styles.logoWrapper}
          href={ROUTES.HOME}
          title="Obalytics home"
          aria-label="Obalytics home"
        >
          <Image src="/logo.png" alt="Obalytics logo" width={68} height={68} priority className={styles.logoImage} />
        </Link>

        <DesktopMenu items={navItems} />

        <div className={styles.rightMenuWrapper}>
          <Button
            onClick={handleDashboardClick}
            size={UIComponentSize.Small}
            color={ButtonColor.Purple}
            outerBorderBold
          >
            Go to dashboard
          </Button>

          <MobileMenu items={navItems} />
        </div>
      </div>
    </header>
  );
};

export default Header;
